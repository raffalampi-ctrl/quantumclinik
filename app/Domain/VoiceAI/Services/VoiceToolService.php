<?php

namespace App\Domain\VoiceAI\Services;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Messaging\Services\PatientMessagingService;
use App\Domain\Scheduling\Enums\AppointmentSource;
use App\Domain\Scheduling\Enums\AppointmentStatus;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Scheduling\Models\Chair;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Scheduling\Services\AppointmentService;
use App\Domain\Scheduling\Services\SlotEngine;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Services\AuditLogger;
use App\Domain\VoiceAI\Data\PostCallPayload;
use App\Domain\VoiceAI\Models\VoiceCall;
use App\Domain\VoiceAI\Models\VoiceUsageRecord;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

final class VoiceToolService
{
    public function __construct(
        private readonly SlotEngine $slotEngine,
        private readonly AppointmentService $appointmentService,
        private readonly PatientMessagingService $messagingService,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Tool 1: Riconoscimento chiamante via Caller ID (zero dati clinici sensibili esposti al telefono).
     *
     * @return array<string, mixed>
     */
    public function lookupCaller(Clinic $clinic, string $phone): array
    {
        $patient = $this->findPatientByPhone($clinic, $phone);

        if ($patient === null) {
            return [
                'found' => false,
                'clinic_name' => $clinic->name,
                'services' => Service::query()
                    ->forClinic($clinic)
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(['id', 'name', 'duration_minutes', 'is_emergency_eligible'])
                    ->toArray(),
            ];
        }

        $upcoming = Appointment::query()
            ->forClinic($clinic)
            ->with(['doctor:id,name', 'service:id,name'])
            ->where('patient_id', $patient->id)
            ->whereIn('status', [AppointmentStatus::Scheduled->value, AppointmentStatus::Confirmed->value])
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(3)
            ->get()
            ->map(static fn (Appointment $a): array => [
                'appointment_id' => $a->id,
                'starts_at' => $a->starts_at->setTimezone($clinic->timezone)->toIso8601String(),
                'date_human' => $a->starts_at->setTimezone($clinic->timezone)->translatedFormat('l d F \a\l\l\e H:i'),
                'service_name' => $a->service->name,
                'doctor_name' => $a->doctor->name,
            ])
            ->values()
            ->all();

        return [
            'found' => true,
            'patient_id' => $patient->id,
            'first_name' => $patient->first_name,
            'preferred_doctor_id' => $patient->preferred_doctor_id,
            'preferred_doctor_name' => $patient->preferredDoctor !== null ? $patient->preferredDoctor->name : null,
            'privacy_completed' => $patient->privacy_accepted_at !== null,
            'upcoming_appointments' => $upcoming,
        ];
    }

    /**
     * Tool 2: Verifica identità paziente prima di spostare o cancellare appuntamenti.
     *
     * @return array{verified: bool, patient_id?: int, reason?: string}
     */
    public function verifyPatient(Clinic $clinic, string $phone, string $lastName, string $birthDate): array
    {
        $patient = $this->findPatientByPhone($clinic, $phone);

        if ($patient === null) {
            return ['verified' => false, 'reason' => 'Paziente non trovato con questo numero.'];
        }

        $lastNameMatches = mb_strtolower(trim($patient->last_name)) === mb_strtolower(trim($lastName));
        $birthMatches = $patient->birth_date !== null && $patient->birth_date->format('Y-m-d') === $birthDate;

        if (! ($lastNameMatches && $birthMatches)) {
            return ['verified' => false, 'reason' => 'I dati di verifica non corrispondono.'];
        }

        return [
            'verified' => true,
            'patient_id' => $patient->id,
        ];
    }

    /**
     * Tool 3: Ricerca slot reali tramite SlotEngine (doppio vincolo + triage urgenze).
     *
     * @return array<string, mixed>
     */
    public function availableSlots(
        Clinic $clinic,
        int $serviceId,
        string $date,
        int $days = 3,
        ?int $preferredDoctorId = null,
        bool $isUrgent = false,
    ): array {
        /** @var Service $service */
        $service = Service::query()->forClinic($clinic)->whereKey($serviceId)->firstOrFail();

        $from = CarbonImmutable::parse($date, $clinic->timezone)->startOfDay();
        $to = $from->addDays(max(0, min(14, $days) - 1))->endOfDay();

        $slots = $this->slotEngine->findAvailableSlots(
            clinic: $clinic,
            service: $service,
            fromDate: $from,
            toDate: $to,
            preferredDoctorId: $preferredDoctorId,
            isUrgent: $isUrgent,
            limit: 12,
        );

        return [
            'service_id' => $service->id,
            'service_name' => $service->name,
            'is_urgent' => $isUrgent,
            'slots' => array_map(static fn ($slot): array => $slot->toArray(), $slots),
        ];
    }

    /**
     * Tool 4: Prenotazione atomica da Assistente Vocale AI + invio WhatsApp conferma & link check-in.
     *
     * @return array<string, mixed>
     */
    public function bookAppointment(
        Clinic $clinic,
        string $callerPhone,
        int $serviceId,
        int $doctorId,
        int $chairId,
        string $startsAtIso,
        ?string $firstName = null,
        ?string $lastName = null,
        bool $isUrgent = false,
        ?string $notes = null,
    ): array {
        $patient = $this->findPatientByPhone($clinic, $callerPhone);

        if ($patient === null) {
            $patient = Patient::query()->create([
                'clinic_id' => $clinic->id,
                'first_name' => trim($firstName ?: 'Nuovo'),
                'last_name' => trim($lastName ?: 'Paziente'),
                'phone' => $this->normalizePhone($callerPhone),
                'preferred_doctor_id' => $doctorId,
                'whatsapp_opt_in' => true,
            ]);
        }

        /** @var User $doctor */
        $doctor = User::query()->whereKey($doctorId)->firstOrFail();
        /** @var Chair $chair */
        $chair = Chair::query()->forClinic($clinic)->whereKey($chairId)->firstOrFail();
        /** @var Service $service */
        $service = Service::query()->forClinic($clinic)->whereKey($serviceId)->firstOrFail();

        $appointment = $this->appointmentService->book(
            clinic: $clinic,
            patient: $patient,
            doctor: $doctor,
            chair: $chair,
            service: $service,
            startsAt: CarbonImmutable::parse($startsAtIso, $clinic->timezone),
            source: AppointmentSource::VoiceAi,
            isUrgent: $isUrgent,
            notes: $notes ?? 'Prenotato tramite Assistente Vocale AI',
        );

        $message = $this->messagingService->sendBookingConfirmation($clinic, $appointment);

        return [
            'booked' => true,
            'appointment_id' => $appointment->id,
            'patient_id' => $patient->id,
            'starts_at' => $appointment->starts_at->setTimezone($clinic->timezone)->toIso8601String(),
            'whatsapp_confirmation_sent' => $message !== null,
        ];
    }

    /**
     * Tool 5: Cancellazione o spostamento verificato + attivazione Lista d'Attesa Anti-Buchi.
     *
     * @return array<string, mixed>
     */
    public function cancelAppointment(Clinic $clinic, int $appointmentId, ?string $reason = null): array
    {
        /** @var Appointment $appointment */
        $appointment = Appointment::query()
            ->forClinic($clinic)
            ->whereKey($appointmentId)
            ->firstOrFail();

        $candidates = $this->appointmentService->transitionStatus(
            appointment: $appointment,
            newStatus: AppointmentStatus::Cancelled,
            reason: $reason ?? 'Cancellato tramite Assistente Vocale AI',
        );

        $notifiedWaitlistCount = 0;

        foreach ($candidates->take(2) as $entry) {
            $sent = $this->messagingService->sendWaitlistSlotOffer($clinic, $entry, $appointment);
            if ($sent !== null) {
                $notifiedWaitlistCount++;
            }
        }

        return [
            'cancelled' => true,
            'appointment_id' => $appointment->id,
            'waitlist_candidates_notified' => $notifiedWaitlistCount,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rescheduleAppointment(
        Clinic $clinic,
        int $appointmentId,
        string $newStartsAtIso,
        ?int $newDoctorId = null,
        ?int $newChairId = null,
    ): array {
        /** @var Appointment $appointment */
        $appointment = Appointment::query()
            ->forClinic($clinic)
            ->whereKey($appointmentId)
            ->firstOrFail();

        $updated = $this->appointmentService->reschedule(
            appointment: $appointment,
            newStartsAt: CarbonImmutable::parse($newStartsAtIso, $clinic->timezone),
            newDoctorId: $newDoctorId,
            newChairId: $newChairId,
        );

        $this->messagingService->sendBookingConfirmation($clinic, $updated);

        return [
            'rescheduled' => true,
            'appointment_id' => $updated->id,
            'starts_at' => $updated->starts_at->setTimezone($clinic->timezone)->toIso8601String(),
        ];
    }

    /**
     * Tool 6: Escalation (Warm Transfer in segreteria oppure ticket prioritario di richiamata).
     *
     * @return array<string, mixed>
     */
    public function escalateCall(
        Clinic $clinic,
        string $callerPhone,
        string $reason,
        string $triageLevel = 'urgent',
        ?string $externalCallId = null,
    ): array {
        $patient = $this->findPatientByPhone($clinic, $callerPhone);
        $callId = $externalCallId ?? 'esc_'.Str::lower(Str::random(10));

        $voiceCall = VoiceCall::query()->updateOrCreate(
            ['external_call_id' => $callId],
            [
                'clinic_id' => $clinic->id,
                'provider' => (string) config('quantumclinik.voice.default_provider', 'retell'),
                'caller_phone' => $this->normalizePhone($callerPhone),
                'patient_id' => $patient?->id,
                'direction' => 'inbound',
                'outcome' => 'callback_required',
                'triage_level' => $triageLevel,
                'summary_ai' => $reason,
                'started_at' => now(),
            ],
        );

        $this->auditLogger->record(
            action: 'voice_call_escalated',
            auditable: $voiceCall,
            metadata: ['triage_level' => $triageLevel, 'reason' => $reason],
            clinicId: $clinic->id,
        );

        return [
            'escalated' => true,
            'voice_call_id' => $voiceCall->id,
            'warm_transfer_number' => $clinic->phone_landline,
            'fallback_message' => 'La segreteria ha ricevuto la segnalazione prioritaria e ti richiamerà al più presto.',
        ];
    }

    /**
     * Ingestione Post-Call Webhook + creazione record metering per billing voce AI.
     */
    public function ingestPostCallWebhook(PostCallPayload $payload): VoiceCall
    {
        $clinic = $this->resolveClinicFromWebhook($payload);
        $patient = $this->findPatientByPhone($clinic, $payload->callerPhone);

        /** @var VoiceCall $voiceCall */
        $voiceCall = VoiceCall::query()->updateOrCreate(
            ['external_call_id' => $payload->externalCallId],
            [
                'clinic_id' => $clinic->id,
                'provider' => $payload->provider,
                'caller_phone' => $this->normalizePhone($payload->callerPhone),
                'patient_id' => $patient?->id,
                'appointment_id' => $payload->appointmentId,
                'direction' => 'inbound',
                'outcome' => $payload->outcome,
                'triage_level' => $payload->triageLevel,
                'duration_seconds' => $payload->durationSeconds,
                'summary_ai' => $payload->summaryAi,
                'transcript' => $payload->transcript,
                'recording_path' => $payload->recordingUrl,
                'metadata' => $payload->metadata,
                'started_at' => $payload->startedAt,
                'ended_at' => $payload->endedAt,
            ],
        );

        if ($payload->durationSeconds > 0) {
            VoiceUsageRecord::query()->updateOrCreate(
                ['voice_call_id' => $voiceCall->id],
                [
                    'organization_id' => $clinic->organization_id,
                    'clinic_id' => $clinic->id,
                    'billable_seconds' => $payload->durationSeconds,
                    'billing_period' => $payload->endedAt->format('Y-m'),
                ],
            );
        }

        return $voiceCall;
    }

    private function resolveClinicFromWebhook(PostCallPayload $payload): Clinic
    {
        if ($payload->clinicId !== null) {
            return Clinic::query()->findOrFail($payload->clinicId);
        }

        if ($payload->clinicVirtualPhone !== null) {
            $normalized = $this->normalizePhone($payload->clinicVirtualPhone);
            $byPhone = Clinic::query()
                ->where('ai_virtual_phone', $payload->clinicVirtualPhone)
                ->orWhere('ai_virtual_phone', $normalized)
                ->first();

            if ($byPhone !== null) {
                return $byPhone;
            }
        }

        abort(422, 'Impossibile associare la chiamata webhook a nessuna sede attiva.');
    }

    private function findPatientByPhone(Clinic $clinic, string $phone): ?Patient
    {
        $normalized = $this->normalizePhone($phone);
        $digits = preg_replace('/[^0-9]/', '', $phone) ?? $phone;
        $tail = strlen($digits) >= 9 ? substr($digits, -9) : $digits;

        return Patient::query()
            ->forClinic($clinic)
            ->with('preferredDoctor:id,name')
            ->where(static function ($query) use ($phone, $normalized, $tail): void {
                $query->where('phone', $phone)
                    ->orWhere('phone', $normalized)
                    ->orWhere('phone', 'like', '%'.$tail);
            })
            ->first();
    }

    private function normalizePhone(string $phone): string
    {
        $cleaned = preg_replace('/[^0-9+]/', '', trim($phone));

        return is_string($cleaned) && $cleaned !== '' ? $cleaned : trim($phone);
    }
}
