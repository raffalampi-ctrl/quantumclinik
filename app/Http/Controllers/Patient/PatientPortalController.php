<?php

namespace App\Http\Controllers\Patient;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Models\Payment;
use App\Domain\Clinical\Models\TreatmentPlan;
use App\Domain\Clinical\Models\TreatmentPlanItem;
use App\Domain\Finance\Services\ClinicStripeConnectService;
use App\Domain\Scheduling\Models\Appointment;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class PatientPortalController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var Patient $patient */
        $patient = $request->attributes->get('portal_patient');
        $clinic = $patient->clinic;

        $appointments = Appointment::query()
            ->withoutGlobalScope('clinic')
            ->with(['doctor:id,name', 'service:id,name'])
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->latest('starts_at')
            ->limit(15)
            ->get()
            ->map(static fn (Appointment $a): array => [
                'id' => $a->id,
                'starts_at' => $a->starts_at->setTimezone($clinic->timezone)->toIso8601String(),
                'service_name' => $a->service->name,
                'doctor_name' => $a->doctor->name,
                'status' => $a->status->value,
                'status_label' => $a->status->label(),
            ])
            ->values();

        $treatmentPlans = TreatmentPlan::query()
            ->withoutGlobalScope('clinic')
            ->with(['doctor:id,name', 'items' => static fn ($q) => $q->withoutGlobalScope('clinic')])
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->latest('created_at')
            ->get()
            ->map(static fn (TreatmentPlan $plan): array => [
                'id' => $plan->id,
                'title' => $plan->title,
                'status' => $plan->status,
                'doctor_name' => $plan->doctor !== null ? $plan->doctor->name : null,
                'total_cents' => (int) $plan->items->where('status', '!=', 'cancelled')->sum('price_cents'),
                'items' => $plan->items->map(static fn (TreatmentPlanItem $item): array => [
                    'id' => $item->id,
                    'tooth_fdi' => $item->tooth_fdi,
                    'title' => $item->title,
                    'price_cents' => $item->price_cents,
                    'status' => $item->status,
                ])->values()->all(),
            ])
            ->values();

        $payments = Payment::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->latest('paid_at')
            ->get()
            ->map(static fn (Payment $p): array => [
                'id' => $p->id,
                'amount_cents' => $p->amount_cents,
                'method' => $p->method,
                'method_label' => $p->methodLabel(),
                'is_traceable' => $p->is_traceable,
                'sts_status' => $p->sts_status,
                'reconciliation_status' => $p->reconciliation_status,
                'paid_at' => $p->paid_at->setTimezone($clinic->timezone)->toIso8601String(),
                'receipt_reference' => $p->receipt_reference,
                'notes' => $p->notes,
            ])
            ->values();

        $totalPlannedCents = (int) $treatmentPlans->sum('total_cents');
        $totalPaidCents = (int) $payments->sum('amount_cents');
        $deductiblePaidCents = (int) $payments->where('is_traceable', true)->sum('amount_cents');

        $checkInUrl = URL::temporarySignedRoute(
            'patient.checkin.show',
            now()->addDays(7),
            ['patient' => $patient->id],
        );

        return Inertia::render('patient/portal', [
            'clinic' => [
                'name' => $clinic->name,
                'city' => $clinic->city,
                'phone_landline' => $clinic->phone_landline,
                'iban' => $clinic->iban,
                'logo_url' => $clinic->logoUrl(),
                'stripe_connect_enabled' => $clinic->stripe_connect_enabled,
            ],
            'patient' => [
                'id' => $patient->id,
                'first_name' => $patient->first_name,
                'full_name' => $patient->full_name,
                'fiscal_code' => $patient->fiscal_code,
                'email' => $patient->email,
                'sts_opposition' => $patient->sts_opposition,
                'privacy_accepted' => $patient->privacy_accepted_at !== null,
            ],
            'summary' => [
                'total_planned_cents' => $totalPlannedCents,
                'total_paid_cents' => $totalPaidCents,
                'balance_due_cents' => max(0, $totalPlannedCents - $totalPaidCents),
                'deductible_730_cents' => $deductiblePaidCents,
            ],
            'appointments' => $appointments,
            'treatmentPlans' => $treatmentPlans,
            'payments' => $payments,
            'checkInUrl' => $checkInUrl,
        ]);
    }

    public function payOnline(
        Request $request,
        ClinicStripeConnectService $stripeConnectService,
    ): RedirectResponse {
        /** @var Patient $patient */
        $patient = $request->attributes->get('portal_patient');
        $clinic = $patient->clinic;

        if (! $clinic->stripe_connect_enabled) {
            return back()->withErrors([
                'amount_eur' => 'I pagamenti online Stripe Connect non sono ancora attivi per questa clinica.',
            ]);
        }

        $validated = $request->validate([
            'amount_eur' => ['required', 'numeric', 'min:1', 'max:50000'],
            'treatment_plan_id' => ['nullable', 'integer'],
            'card_last4' => ['nullable', 'regex:/^\d{4}$/'],
        ]);

        $plan = null;
        if (! empty($validated['treatment_plan_id'])) {
            $plan = TreatmentPlan::query()
                ->withoutGlobalScope('clinic')
                ->where('clinic_id', $clinic->id)
                ->where('patient_id', $patient->id)
                ->find((int) $validated['treatment_plan_id']);
        }

        $stripeConnectService->chargePatientDirectlyToClinic(
            clinic: $clinic,
            patient: $patient,
            amountCents: (int) round(((float) $validated['amount_eur']) * 100),
            treatmentPlan: $plan,
            cardLast4: (string) ($validated['card_last4'] ?? '4242'),
        );

        return back();
    }

    public function toggleStsOpposition(Request $request): RedirectResponse
    {
        /** @var Patient $patient */
        $patient = $request->attributes->get('portal_patient');
        $patient->forceFill(['sts_opposition' => ! $patient->sts_opposition])->save();

        return back();
    }

    public function receipt(Request $request, int $payment): Response
    {
        /** @var Patient $patient */
        $patient = $request->attributes->get('portal_patient');
        $clinic = $patient->clinic;
        $clinic->loadMissing('organization');

        /** @var Payment $record */
        $record = Payment::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->findOrFail($payment);

        return Inertia::render('patient/receipt', [
            'clinic' => [
                'name' => $clinic->name,
                'organization_name' => $clinic->organization->name,
                'vat_number' => $clinic->organization->vat_number,
                'address' => $clinic->address,
                'city' => $clinic->city,
                'postal_code' => $clinic->postal_code,
                'logo_url' => $clinic->logoUrl(),
            ],
            'patient' => [
                'full_name' => $patient->full_name,
                'fiscal_code' => $patient->fiscal_code,
                'address' => $patient->address,
                'sts_opposition' => $patient->sts_opposition,
            ],
            'payment' => [
                'id' => $record->id,
                'receipt_reference' => $record->receipt_reference ?? ('RIC-'.$record->id),
                'amount_cents' => $record->amount_cents,
                'method_label' => $record->methodLabel(),
                'is_traceable' => $record->is_traceable,
                'sts_status' => $record->sts_status,
                'reconciliation_status' => $record->reconciliation_status,
                'paid_at' => $record->paid_at->setTimezone($clinic->timezone)->format('d/m/Y H:i'),
                'notes' => $record->notes,
            ],
        ]);
    }
}
