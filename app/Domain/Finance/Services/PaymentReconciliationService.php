<?php

namespace App\Domain\Finance\Services;

use App\Domain\Clinical\Models\Payment;
use App\Domain\Finance\Models\BankTransaction;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Services\AuditLogger;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class PaymentReconciliationService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Esegue il matching automatico:
     * 1) 1-a-1 per bonifici SEPA / Stripe (importo esatto + causale/cognome/riferimento ricevuta)
     * 2) 1-a-N per Lotti POS giornalieri (somma dei pagamenti POS della giornata con tolleranza commissioni <= 3.5%)
     *
     * @return array{matched_transactions: int, matched_payments: int}
     */
    public function autoReconcile(Clinic $clinic, ?User $actor = null): array
    {
        $unmatchedTransactions = BankTransaction::query()
            ->forClinic($clinic)
            ->where('status', 'unmatched')
            ->orderBy('booking_date')
            ->get();

        $matchedTxCount = 0;
        $matchedPaymentsCount = 0;

        foreach ($unmatchedTransactions as $tx) {
            if ($tx->channel === 'pos_batch') {
                $batchPayments = $this->findPosBatchMatch($clinic, $tx);
                if ($batchPayments->isNotEmpty()) {
                    $grossCents = (int) $batchPayments->sum('amount_cents');
                    $inferredFee = max(0, $grossCents - $tx->amount_cents);

                    $this->linkPayments(
                        transaction: $tx,
                        paymentIds: array_values($batchPayments->map(static fn (Payment $p): int => $p->id)->all()),
                        actor: $actor,
                        feeCents: $inferredFee,
                    );
                    $matchedTxCount++;
                    $matchedPaymentsCount += $batchPayments->count();
                }

                continue;
            }

            $singlePayment = $this->findSingleMatch($clinic, $tx);
            if ($singlePayment !== null) {
                $this->linkPayments(
                    transaction: $tx,
                    paymentIds: [$singlePayment->id],
                    actor: $actor,
                );
                $matchedTxCount++;
                $matchedPaymentsCount++;
            }
        }

        return [
            'matched_transactions' => $matchedTxCount,
            'matched_payments' => $matchedPaymentsCount,
        ];
    }

    /**
     * Collega manualmente o automaticamente 1 movimento bancario a 1 o N pagamenti (Lotto POS).
     *
     * @param  list<int>  $paymentIds
     */
    public function linkPayments(
        BankTransaction $transaction,
        array $paymentIds,
        ?User $actor = null,
        ?int $feeCents = null,
    ): BankTransaction {
        /** @var Collection<int, Payment> $payments */
        $payments = Payment::query()
            ->forClinic($transaction->clinic_id)
            ->whereIn('id', $paymentIds)
            ->get();

        if ($payments->isEmpty()) {
            return $transaction;
        }

        $grossCents = (int) $payments->sum('amount_cents');
        $resolvedFee = $feeCents ?? max(0, $grossCents - $transaction->amount_cents);

        DB::transaction(function () use ($transaction, $payments, $actor, $resolvedFee): void {
            $syncData = [];
            foreach ($payments as $payment) {
                $syncData[$payment->id] = [
                    'clinic_id' => $transaction->clinic_id,
                    'matched_amount_cents' => $payment->amount_cents,
                ];

                $payment->forceFill([
                    'reconciliation_status' => 'reconciled',
                    'reconciled_at' => now(),
                ])->save();
            }

            $transaction->payments()->sync($syncData);
            $transaction->forceFill([
                'status' => 'reconciled',
                'fee_cents' => $resolvedFee,
                'reconciled_by' => $actor?->id,
                'reconciled_at' => now(),
            ])->save();
        });

        $this->auditLogger->record(
            action: 'bank_transaction_reconciled',
            auditable: $transaction,
            metadata: [
                'payment_ids' => $payments->pluck('id')->values()->all(),
                'amount_cents' => $transaction->amount_cents,
                'fee_cents' => $resolvedFee,
            ],
            user: $actor,
            clinicId: $transaction->clinic_id,
        );

        return $transaction->refresh();
    }

    private function findSingleMatch(Clinic $clinic, BankTransaction $tx): ?Payment
    {
        $candidates = Payment::query()
            ->forClinic($clinic)
            ->with('patient:id,first_name,last_name,fiscal_code')
            ->where('reconciliation_status', 'unreconciled')
            ->where('amount_cents', $tx->amount_cents)
            ->whereBetween('paid_at', [
                $tx->booking_date->subDays(7)->startOfDay(),
                $tx->booking_date->addDays(5)->endOfDay(),
            ])
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        $haystack = mb_strtolower(($tx->counterparty_name ?? '').' '.($tx->description ?? ''));

        // Priorità 1: match per riferimento ricevuta o cognome paziente nella causale/ordinante
        foreach ($candidates as $payment) {
            if ($payment->receipt_reference !== null && $payment->receipt_reference !== '' && str_contains($haystack, mb_strtolower($payment->receipt_reference))) {
                return $payment;
            }

            if (str_contains($haystack, mb_strtolower($payment->patient->last_name))) {
                return $payment;
            }
        }

        // Priorità 2: unico pagamento non riconciliato di pari importo nella finestra temporale
        return $candidates->count() === 1 ? $candidates->first() : null;
    }

    /**
     * @return Collection<int, Payment>
     */
    private function findPosBatchMatch(Clinic $clinic, BankTransaction $tx): Collection
    {
        // Cerca i pagamenti POS/Carta non riconciliati del giorno dell'accredito o dei 2 giorni precedenti
        foreach ([0, 1, 2] as $daysBack) {
            $targetDay = $tx->booking_date->subDays($daysBack);

            $dayPayments = Payment::query()
                ->forClinic($clinic)
                ->where('reconciliation_status', 'unreconciled')
                ->where('method', 'card')
                ->whereBetween('paid_at', [$targetDay->startOfDay(), $targetDay->endOfDay()])
                ->get();

            if ($dayPayments->isEmpty()) {
                continue;
            }

            $gross = (int) $dayPayments->sum('amount_cents');
            // Accetta accredito netto tra il 96.5% e il 100% del lordo (commissioni POS fino al 3.5%)
            if ($tx->amount_cents <= $gross && $tx->amount_cents >= (int) floor($gross * 0.965)) {
                return $dayPayments;
            }
        }

        return collect();
    }
}
