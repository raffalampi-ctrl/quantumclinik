<?php

namespace App\Http\Controllers\Reception;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Models\Payment;
use App\Domain\Clinical\Models\TreatmentPlan;
use App\Domain\Growth\Models\Installment;
use App\Domain\Growth\Models\InstallmentPlan;
use App\Domain\Growth\Models\RecallEntry;
use App\Domain\Growth\Models\ReviewRequest;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Tenancy\ClinicContext;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GrowthController extends Controller
{
    public function index(ClinicContext $clinicContext): Response
    {
        $clinic = $clinicContext->require();

        $recalls = RecallEntry::query()
            ->with('patient:id,first_name,last_name,phone')
            ->latest('id')
            ->limit(60)
            ->get()
            ->map(static fn (RecallEntry $r): array => [
                'id' => $r->id,
                'patient_name' => $r->patient->full_name,
                'patient_phone' => $r->patient->phone,
                'reason' => $r->reason,
                'reason_label' => $r->reasonLabel(),
                'channel' => $r->channel,
                'status' => $r->status,
                'message_preview' => $r->message_preview,
                'sent_at' => $r->sent_at?->format('Y-m-d H:i'),
            ])
            ->values();

        $installmentPlans = InstallmentPlan::query()
            ->with(['patient:id,first_name,last_name', 'installments'])
            ->latest('id')
            ->limit(40)
            ->get()
            ->map(static fn (InstallmentPlan $plan): array => [
                'id' => $plan->id,
                'patient_name' => $plan->patient->full_name,
                'title' => $plan->title,
                'total_cents' => $plan->total_cents,
                'deposit_cents' => $plan->deposit_cents,
                'installments_count' => $plan->installments_count,
                'provider' => $plan->provider,
                'status' => $plan->status,
                'paid_cents' => (int) $plan->installments->where('status', 'paid')->sum('amount_cents'),
                'installments' => $plan->installments->map(static fn (Installment $inst): array => [
                    'id' => $inst->id,
                    'number' => $inst->number,
                    'amount_cents' => $inst->amount_cents,
                    'due_date' => $inst->due_date->format('Y-m-d'),
                    'status' => $inst->status,
                    'paid_at' => $inst->paid_at?->format('Y-m-d'),
                ])->values()->all(),
            ])
            ->values();

        $reviews = ReviewRequest::query()
            ->with('patient:id,first_name,last_name')
            ->latest('id')
            ->limit(50)
            ->get();

        $rated = $reviews->whereNotNull('rating');
        $avgRating = $rated->count() > 0 ? round((float) $rated->avg('rating'), 1) : 5.0;

        $patients = Patient::query()
            ->orderBy('last_name')
            ->limit(100)
            ->get(['id', 'first_name', 'last_name'])
            ->map(static fn (Patient $p): array => [
                'id' => $p->id,
                'full_name' => $p->full_name,
            ])
            ->values();

        $treatmentPlans = TreatmentPlan::query()
            ->with(['patient:id,first_name,last_name', 'items'])
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(static function (TreatmentPlan $tp): array {
                $totalCents = (int) $tp->items->where('status', '!=', 'cancelled')->sum('price_cents');

                return [
                    'id' => $tp->id,
                    'patient_id' => $tp->patient_id,
                    'title' => $tp->title,
                    'total_cents' => $totalCents,
                    'label' => $tp->patient->full_name.' · '.$tp->title.' (€'.number_format($totalCents / 100, 2, ',', '.').')',
                ];
            })
            ->values();

        return Inertia::render('reception/growth', [
            'clinic' => [
                'id' => $clinic->id,
                'name' => $clinic->name,
                'google_review_url' => $clinic->google_review_url ?? 'https://g.page/r/quantumclinik-studio/review',
            ],
            'stats' => [
                'pending_recalls' => $recalls->where('status', 'pending')->count(),
                'sent_recalls' => $recalls->where('status', 'sent')->count(),
                'active_installment_plans' => $installmentPlans->where('status', 'active')->count(),
                'installments_remaining_cents' => (int) Installment::query()->where('status', '!=', 'paid')->sum('amount_cents'),
                'avg_rating' => $avgRating,
                'private_alerts_count' => $reviews->where('status', 'rated_private_alert')->count(),
            ],
            'recalls' => $recalls,
            'installmentPlans' => $installmentPlans,
            'reviews' => $reviews->map(static fn (ReviewRequest $rv): array => [
                'id' => $rv->id,
                'patient_name' => $rv->patient->full_name,
                'status' => $rv->status,
                'rating' => $rv->rating,
                'feedback_comment' => $rv->feedback_comment,
                'redirected_to_google' => $rv->redirected_to_google,
                'sent_at' => $rv->sent_at?->format('Y-m-d H:i'),
                'responded_at' => $rv->responded_at?->format('Y-m-d H:i'),
            ])->values(),
            'patients' => $patients,
            'treatmentPlans' => $treatmentPlans,
        ]);
    }

    public function scanRecalls(ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        $created = 0;

        // 1. Pazienti con preventivi ancora "proposed"
        $pendingPlans = TreatmentPlan::query()
            ->with('patient')
            ->where('status', 'proposed')
            ->get();

        foreach ($pendingPlans as $plan) {
            $exists = RecallEntry::query()
                ->where('patient_id', $plan->patient_id)
                ->where('reason', 'pending_quote')
                ->whereIn('status', ['pending', 'sent'])
                ->exists();

            if (! $exists) {
                RecallEntry::query()->create([
                    'clinic_id' => $clinic->id,
                    'patient_id' => $plan->patient_id,
                    'reason' => 'pending_quote',
                    'channel' => 'whatsapp',
                    'status' => 'pending',
                    'message_preview' => "Ciao {$plan->patient->first_name}, ti ricordiamo che il tuo piano di cura \"{$plan->title}\" presso {$clinic->name} è pronto (anche rateizzabile). Prenota o conferma qui: ".url('/portale'),
                ]);
                $created++;
            }
        }

        // 2. Pazienti senza appuntamenti futuri (richiamo igiene 6 mesi)
        $patientsWithFuture = Appointment::query()
            ->where('starts_at', '>=', now())
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->pluck('patient_id')
            ->all();

        $duePatients = Patient::query()
            ->when($patientsWithFuture !== [], static fn ($q) => $q->whereNotIn('id', $patientsWithFuture))
            ->limit(15)
            ->get();

        foreach ($duePatients as $patient) {
            $exists = RecallEntry::query()
                ->where('patient_id', $patient->id)
                ->where('reason', 'hygiene_6m')
                ->whereIn('status', ['pending', 'sent'])
                ->exists();

            if (! $exists) {
                RecallEntry::query()->create([
                    'clinic_id' => $clinic->id,
                    'patient_id' => $patient->id,
                    'reason' => 'hygiene_6m',
                    'channel' => 'whatsapp',
                    'status' => 'pending',
                    'message_preview' => "Ciao {$patient->first_name}, sono passati 6 mesi dall'ultima igiene presso {$clinic->name}! Scegli giorno e ora in 10 secondi dal tuo portale: ".url('/portale'),
                ]);
                $created++;
            }
        }

        return back()->with(
            'status',
            $created > 0
                ? "Scansione completata: individuati {$created} nuovi richiami automatici pronti all'invio."
                : 'Nessun nuovo paziente da richiamare: tutte le liste sono già aggiornate.',
        );
    }

    public function sendRecall(RecallEntry $recallEntry, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        abort_unless($recallEntry->clinic_id === $clinic->id, 404);

        $recallEntry->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        return back()->with('status', "Richiamo inviato via {$recallEntry->channel} con link di prenotazione diretta.");
    }

    public function storeInstallmentPlan(Request $request, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'patient_id' => ['required', 'integer'],
            'treatment_plan_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:180'],
            'total_eur' => ['required', 'numeric', 'min:10', 'max:100000'],
            'deposit_eur' => ['nullable', 'numeric', 'min:0', 'max:50000'],
            'installments_count' => ['required', 'integer', 'min:2', 'max:36'],
            'provider' => ['required', 'string', 'in:studio_internal,pagodil,klarna'],
        ]);

        /** @var Patient $patient */
        $patient = Patient::query()->whereKey((int) $validated['patient_id'])->firstOrFail();

        $totalCents = (int) round(((float) $validated['total_eur']) * 100);
        $depositCents = (int) round(((float) ($validated['deposit_eur'] ?? 0)) * 100);
        $count = (int) $validated['installments_count'];
        $financedCents = max(100, $totalCents - $depositCents);

        $plan = InstallmentPlan::query()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'treatment_plan_id' => isset($validated['treatment_plan_id']) ? (int) $validated['treatment_plan_id'] : null,
            'title' => (string) $validated['title'],
            'total_cents' => $totalCents,
            'deposit_cents' => $depositCents,
            'installments_count' => $count,
            'provider' => (string) $validated['provider'],
            'status' => 'active',
        ]);

        $baseInstallment = intdiv($financedCents, $count);
        $remainder = $financedCents - ($baseInstallment * $count);

        for ($i = 1; $i <= $count; $i++) {
            Installment::query()->create([
                'clinic_id' => $clinic->id,
                'installment_plan_id' => $plan->id,
                'number' => $i,
                'amount_cents' => $baseInstallment + ($i === $count ? $remainder : 0),
                'due_date' => now()->addMonths($i)->toDateString(),
                'status' => 'pending',
            ]);
        }

        return back()->with('status', "Piano rateale da {$count} rate creato per {$patient->full_name} e visibile sul Portale Paziente.");
    }

    public function payInstallment(Request $request, Installment $installment, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        abort_unless($installment->clinic_id === $clinic->id, 404);

        if ($installment->status === 'paid') {
            return back()->with('status', 'Questa rata risulta già saldata.');
        }

        $installment->loadMissing('plan');
        $payment = Payment::query()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $installment->plan->patient_id,
            'treatment_plan_id' => $installment->plan->treatment_plan_id,
            'amount_cents' => $installment->amount_cents,
            'method' => 'pos',
            'is_traceable' => true,
            'sts_status' => 'pending',
            'reconciliation_status' => 'unreconciled',
            'paid_at' => now(),
            'receipt_reference' => 'RATA-'.now()->format('Y').'-'.$installment->id,
            'notes' => "Rata #{$installment->number}/{$installment->plan->installments_count} · {$installment->plan->title}",
            'recorded_by' => $request->user()?->id,
        ]);

        $installment->update([
            'status' => 'paid',
            'paid_at' => now(),
            'payment_id' => $payment->id,
        ]);

        $remaining = Installment::query()
            ->where('installment_plan_id', $installment->installment_plan_id)
            ->where('status', '!=', 'paid')
            ->count();

        if ($remaining === 0) {
            $installment->plan->update(['status' => 'completed']);
        }

        return back()->with('status', "Rata #{$installment->number} incassata e registrata tra i pagamenti tracciabili.");
    }

    public function sendReviewRequest(Request $request, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'patient_id' => ['required', 'integer'],
        ]);

        /** @var Patient $patient */
        $patient = Patient::query()->whereKey((int) $validated['patient_id'])->firstOrFail();

        ReviewRequest::query()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        return back()->with('status', "Richiesta feedback post-visita inviata a {$patient->full_name}.");
    }

    public function recordReviewFeedback(Request $request, ReviewRequest $reviewRequest, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        abort_unless($reviewRequest->clinic_id === $clinic->id, 404);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'feedback_comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $rating = (int) $validated['rating'];
        $isPositive = $rating >= 4;

        $reviewRequest->update([
            'rating' => $rating,
            'feedback_comment' => isset($validated['feedback_comment']) ? (string) $validated['feedback_comment'] : null,
            'status' => $isPositive ? 'rated_positive' : 'rated_private_alert',
            'redirected_to_google' => $isPositive,
            'responded_at' => now(),
        ]);

        return back()->with(
            'status',
            $isPositive
                ? "Valutazione {$rating}★ registrata — Paziente indirizzato su Google Maps!"
                : "Alert privato ({$rating}★) segnalato al Titolare per recupero relazione.",
        );
    }

    public function updateGoogleUrl(Request $request, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'google_review_url' => ['required', 'url', 'max:255'],
        ]);

        $clinic->update(['google_review_url' => (string) $validated['google_review_url']]);

        return back()->with('status', 'Link Google Maps Recensioni salvato per la sede.');
    }
}
