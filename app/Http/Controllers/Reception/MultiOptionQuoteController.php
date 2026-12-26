<?php

namespace App\Http\Controllers\Reception;

use App\Domain\Clinical\Models\DigitalConsent;
use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Models\TreatmentPlan;
use App\Domain\Clinical\Models\TreatmentPlanItem;
use App\Domain\Growth\Models\Installment;
use App\Domain\Growth\Models\InstallmentPlan;
use App\Domain\Growth\Models\MultiOptionQuote;
use App\Domain\Tenancy\ClinicContext;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MultiOptionQuoteController extends Controller
{
    public function index(ClinicContext $clinicContext): Response
    {
        $clinic = $clinicContext->require();

        $quotes = MultiOptionQuote::query()
            ->with(['patient:id,first_name,last_name', 'doctor:id,name'])
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(static fn (MultiOptionQuote $q): array => [
                'id' => $q->id,
                'patient_id' => $q->patient_id,
                'patient_name' => $q->patient->full_name,
                'doctor_name' => $q->doctor !== null ? $q->doctor->name : 'Odontoiatra',
                'title' => $q->title,
                'teeth_fdi' => $q->teeth_fdi,
                'status' => $q->status,
                'selected_tier' => $q->selected_tier,
                'selected_installments' => $q->selected_installments,
                'options' => $q->options,
                'accepted_at' => $q->accepted_at?->format('Y-m-d H:i'),
                'created_at' => $q->created_at?->format('Y-m-d'),
            ])
            ->values();

        $patients = Patient::query()
            ->orderBy('last_name')
            ->limit(100)
            ->get(['id', 'first_name', 'last_name'])
            ->map(static fn (Patient $p): array => [
                'id' => $p->id,
                'full_name' => $p->full_name,
            ])
            ->values();

        return Inertia::render('reception/quotes', [
            'clinicName' => $clinic->name,
            'quotes' => $quotes,
            'patients' => $patients,
        ]);
    }

    public function store(Request $request, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'patient_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:180'],
            'teeth_fdi' => ['nullable', 'string', 'max:120'],
            'base_name' => ['required', 'string', 'max:120'],
            'base_eur' => ['required', 'numeric', 'min:50', 'max:100000'],
            'base_desc' => ['required', 'string', 'max:400'],
            'rec_name' => ['required', 'string', 'max:120'],
            'rec_eur' => ['required', 'numeric', 'min:50', 'max:100000'],
            'rec_desc' => ['required', 'string', 'max:400'],
            'prem_name' => ['required', 'string', 'max:120'],
            'prem_eur' => ['required', 'numeric', 'min:50', 'max:100000'],
            'prem_desc' => ['required', 'string', 'max:400'],
        ]);

        /** @var Patient $patient */
        $patient = Patient::query()->whereKey((int) $validated['patient_id'])->firstOrFail();

        $baseCents = (int) round(((float) $validated['base_eur']) * 100);
        $recCents = (int) round(((float) $validated['rec_eur']) * 100);
        $premCents = (int) round(((float) $validated['prem_eur']) * 100);

        $options = [
            [
                'tier' => 'base',
                'name' => (string) $validated['base_name'],
                'badge' => 'Opzione Base',
                'description' => (string) $validated['base_desc'],
                'warranty_years' => 3,
                'duration_weeks' => 3,
                'total_cents' => $baseCents,
                'items' => [
                    ['title' => (string) $validated['base_name'], 'price_cents' => $baseCents],
                ],
            ],
            [
                'tier' => 'recommended',
                'name' => (string) $validated['rec_name'],
                'badge' => 'Consigliato dal Dottore',
                'description' => (string) $validated['rec_desc'],
                'warranty_years' => 7,
                'duration_weeks' => 4,
                'total_cents' => $recCents,
                'items' => [
                    ['title' => (string) $validated['rec_name'], 'price_cents' => $recCents],
                ],
            ],
            [
                'tier' => 'premium',
                'name' => (string) $validated['prem_name'],
                'badge' => 'Estetica & Garanzia Top',
                'description' => (string) $validated['prem_desc'],
                'warranty_years' => 10,
                'duration_weeks' => 5,
                'total_cents' => $premCents,
                'items' => [
                    ['title' => (string) $validated['prem_name'], 'price_cents' => $premCents],
                ],
            ],
        ];

        MultiOptionQuote::query()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'doctor_id' => $request->user()?->id,
            'title' => (string) $validated['title'],
            'teeth_fdi' => isset($validated['teeth_fdi']) ? (string) $validated['teeth_fdi'] : null,
            'status' => 'presented',
            'selected_installments' => 6,
            'options' => $options,
        ]);

        return back()->with('status', "Preventivo multi-opzione pronto da mostrare alla poltrona a {$patient->full_name}.");
    }

    public function accept(Request $request, MultiOptionQuote $quote, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        abort_unless($quote->clinic_id === $clinic->id, 404);

        $validated = $request->validate([
            'tier' => ['required', 'string', 'in:base,recommended,premium'],
            'installments_count' => ['required', 'integer', 'in:1,3,6,10,12,18,24'],
            'signer_name' => ['required', 'string', 'max:160'],
            'signature_data' => ['required', 'string'],
        ]);

        abort_unless(str_starts_with((string) $validated['signature_data'], 'data:image/'), 422);

        $chosen = collect($quote->options)->firstWhere('tier', $validated['tier']);
        abort_if(! is_array($chosen), 422);

        $totalCents = (int) $chosen['total_cents'];
        $installmentsCount = (int) $validated['installments_count'];
        $chosenName = (string) $chosen['name'];

        DB::transaction(function () use ($clinic, $quote, $validated, $chosen, $totalCents, $installmentsCount, $chosenName, $request): void {
            $plan = TreatmentPlan::query()->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $quote->patient_id,
                'doctor_id' => $quote->doctor_id ?? $request->user()?->id,
                'title' => "{$quote->title} ({$chosenName})",
                'status' => 'accepted',
                'accepted_at' => now(),
                'notes' => "Accettato alla poltrona via Preventivatore Multi-Opzione ({$installmentsCount} rate).",
            ]);

            foreach ($chosen['items'] as $item) {
                TreatmentPlanItem::query()->create([
                    'clinic_id' => $clinic->id,
                    'treatment_plan_id' => $plan->id,
                    'tooth_fdi' => $quote->teeth_fdi,
                    'title' => (string) $item['title'],
                    'price_cents' => (int) $item['price_cents'],
                    'status' => 'planned',
                ]);
            }

            $signedAt = now();
            $body = sprintf(
                'Accetto il piano di cura "%s" — Opzione "%s" per importo complessivo €%s con pagamento in %d %s.',
                $quote->title,
                $chosenName,
                number_format($totalCents / 100, 2, ',', '.'),
                $installmentsCount,
                $installmentsCount === 1 ? 'unica soluzione' : 'rate mensili a tasso 0%',
            );

            $consent = DigitalConsent::query()->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $quote->patient_id,
                'treatment_plan_id' => $plan->id,
                'consent_type' => 'treatment_plan',
                'title' => "Accettazione Preventivo · {$chosenName}",
                'body_text' => $body,
                'status' => 'signed',
                'signature_data' => (string) $validated['signature_data'],
                'signer_name' => (string) $validated['signer_name'],
                'signed_at' => $signedAt,
                'signed_ip' => $request->ip(),
                'document_hash' => hash('sha256', $clinic->id.'|'.$quote->id.'|'.$body.'|'.$signedAt->toIso8601String()),
                'created_by' => $request->user()?->id,
            ]);

            $installmentPlanId = null;
            if ($installmentsCount > 1) {
                $instPlan = InstallmentPlan::query()->create([
                    'clinic_id' => $clinic->id,
                    'patient_id' => $quote->patient_id,
                    'treatment_plan_id' => $plan->id,
                    'title' => "{$quote->title} ({$chosenName})",
                    'total_cents' => $totalCents,
                    'deposit_cents' => 0,
                    'installments_count' => $installmentsCount,
                    'provider' => 'studio_internal',
                    'status' => 'active',
                ]);

                $base = intdiv($totalCents, $installmentsCount);
                $rem = $totalCents - ($base * $installmentsCount);
                for ($i = 1; $i <= $installmentsCount; $i++) {
                    Installment::query()->create([
                        'clinic_id' => $clinic->id,
                        'installment_plan_id' => $instPlan->id,
                        'number' => $i,
                        'amount_cents' => $base + ($i === $installmentsCount ? $rem : 0),
                        'due_date' => now()->addMonths($i)->toDateString(),
                        'status' => 'pending',
                    ]);
                }

                $installmentPlanId = $instPlan->id;
            }

            $quote->update([
                'status' => 'accepted',
                'selected_tier' => (string) $validated['tier'],
                'selected_installments' => $installmentsCount,
                'accepted_signature_data' => (string) $validated['signature_data'],
                'accepted_at' => $signedAt,
                'treatment_plan_id' => $plan->id,
                'installment_plan_id' => $installmentPlanId,
                'digital_consent_id' => $consent->id,
            ]);
        });

        return back()->with('status', "Preventivo firmato! Piano di cura, consenso SHA-256 e piano rateale ({$installmentsCount}x) creati automaticamente.");
    }
}
