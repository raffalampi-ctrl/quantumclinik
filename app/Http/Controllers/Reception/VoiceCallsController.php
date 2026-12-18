<?php

namespace App\Http\Controllers\Reception;

use App\Domain\Messaging\Models\PatientMessage;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Tenancy\ClinicContext;
use App\Domain\VoiceAI\Data\PostCallPayload;
use App\Domain\VoiceAI\Models\VoiceCall;
use App\Domain\VoiceAI\Models\VoiceUsageRecord;
use App\Domain\VoiceAI\Services\VoiceProviderManager;
use App\Domain\VoiceAI\Services\VoiceToolService;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class VoiceCallsController extends Controller
{
    public function index(
        Request $request,
        ClinicContext $clinicContext,
        VoiceProviderManager $providerManager,
    ): Response {
        $clinic = $clinicContext->require();
        $filter = $request->string('filter', 'all')->toString();

        $calls = VoiceCall::query()
            ->with(['patient:id,first_name,last_name', 'appointment:id,starts_at,status'])
            ->when($filter === 'urgent', static fn ($q) => $q->whereIn('triage_level', ['urgent', 'emergency']))
            ->when($filter === 'callback', static fn ($q) => $q->where('outcome', 'callback_required')->whereNull('callback_resolved_at'))
            ->when($filter === 'booked', static fn ($q) => $q->where('outcome', 'booked'))
            ->latest('started_at')
            ->limit(50)
            ->get()
            ->map(static fn (VoiceCall $call): array => [
                'id' => $call->id,
                'provider' => $call->provider,
                'caller_phone' => $call->caller_phone,
                'patient_id' => $call->patient_id,
                'patient_name' => $call->patient !== null ? $call->patient->full_name : 'Nuovo chiamante',
                'appointment_id' => $call->appointment_id,
                'outcome' => $call->outcome,
                'triage_level' => $call->triage_level,
                'duration_seconds' => $call->duration_seconds,
                'summary_ai' => $call->summary_ai,
                'transcript' => $call->transcript,
                'started_at' => $call->started_at->setTimezone($clinic->timezone)->toIso8601String(),
                'callback_resolved_at' => $call->callback_resolved_at?->toIso8601String(),
            ])
            ->values();

        $currentPeriod = now($clinic->timezone)->format('Y-m');
        $monthlySeconds = (int) VoiceUsageRecord::query()
            ->where('billing_period', $currentPeriod)
            ->sum('billable_seconds');

        $messages = PatientMessage::query()
            ->with('patient:id,first_name,last_name')
            ->latest('created_at')
            ->limit(20)
            ->get()
            ->map(static fn (PatientMessage $msg): array => [
                'id' => $msg->id,
                'patient_name' => $msg->patient !== null ? $msg->patient->full_name : $msg->recipient,
                'channel' => $msg->channel,
                'driver' => $msg->driver,
                'template' => $msg->template,
                'recipient' => $msg->recipient,
                'body' => $msg->body,
                'status' => $msg->status,
                'sent_at' => $msg->sent_at?->setTimezone($clinic->timezone)->toIso8601String(),
            ])
            ->values();

        $services = Service::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'duration_minutes', 'is_emergency_eligible']);

        $retellBlueprint = $providerManager->resolve('retell')->buildClinicAgentBlueprint($clinic);

        return Inertia::render('reception/voice-calls', [
            'filter' => $filter,
            'calls' => $calls,
            'messages' => $messages,
            'services' => $services,
            'retellBlueprint' => $retellBlueprint,
            'stats' => [
                'total_calls' => VoiceCall::query()->count(),
                'booked_calls' => VoiceCall::query()->where('outcome', 'booked')->count(),
                'pending_callbacks' => VoiceCall::query()
                    ->where('outcome', 'callback_required')
                    ->whereNull('callback_resolved_at')
                    ->count(),
                'monthly_minutes' => (int) ceil($monthlySeconds / 60),
                'billing_period' => $currentPeriod,
            ],
        ]);
    }

    public function simulate(
        Request $request,
        ClinicContext $clinicContext,
        VoiceToolService $voiceToolService,
    ): RedirectResponse {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'scenario' => ['required', 'in:book,urgent,escalate'],
            'caller_phone' => ['required', 'string', 'max:32'],
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'service_id' => ['nullable', 'integer'],
        ]);

        $scenario = (string) $validated['scenario'];
        $phone = (string) $validated['caller_phone'];
        $firstName = $validated['first_name'] ?: 'Sofia';
        $lastName = $validated['last_name'] ?: 'Neri';

        if ($scenario === 'escalate') {
            $voiceToolService->escalateCall(
                clinic: $clinic,
                callerPhone: $phone,
                reason: "Richiesta complessa da {$firstName} {$lastName}: chiarimento su piano di cura implantare e finanziamento.",
                triageLevel: 'urgent',
                externalCallId: 'sim_'.Str::lower(Str::random(10)),
            );

            return back();
        }

        $isUrgent = $scenario === 'urgent';
        /** @var Service|null $service */
        $service = ! empty($validated['service_id'])
            ? Service::query()->whereKey((int) $validated['service_id'])->first()
            : Service::query()
                ->when($isUrgent, static fn ($q) => $q->where('is_emergency_eligible', true))
                ->first();

        if ($service === null) {
            return back()->withErrors(['service_id' => 'Nessuna prestazione disponibile per la simulazione.']);
        }

        $slotsResult = $voiceToolService->availableSlots(
            clinic: $clinic,
            serviceId: $service->id,
            date: now($clinic->timezone)->addDay()->toDateString(),
            days: 5,
            isUrgent: $isUrgent,
        );

        /** @var list<array<string, mixed>> $slots */
        $slots = $slotsResult['slots'];

        if ($slots === []) {
            return back()->withErrors(['service_id' => 'Nessuno slot libero trovato nei prossimi 5 giorni.']);
        }

        $firstSlot = $slots[0];
        $booking = $voiceToolService->bookAppointment(
            clinic: $clinic,
            callerPhone: $phone,
            serviceId: $service->id,
            doctorId: (int) $firstSlot['doctor_id'],
            chairId: (int) $firstSlot['chair_id'],
            startsAtIso: (string) $firstSlot['starts_at'],
            firstName: (string) $firstName,
            lastName: (string) $lastName,
            isUrgent: $isUrgent,
            notes: $isUrgent
                ? 'Urgenza prenotata dal Simulatore Voice AI (Retell + ElevenLabs IT)'
                : 'Prenotazione standard dal Simulatore Voice AI (Retell + ElevenLabs IT)',
        );

        $now = CarbonImmutable::now($clinic->timezone);
        $durationSeconds = $isUrgent ? 94 : 68;

        $voiceToolService->ingestPostCallWebhook(new PostCallPayload(
            provider: 'mock',
            externalCallId: 'sim_'.Str::lower(Str::random(10)),
            clinicId: $clinic->id,
            clinicVirtualPhone: $clinic->ai_virtual_phone,
            callerPhone: $phone,
            outcome: 'booked',
            triageLevel: $isUrgent ? 'urgent' : 'routine',
            durationSeconds: $durationSeconds,
            summaryAi: sprintf(
                '%s %s ha prenotato %s il %s alle %s con %s (%s). Conferma WhatsApp inviata.',
                $firstName,
                $lastName,
                $service->name,
                (string) $firstSlot['date'],
                (string) $firstSlot['start_time'],
                (string) $firstSlot['doctor_name'],
                (string) $firstSlot['chair_name'],
            ),
            transcript: "AI (ElevenLabs IT): Benvenuto in {$clinic->name}, sono l'assistente virtuale. Come posso aiutarla?\nPaziente ({$firstName} {$lastName}): Buongiorno, vorrei prenotare {$service->name}.\nAI: Perfetto, ho disponibilità il {$firstSlot['date']} alle {$firstSlot['start_time']} con {$firstSlot['doctor_name']}. Le confermo lo slot e le invio subito il riepilogo su WhatsApp.",
            recordingUrl: null,
            appointmentId: (int) $booking['appointment_id'],
            startedAt: $now->subSeconds($durationSeconds),
            endedAt: $now,
            metadata: ['simulated' => true, 'scenario' => $scenario],
        ));

        return back();
    }

    public function resolveCallback(VoiceCall $voiceCall): RedirectResponse
    {
        $voiceCall->forceFill(['callback_resolved_at' => now()])->save();

        return back();
    }
}
