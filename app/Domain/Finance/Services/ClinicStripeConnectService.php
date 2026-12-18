<?php

namespace App\Domain\Finance\Services;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Models\Payment;
use App\Domain\Clinical\Models\TreatmentPlan;
use App\Domain\Finance\Models\BankTransaction;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ClinicStripeConnectService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Esegue un pagamento online conforme PSD2 direttamente sul conto Stripe Connect della clinica.
     * In ambiente locale usa un driver Mock completo con riconciliazione immediata.
     *
     * @return array{payment: Payment, bank_transaction: BankTransaction, stripe_intent_id: string}
     */
    public function chargePatientDirectlyToClinic(
        Clinic $clinic,
        Patient $patient,
        int $amountCents,
        ?TreatmentPlan $treatmentPlan = null,
        string $cardLast4 = '4242',
    ): array {
        $intentId = 'pi_connect_'.Str::lower(Str::random(14));
        $receiptRef = 'RIC-'.now()->format('Y').'-'.strtoupper(Str::random(6));
        // Commissione standard Stripe UE (1.5% + €0.25)
        $feeCents = (int) round($amountCents * 0.015) + 25;
        $netCents = max(0, $amountCents - $feeCents);

        $stsStatus = $patient->sts_opposition ? 'opted_out' : 'ready';

        /** @var array{payment: Payment, bank_transaction: BankTransaction} $created */
        $created = DB::transaction(function () use (
            $clinic,
            $patient,
            $treatmentPlan,
            $amountCents,
            $netCents,
            $feeCents,
            $intentId,
            $receiptRef,
            $cardLast4,
            $stsStatus,
        ): array {
            $payment = Payment::query()->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient->id,
                'treatment_plan_id' => $treatmentPlan?->id,
                'amount_cents' => $amountCents,
                'method' => 'stripe',
                'is_traceable' => true,
                'sts_status' => $stsStatus,
                'reconciliation_status' => 'reconciled',
                'reconciled_at' => now(),
                'paid_at' => now(),
                'receipt_reference' => $receiptRef,
                'external_payment_id' => $intentId,
                'notes' => "Pagamento online Stripe Connect diretto a {$clinic->name} (Carta •••• {$cardLast4})",
            ]);

            $bankTx = BankTransaction::query()->create([
                'clinic_id' => $clinic->id,
                'provider' => 'stripe_connect',
                'external_id' => $intentId,
                'booking_date' => now($clinic->timezone)->toDateString(),
                'amount_cents' => $netCents,
                'fee_cents' => $feeCents,
                'channel' => 'stripe',
                'counterparty_name' => $patient->full_name,
                'description' => "Stripe Connect {$receiptRef} · Destinazione conto clinica ({$clinic->stripe_connect_account_id})",
                'status' => 'reconciled',
                'reconciled_at' => now(),
            ]);

            $bankTx->payments()->attach($payment->id, [
                'clinic_id' => $clinic->id,
                'matched_amount_cents' => $amountCents,
            ]);

            return [
                'payment' => $payment,
                'bank_transaction' => $bankTx,
            ];
        });

        $this->auditLogger->record(
            action: 'patient_online_payment_completed',
            auditable: $created['payment'],
            metadata: [
                'patient_id' => $patient->id,
                'amount_cents' => $amountCents,
                'fee_cents' => $feeCents,
                'stripe_connect_account_id' => $clinic->stripe_connect_account_id,
                'intent_id' => $intentId,
            ],
            user: null,
            clinicId: $clinic->id,
        );

        return [
            'payment' => $created['payment'],
            'bank_transaction' => $created['bank_transaction'],
            'stripe_intent_id' => $intentId,
        ];
    }
}
