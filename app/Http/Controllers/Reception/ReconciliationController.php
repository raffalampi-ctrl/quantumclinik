<?php

namespace App\Http\Controllers\Reception;

use App\Domain\Clinical\Models\Payment;
use App\Domain\Finance\Models\BankTransaction;
use App\Domain\Finance\Services\CsvBankStatementImporter;
use App\Domain\Finance\Services\PaymentReconciliationService;
use App\Domain\Tenancy\ClinicContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ReconciliationController extends Controller
{
    public function index(ClinicContext $clinicContext): Response
    {
        $clinic = $clinicContext->require();

        $transactions = BankTransaction::query()
            ->with(['payments.patient:id,first_name,last_name'])
            ->latest('booking_date')
            ->latest('id')
            ->limit(60)
            ->get()
            ->map(static fn (BankTransaction $tx): array => [
                'id' => $tx->id,
                'provider' => $tx->provider,
                'booking_date' => $tx->booking_date->format('Y-m-d'),
                'amount_cents' => $tx->amount_cents,
                'fee_cents' => $tx->fee_cents,
                'channel' => $tx->channel,
                'channel_label' => $tx->channelLabel(),
                'counterparty_name' => $tx->counterparty_name,
                'description' => $tx->description,
                'status' => $tx->status,
                'linked_payments' => $tx->payments->map(static fn (Payment $p): array => [
                    'id' => $p->id,
                    'patient_name' => $p->patient->full_name,
                    'amount_cents' => $p->amount_cents,
                    'receipt_reference' => $p->receipt_reference,
                ])->values()->all(),
            ])
            ->values();

        $unreconciledPayments = Payment::query()
            ->with('patient:id,first_name,last_name')
            ->where('reconciliation_status', 'unreconciled')
            ->where('method', '!=', 'cash')
            ->latest('paid_at')
            ->limit(60)
            ->get()
            ->map(static fn (Payment $p): array => [
                'id' => $p->id,
                'patient_id' => $p->patient_id,
                'patient_name' => $p->patient->full_name,
                'amount_cents' => $p->amount_cents,
                'method' => $p->method,
                'method_label' => $p->methodLabel(),
                'is_traceable' => $p->is_traceable,
                'sts_status' => $p->sts_status,
                'paid_at' => $p->paid_at->format('Y-m-d'),
                'receipt_reference' => $p->receipt_reference,
            ])
            ->values();

        $allPayments = Payment::query()->get(['amount_cents', 'is_traceable', 'reconciliation_status']);
        $totalCollectedCents = (int) $allPayments->sum('amount_cents');
        $traceableCents = (int) $allPayments->where('is_traceable', true)->sum('amount_cents');
        $reconciledCents = (int) $allPayments->where('reconciliation_status', 'reconciled')->sum('amount_cents');
        $totalFeesCents = (int) BankTransaction::query()->sum('fee_cents');

        return Inertia::render('reception/reconciliation', [
            'bankingSettings' => [
                'clinic_name' => $clinic->name,
                'iban' => $clinic->iban,
                'stripe_connect_account_id' => $clinic->stripe_connect_account_id,
                'stripe_connect_enabled' => $clinic->stripe_connect_enabled,
                'bank_feed_provider' => $clinic->bank_feed_provider,
            ],
            'stats' => [
                'total_collected_cents' => $totalCollectedCents,
                'traceable_cents' => $traceableCents,
                'reconciled_cents' => $reconciledCents,
                'unreconciled_count' => $unreconciledPayments->count(),
                'unmatched_transactions_count' => $transactions->where('status', 'unmatched')->count(),
                'total_fees_cents' => $totalFeesCents,
            ],
            'transactions' => $transactions,
            'unreconciledPayments' => $unreconciledPayments,
        ]);
    }

    public function importCsv(
        Request $request,
        ClinicContext $clinicContext,
        CsvBankStatementImporter $importer,
        PaymentReconciliationService $reconciliationService,
    ): RedirectResponse {
        $request->validate([
            'csv_file' => ['required', 'file', 'max:5120', 'mimes:csv,txt'],
        ]);

        $clinic = $clinicContext->require();
        /** @var UploadedFile $file */
        $file = $request->file('csv_file');
        /** @var User $actor */
        $actor = $request->user();

        $content = (string) file_get_contents($file->getRealPath());
        $importer->importFromString($clinic, $content);
        $reconciliationService->autoReconcile($clinic, $actor);

        return back();
    }

    public function simulateBankFeed(ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();

        // 1. Crea movimento Bonifico SEPA corrispondente al primo bonifico non riconciliato (se presente)
        $pendingTransfer = Payment::query()
            ->with('patient:id,first_name,last_name')
            ->where('reconciliation_status', 'unreconciled')
            ->where('method', 'bank_transfer')
            ->first();

        if ($pendingTransfer !== null) {
            BankTransaction::query()->create([
                'clinic_id' => $clinic->id,
                'provider' => 'mock',
                'external_id' => 'mock_sepa_'.Str::lower(Str::random(8)),
                'booking_date' => $pendingTransfer->paid_at->toDateString(),
                'amount_cents' => $pendingTransfer->amount_cents,
                'fee_cents' => 0,
                'channel' => 'bank_transfer',
                'counterparty_name' => $pendingTransfer->patient->full_name,
                'description' => 'Bonifico SEPA '.($pendingTransfer->receipt_reference ?? 'Saldo cure odontoiatriche'),
                'status' => 'unmatched',
            ]);
        }

        // 2. Crea movimento Lotto POS giornaliero aggregato sui pagamenti POS non riconciliati (meno 1.2% commissione POS)
        $pendingPos = Payment::query()
            ->where('reconciliation_status', 'unreconciled')
            ->where('method', 'card')
            ->get();

        if ($pendingPos->isNotEmpty()) {
            $firstDay = $pendingPos->first()->paid_at->toDateString();
            $sameDayPos = $pendingPos->filter(static fn (Payment $p): bool => $p->paid_at->toDateString() === $firstDay);
            $grossCents = (int) $sameDayPos->sum('amount_cents');
            $posFee = (int) round($grossCents * 0.012);

            BankTransaction::query()->create([
                'clinic_id' => $clinic->id,
                'provider' => 'mock',
                'external_id' => 'mock_pos_'.Str::lower(Str::random(8)),
                'booking_date' => $firstDay,
                'amount_cents' => $grossCents - $posFee,
                'fee_cents' => $posFee,
                'channel' => 'pos_batch',
                'counterparty_name' => 'Nexi Payments · Chiusura POS',
                'description' => "Accredito Lotto POS giornaliero ({$sameDayPos->count()} transazioni PagoBANCOMAT/Carte)",
                'status' => 'unmatched',
            ]);
        }

        return back();
    }

    public function autoMatch(
        Request $request,
        ClinicContext $clinicContext,
        PaymentReconciliationService $reconciliationService,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        $reconciliationService->autoReconcile($clinicContext->require(), $actor);

        return back();
    }

    public function manualMatch(
        Request $request,
        PaymentReconciliationService $reconciliationService,
    ): RedirectResponse {
        $validated = $request->validate([
            'bank_transaction_id' => ['required', 'integer'],
            'payment_ids' => ['required', 'array', 'min:1'],
            'payment_ids.*' => ['integer'],
        ]);

        /** @var BankTransaction $tx */
        $tx = BankTransaction::query()->whereKey((int) $validated['bank_transaction_id'])->firstOrFail();
        /** @var User $actor */
        $actor = $request->user();

        $paymentIds = array_values(array_map('intval', $validated['payment_ids']));
        $reconciliationService->linkPayments($tx, $paymentIds, $actor);

        return back();
    }

    public function updateBankingSettings(Request $request, ClinicContext $clinicContext): RedirectResponse
    {
        $validated = $request->validate([
            'iban' => ['nullable', 'string', 'max:40'],
            'bank_feed_provider' => ['required', 'in:csv_manual,fabrick,tink'],
            'stripe_connect_enabled' => ['required', 'boolean'],
        ]);

        $clinic = $clinicContext->require();
        $connectId = $clinic->stripe_connect_account_id;

        if ((bool) $validated['stripe_connect_enabled'] && ($connectId === null || $connectId === '')) {
            $connectId = 'acct_qc_'.Str::lower(Str::random(12));
        }

        $clinic->forceFill([
            'iban' => $validated['iban'] ?? null,
            'bank_feed_provider' => (string) $validated['bank_feed_provider'],
            'stripe_connect_enabled' => (bool) $validated['stripe_connect_enabled'],
            'stripe_connect_account_id' => $connectId,
        ])->save();

        return back();
    }
}
