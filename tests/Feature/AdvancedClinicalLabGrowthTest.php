<?php

use App\Domain\Clinical\Models\ChairPrepChecklist;
use App\Domain\Clinical\Models\ClinicalMediaItem;
use App\Domain\Clinical\Models\DigitalConsent;
use App\Domain\Clinical\Models\ImplantLotRecord;
use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Models\Payment;
use App\Domain\Clinical\Models\Prescription;
use App\Domain\Clinical\Models\SterilizationCycle;
use App\Domain\Finance\Models\QuantumInvoice;
use App\Domain\Growth\Models\Installment;
use App\Domain\Growth\Models\InstallmentPlan;
use App\Domain\Growth\Models\RecallEntry;
use App\Domain\Growth\Models\ReviewRequest;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Lab\Models\LabOrder;
use App\Domain\Scheduling\Enums\AppointmentSource;
use App\Domain\Scheduling\Enums\AppointmentStatus;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Scheduling\Models\Chair;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('supports full Clinic-to-Lab MDR/FatturaQuantum workflow, digital consents, prescriptions, autoclave/implant lots, 730 STS XML, recall/installments/reviews, ASO chairside stock consumption, and radiograph annotations', function (): void {
    Storage::fake('local');

    $org = Organization::query()->create([
        'name' => 'Gruppo Full Suite',
        'slug' => 'gruppo-full-suite-'.uniqid(),
        'plan_tier' => 'pro',
        'vat_number' => 'IT12345678901',
    ]);

    $studio = Clinic::query()->create([
        'organization_id' => $org->id,
        'name' => 'Studio Odontoiatrico Suite',
        'slug' => 'studio-suite-'.uniqid(),
        'facility_type' => 'dental_clinic',
        'city' => 'Milano',
        'is_active' => true,
    ]);

    $lab = Clinic::query()->create([
        'organization_id' => $org->id,
        'name' => 'Lab CAD/CAM Partner',
        'slug' => 'lab-cadcam-'.uniqid(),
        'facility_type' => 'dental_lab',
        'city' => 'Milano',
        'is_active' => true,
    ]);

    $owner = User::factory()->create(['default_clinic_id' => $studio->id]);
    $owner->attachToClinic($studio, ClinicRole::Owner);

    $aso = User::factory()->create(['default_clinic_id' => $studio->id]);
    $aso->attachToClinic($studio, ClinicRole::Assistant);

    $patient = Patient::query()->create([
        'clinic_id' => $studio->id,
        'first_name' => 'Elena',
        'last_name' => 'Conti',
        'fiscal_code' => 'CNTLNE85C41F205K',
        'phone' => '+393339998877',
    ]);

    // 1. Ponte Studio <-> Laboratorio + MDR 2017/745 + Fattura B2B 4%
    $this->actingAs($owner)
        ->post('/lab-orders', [
            'patient_id' => $patient->id,
            'lab_clinic_id' => $lab->id,
            'work_type' => 'Corona Zirconia',
            'teeth_fdi' => '14',
            'shade_vita' => 'A2',
            'material' => 'Zirconia CE',
            'price_eur' => 300,
        ])
        ->assertRedirect();

    $order = LabOrder::query()->firstOrFail();
    $this->actingAs($owner)
        ->patch("/lab-orders/{$order->id}/status", ['status' => 'ceramic'])
        ->assertRedirect();
    $this->actingAs($owner)
        ->post("/lab-orders/{$order->id}/mdr")
        ->assertRedirect();
    $this->actingAs($owner)
        ->get("/lab-orders/{$order->id}/mdr-certificate")
        ->assertOk()
        ->assertSee('2017/745');
    $this->actingAs($owner)
        ->post("/lab-orders/{$order->id}/invoice")
        ->assertRedirect();

    expect($order->fresh()?->mdr_conformity_issued_at)->not->toBeNull()
        ->and($order->fresh()?->quantum_invoice_id)->not->toBeNull()
        ->and(QuantumInvoice::query()->withoutGlobalScope('clinic')->count())->toBe(1);

    // 2. Consensi Digitali, Ricette, Autoclave, Lotti Impianti & Export XML 730
    $this->actingAs($owner)
        ->post('/compliance/consents', [
            'patient_id' => $patient->id,
            'consent_type' => 'implantology',
            'title' => 'Consenso Implantologia',
            'body_text' => 'Testo consenso informato.',
        ])
        ->assertRedirect();

    $consent = DigitalConsent::query()->withoutGlobalScope('clinic')->firstOrFail();
    $this->actingAs($owner)
        ->post("/compliance/consents/{$consent->id}/sign", [
            'signer_name' => 'Elena Conti',
            'signature_data' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
        ])
        ->assertRedirect();

    expect($consent->fresh()?->status)->toBe('signed')
        ->and($consent->fresh()?->document_hash)->not->toBeNull();

    $this->actingAs($owner)
        ->post('/compliance/prescriptions', [
            'patient_id' => $patient->id,
            'title' => 'Post-Estrazione',
            'medications' => [
                ['drug' => 'Ibuprofene 600mg', 'dosage' => '1 cp al bisogno', 'duration' => '3 gg'],
            ],
            'post_op_instructions' => 'Ghiaccio per 4 ore.',
        ])
        ->assertRedirect();
    expect(Prescription::query()->withoutGlobalScope('clinic')->count())->toBe(1);

    $this->actingAs($owner)
        ->post('/compliance/sterilization', [
            'autoclave_name' => 'Euronda E10',
            'cycle_number' => 'C-201',
            'program_name' => 'Ciclo B 134C',
            'temperature_c' => 134.0,
            'pressure_bar' => 2.1,
            'duration_minutes' => 45,
            'chemical_indicator_passed' => true,
            'biological_test_passed' => true,
        ])
        ->assertRedirect();
    $cycle = SterilizationCycle::query()->withoutGlobalScope('clinic')->firstOrFail();

    $this->actingAs($owner)
        ->post('/compliance/implant-lots', [
            'patient_id' => $patient->id,
            'sterilization_cycle_id' => $cycle->id,
            'brand' => 'Straumann',
            'model' => 'BLX 4.0',
            'lot_number' => 'LOT-999',
            'tooth_fdi' => '46',
        ])
        ->assertRedirect();
    expect(ImplantLotRecord::query()->withoutGlobalScope('clinic')->count())->toBe(1);

    Payment::query()->create([
        'clinic_id' => $studio->id,
        'patient_id' => $patient->id,
        'amount_cents' => 15000,
        'method' => 'pos',
        'is_traceable' => true,
        'sts_status' => 'pending',
        'reconciliation_status' => 'unreconciled',
        'paid_at' => now(),
        'receipt_reference' => 'RIC-730-01',
    ]);

    $this->actingAs($owner)
        ->get('/compliance/sts-xml')
        ->assertOk()
        ->assertSee('CNTLNE85C41F205K', false)
        ->assertSee('<pagamentoTracciato>SI</pagamentoTracciato>', false);

    // 3. Recall 6 mesi, Rateizzazioni & Recensioni Google
    $this->actingAs($owner)
        ->post('/growth/recalls/scan')
        ->assertRedirect();
    $recall = RecallEntry::query()->withoutGlobalScope('clinic')->firstOrFail();
    $this->actingAs($owner)
        ->post("/growth/recalls/{$recall->id}/send")
        ->assertRedirect();
    expect($recall->fresh()?->status)->toBe('sent');

    $this->actingAs($owner)
        ->post('/growth/installments', [
            'patient_id' => $patient->id,
            'title' => 'Impianto Rateale',
            'total_eur' => 1200,
            'deposit_eur' => 200,
            'installments_count' => 4,
            'provider' => 'studio_internal',
        ])
        ->assertRedirect();
    $plan = InstallmentPlan::query()->withoutGlobalScope('clinic')->firstOrFail();
    $firstInst = Installment::query()->withoutGlobalScope('clinic')->where('installment_plan_id', $plan->id)->firstOrFail();
    $this->actingAs($owner)
        ->post("/growth/installments/{$firstInst->id}/pay")
        ->assertRedirect();
    expect($firstInst->fresh()?->status)->toBe('paid');

    $this->actingAs($owner)
        ->post('/growth/reviews', ['patient_id' => $patient->id])
        ->assertRedirect();
    $review = ReviewRequest::query()->withoutGlobalScope('clinic')->firstOrFail();
    $this->actingAs($owner)
        ->post("/growth/reviews/{$review->id}/feedback", ['rating' => 5, 'feedback_comment' => 'Ottimo!'])
        ->assertRedirect();
    expect($review->fresh()?->redirected_to_google)->toBeTrue();

    // 4. Vista ASO (checklist + scarico 1-tap magazzino) & Annotazione Radiografie
    $chair = Chair::query()->create(['clinic_id' => $studio->id, 'name' => 'Poltrona 1', 'is_active' => true]);
    $service = Service::query()->create(['clinic_id' => $studio->id, 'name' => 'Igiene', 'duration_minutes' => 45, 'default_price_cents' => 9000, 'is_active' => true]);
    $appt = Appointment::query()->create([
        'clinic_id' => $studio->id,
        'patient_id' => $patient->id,
        'doctor_id' => $owner->id,
        'chair_id' => $chair->id,
        'service_id' => $service->id,
        'starts_at' => now()->addHour(),
        'ends_at' => now()->addHours(2),
        'status' => AppointmentStatus::Confirmed,
        'source' => AppointmentSource::Manual,
    ]);

    $invItem = InventoryItem::query()->create([
        'clinic_id' => $studio->id,
        'sku' => 'GUANTI-M',
        'name' => 'Guanti Nitrile',
        'category' => 'consumables',
        'unit' => 'pz',
        'stock_quantity' => 20,
        'reorder_level' => 5,
        'reorder_quantity' => 10,
        'unit_cost_cents' => 800,
    ]);

    $this->actingAs($aso)
        ->post("/aso/checklists/{$appt->id}", [
            'chair_disinfected' => true,
            'sterile_kit_verified' => true,
            'consent_verified' => true,
            'radiograph_ready' => true,
            'sterilization_barcode' => $cycle->barcode_label,
        ])
        ->assertRedirect();
    expect(ChairPrepChecklist::query()->withoutGlobalScope('clinic')->first()?->completed_at)->not->toBeNull();

    $this->actingAs($aso)
        ->post('/aso/consume-stock', [
            'inventory_item_id' => $invItem->id,
            'patient_id' => $patient->id,
            'quantity' => 2,
        ])
        ->assertRedirect();
    expect($invItem->fresh()?->stock_quantity)->toBe(18);

    // Upload radiograph & save clinical annotations
    $this->actingAs($owner)
        ->post("/patients/{$patient->id}/clinical-media", [
            'media_type' => 'radiograph',
            'title' => 'OPT Controllo',
            'file' => UploadedFile::fake()->image('opt.png', 400, 300),
        ])
        ->assertRedirect();

    $media = ClinicalMediaItem::query()->withoutGlobalScope('clinic')->firstOrFail();
    $this->actingAs($owner)
        ->post("/clinical-media/{$media->id}/annotations", [
            'annotations' => [
                ['id' => 'a1', 'x' => 45.5, 'y' => 52.0, 'label' => 'Dente 46 OK', 'color' => '#14b8a6'],
            ],
        ])
        ->assertRedirect();
    expect($media->fresh()?->annotations)->toHaveCount(1);
});
