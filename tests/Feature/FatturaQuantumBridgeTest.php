<?php

use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Models\Payment;
use App\Domain\Clinical\Models\TreatmentPlan;
use App\Domain\Clinical\Models\TreatmentPlanItem;
use App\Domain\Finance\Models\QuantumInvoice;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\PurchaseOrder;
use App\Domain\Inventory\Models\PurchaseOrderItem;
use App\Domain\Inventory\Models\Supplier;
use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;

it('computes studio balance sheet, syncs payments and supplier orders to FatturaQuantum, issues B2B invoices, and processes signed HMAC webhooks', function (): void {
    $org = Organization::query()->create([
        'name' => 'Gruppo Bilancio Test',
        'slug' => 'gruppo-bilancio-'.uniqid(),
        'plan_tier' => 'pro',
    ]);

    $clinic = Clinic::query()->create([
        'organization_id' => $org->id,
        'name' => 'Studio Dentistico Bilancio',
        'slug' => 'studio-bilancio-'.uniqid(),
        'city' => 'Milano',
        'is_active' => true,
        'fq_enabled' => true,
        'fq_driver' => 'mock',
        'fq_web_url' => 'http://localhost:5174',
        'fq_api_url' => 'http://localhost:4000',
    ]);

    $owner = User::factory()->create(['default_clinic_id' => $clinic->id]);
    $owner->attachToClinic($clinic, ClinicRole::Owner);

    $doctor = User::factory()->create(['default_clinic_id' => $clinic->id]);
    $doctor->attachToClinic($clinic, ClinicRole::Doctor, commissionRate: 40.0);

    $patient = Patient::query()->create([
        'clinic_id' => $clinic->id,
        'first_name' => 'Marco',
        'last_name' => 'Bellini',
        'fiscal_code' => 'BLLMRA80A01F205Z',
        'phone' => '+393331112233',
    ]);

    $plan = TreatmentPlan::query()->create([
        'clinic_id' => $clinic->id,
        'patient_id' => $patient->id,
        'title' => 'Riabilitazione',
        'status' => 'accepted',
        'total_cents' => 50000,
    ]);

    TreatmentPlanItem::query()->create([
        'clinic_id' => $clinic->id,
        'treatment_plan_id' => $plan->id,
        'title' => 'Corona Zirconia',
        'price_cents' => 50000,
        'status' => 'completed',
        'performed_by' => $doctor->id,
        'completed_at' => now(),
    ]);

    // 500 EUR incassati via POS (tracciabili)
    Payment::query()->create([
        'clinic_id' => $clinic->id,
        'patient_id' => $patient->id,
        'treatment_plan_id' => $plan->id,
        'amount_cents' => 50000,
        'method' => 'pos',
        'is_traceable' => true,
        'sts_status' => 'pending',
        'reconciliation_status' => 'unreconciled',
        'paid_at' => now(),
        'receipt_reference' => 'RIC-2026-0001',
    ]);

    $supplier = Supplier::query()->create([
        'clinic_id' => $clinic->id,
        'name' => 'Henry Schein Krugg S.r.l.',
        'vat_number' => 'IT01234567890',
    ]);

    $item = InventoryItem::query()->create([
        'clinic_id' => $clinic->id,
        'supplier_id' => $supplier->id,
        'sku' => 'COMP-A2',
        'name' => 'Composito A2',
        'unit' => 'pz',
        'quantity_on_hand' => 10,
        'min_quantity' => 2,
        'unit_cost_cents' => 2500,
    ]);

    // 100 EUR ordine fornitore ricevuto
    $order = PurchaseOrder::query()->create([
        'clinic_id' => $clinic->id,
        'supplier_id' => $supplier->id,
        'order_number' => 'PO-2026-001',
        'status' => 'received',
        'total_cents' => 10000,
        'ordered_at' => now()->subDays(2),
        'received_at' => now(),
    ]);

    PurchaseOrderItem::query()->create([
        'clinic_id' => $clinic->id,
        'purchase_order_id' => $order->id,
        'inventory_item_id' => $item->id,
        'quantity_ordered' => 4,
        'quantity_received' => 4,
        'unit_cost_cents' => 2500,
    ]);

    // Pagina Fatture & Bilancio carica KPI corretti:
    // Ricavi 500€ - Costi 100€ - Provvigioni (40% di 500€ = 200€) = Margine 200€
    $this->actingAs($owner)
        ->get('/fatturaquantum')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('reception/fatturaquantum')
            ->where('balanceSheet.revenues_cents', 50000)
            ->where('balanceSheet.material_costs_cents', 10000)
            ->where('balanceSheet.doctor_commissions_cents', 20000)
            ->where('balanceSheet.operating_margin_cents', 20000)
            ->where('balanceSheet.unsynced_payments_count', 1)
            ->where('balanceSheet.unsynced_orders_count', 1)
        );

    // Sincronizzazione in modalità mock crea 1 documento attivo + 1 passivo
    $this->actingAs($owner)
        ->post('/fatturaquantum/sync')
        ->assertRedirect();

    expect(QuantumInvoice::query()->withoutGlobalScope('clinic')->where('clinic_id', $clinic->id)->count())->toBe(2);

    // Aggiornamento configurazione verso live HTTP + secret webhook
    $this->actingAs($owner)
        ->post('/fatturaquantum/settings', [
            'fq_enabled' => true,
            'fq_driver' => 'http',
            'fq_web_url' => 'http://localhost:5174',
            'fq_api_url' => 'http://localhost:4000',
            'fq_api_key' => 'fq_live_test_key_123',
            'fq_webhook_secret' => 'whsec_quantum_test_secret',
        ])
        ->assertRedirect();

    Http::fake([
        'http://localhost:4000/api/integrations/rl-quantum/ingest-invoice' => Http::response([
            'invoice' => ['id' => 'fq_inv_999'],
        ], 201),
    ]);

    // Emissione fattura B2B in modalità live HTTP invia header X-API-Key e payload RL Quantum Bridge
    $this->actingAs($owner)
        ->post('/fatturaquantum/invoices', [
            'counterparty_name' => 'Clinica Partner S.r.l.',
            'counterparty_vat' => 'IT98765432109',
            'sdi_code' => 'M5UXCR1',
            'description' => 'Lavorazione protesica CAD/CAM',
            'amount_eur' => 300,
            'vat_rate' => 22,
        ])
        ->assertRedirect();

    Http::assertSent(static fn (HttpClientRequest $req): bool => $req->url() === 'http://localhost:4000/api/integrations/rl-quantum/ingest-invoice'
        && $req->header('X-API-Key')[0] === 'fq_live_test_key_123'
        && $req['sourceApp'] === 'RLQ_CLINIK'
        && $req['customer']['sdiCode'] === 'M5UXCR1');

    $b2bInvoice = QuantumInvoice::query()
        ->withoutGlobalScope('clinic')
        ->where('clinic_id', $clinic->id)
        ->where('external_invoice_id', 'fq_inv_999')
        ->firstOrFail();

    expect($b2bInvoice->gross_cents)->toBe(36600)
        ->and($b2bInvoice->is_paid)->toBeFalse();

    // Webhook HMAC non valido -> 401
    $webhookPayload = json_encode(['invoiceId' => 'fq_inv_999'], JSON_THROW_ON_ERROR);
    $this->call(
        'POST',
        "/api/v1/integrations/fatturaquantum/webhook/{$clinic->id}",
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RLQUANTUM_EVENT' => 'invoice.paid',
            'HTTP_X_RLQUANTUM_SIGNATURE' => 'sha256=invalid',
        ],
        $webhookPayload,
    )->assertUnauthorized();

    // Webhook HMAC valido -> 200 e fattura marcata saldata
    $validSignature = 'sha256='.hash_hmac('sha256', $webhookPayload, 'whsec_quantum_test_secret');
    $this->call(
        'POST',
        "/api/v1/integrations/fatturaquantum/webhook/{$clinic->id}",
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RLQUANTUM_EVENT' => 'invoice.paid',
            'HTTP_X_RLQUANTUM_SIGNATURE' => $validSignature,
        ],
        $webhookPayload,
    )->assertOk();

    expect($b2bInvoice->fresh()?->is_paid)->toBeTrue();
});
