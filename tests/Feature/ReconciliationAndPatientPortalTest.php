<?php

use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Models\Payment;
use App\Domain\Finance\Models\BankTransaction;
use App\Domain\Finance\Services\CsvBankStatementImporter;
use App\Domain\Finance\Services\PaymentReconciliationService;
use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\Clinic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('csv bank importer and reconciliation engine match both 1-to-1 SEPA transfers and 1-to-N daily POS batches with fees', function (): void {
    $clinic = Clinic::factory()->create();
    $owner = User::factory()->create();
    $owner->attachToClinic($clinic, ClinicRole::Owner);

    $patientA = Patient::factory()->create(['clinic_id' => $clinic->id, 'first_name' => 'Alessandro', 'last_name' => 'Moretti']);
    $patientB = Patient::factory()->create(['clinic_id' => $clinic->id, 'first_name' => 'Chiara', 'last_name' => 'Lombardi']);

    $date = now()->toDateString();

    // 1. Unreconciled SEPA bank transfer (€250)
    $sepaPayment = Payment::query()->create([
        'clinic_id' => $clinic->id,
        'patient_id' => $patientA->id,
        'amount_cents' => 25000,
        'method' => 'bank_transfer',
        'is_traceable' => true,
        'sts_status' => 'ready',
        'reconciliation_status' => 'unreconciled',
        'paid_at' => now(),
        'receipt_reference' => 'RIC-2026-SEPA1',
    ]);

    // 2. Two unreconciled daily POS payments (€100 + €150 = €250 gross)
    $pos1 = Payment::query()->create([
        'clinic_id' => $clinic->id,
        'patient_id' => $patientA->id,
        'amount_cents' => 10000,
        'method' => 'card',
        'is_traceable' => true,
        'sts_status' => 'ready',
        'reconciliation_status' => 'unreconciled',
        'paid_at' => now(),
    ]);
    $pos2 = Payment::query()->create([
        'clinic_id' => $clinic->id,
        'patient_id' => $patientB->id,
        'amount_cents' => 15000,
        'method' => 'card',
        'is_traceable' => true,
        'sts_status' => 'ready',
        'reconciliation_status' => 'unreconciled',
        'paid_at' => now(),
    ]);

    // Import Italian CSV with SEPA €250,00 and Nexi POS batch €247,00 (€3,00 fee)
    $csv = implode("\n", [
        'data;importo;ordinante;causale',
        "{$date};250,00;Moretti Alessandro;Bonifico saldo RIC-2026-SEPA1",
        "{$date};247,00;Nexi Payments POS;Chiusura Lotto POS giornaliero",
    ]);

    $imported = app(CsvBankStatementImporter::class)->importFromString($clinic, $csv);
    expect($imported)->toHaveCount(2);

    $summary = app(PaymentReconciliationService::class)->autoReconcile($clinic, $owner);
    expect($summary['matched_transactions'])->toBe(2);
    expect($summary['matched_payments'])->toBe(3);

    expect($sepaPayment->fresh()->reconciliation_status)->toBe('reconciled');
    expect($pos1->fresh()->reconciliation_status)->toBe('reconciled');
    expect($pos2->fresh()->reconciliation_status)->toBe('reconciled');

    $posTx = BankTransaction::query()->withoutGlobalScope('clinic')->where('channel', 'pos_batch')->firstOrFail();
    expect($posTx->status)->toBe('reconciled');
    expect($posTx->fee_cents)->toBe(300);
});

test('patient portal authenticates independently, processes direct Stripe Connect payment, isolates receipts, and handles STS opposition', function (): void {
    $clinic = Clinic::factory()->create([
        'iban' => 'IT60X0542811101000000123456',
        'stripe_connect_account_id' => 'acct_qc_test',
        'stripe_connect_enabled' => true,
    ]);

    $patientA = Patient::factory()->create([
        'clinic_id' => $clinic->id,
        'email' => 'paziente.a@example.it',
        'portal_password' => 'secret123',
        'portal_enabled' => true,
        'sts_opposition' => false,
    ]);
    $patientB = Patient::factory()->create([
        'clinic_id' => $clinic->id,
        'email' => 'paziente.b@example.it',
        'portal_password' => 'secret123',
        'portal_enabled' => true,
    ]);

    $paymentB = Payment::query()->create([
        'clinic_id' => $clinic->id,
        'patient_id' => $patientB->id,
        'amount_cents' => 8000,
        'method' => 'card',
        'is_traceable' => true,
        'sts_status' => 'ready',
        'reconciliation_status' => 'unreconciled',
        'paid_at' => now(),
    ]);

    // Unauthenticated patient redirected to login
    $this->get(route('patient.portal.home'))->assertRedirect(route('patient.portal.login'));

    // Login as Patient A
    $this->post(route('patient.portal.login.store'), [
        'identifier' => 'paziente.a@example.it',
        'password' => 'secret123',
    ])->assertRedirect(route('patient.portal.home'));

    $this->get(route('patient.portal.home'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('patient/portal')
            ->where('patient.id', $patientA->id));

    // Online payment via Stripe Connect direct to clinic
    $this->post(route('patient.portal.pay'), [
        'amount_eur' => 120,
        'card_last4' => '4242',
    ])->assertRedirect();

    $paymentA = Payment::query()->withoutGlobalScope('clinic')->where('patient_id', $patientA->id)->firstOrFail();
    expect($paymentA->amount_cents)->toBe(12000);
    expect($paymentA->method)->toBe('stripe');
    expect($paymentA->is_traceable)->toBeTrue();
    expect($paymentA->reconciliation_status)->toBe('reconciled');
    expect($paymentA->sts_status)->toBe('ready');

    // Patient A can view their own Italian B2C receipt
    $this->get(route('patient.portal.receipt', $paymentA->id))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('patient/receipt')
            ->where('payment.id', $paymentA->id));

    // Strict patient isolation: Patient A CANNOT view Patient B's receipt
    $this->get(route('patient.portal.receipt', $paymentB->id))->assertNotFound();

    // STS opt-out toggle works and marks next payment as opted_out
    $this->post(route('patient.portal.sts-opposition'))->assertRedirect();
    expect($patientA->fresh()->sts_opposition)->toBeTrue();

    $this->post(route('patient.portal.pay'), ['amount_eur' => 50])->assertRedirect();
    $secondPayment = Payment::query()->withoutGlobalScope('clinic')->where('patient_id', $patientA->id)->latest('id')->firstOrFail();
    expect($secondPayment->sts_status)->toBe('opted_out');
});
