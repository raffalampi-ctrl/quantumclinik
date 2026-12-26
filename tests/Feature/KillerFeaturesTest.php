<?php

use App\Domain\Clinical\Models\DigitalConsent;
use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Models\TreatmentPlan;
use App\Domain\Growth\Models\ImportBatch;
use App\Domain\Growth\Models\InstallmentPlan;
use App\Domain\Growth\Models\MultiOptionQuote;
use App\Domain\Lab\Models\LabOrder;
use App\Domain\Messaging\Models\SecureMessage;
use App\Domain\Scheduling\Models\Chair;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Http\UploadedFile;

it('supports Multi-Option Chairside Quotes with tablet acceptance, Legacy CSV Importer with deduplication, GDPR Encrypted Studio-Lab-Patient Chat, and AI Management Copilot', function (): void {
    $org = Organization::query()->create([
        'name' => 'Gruppo Killer Test',
        'slug' => 'gruppo-killer-'.uniqid(),
        'plan_tier' => 'pro',
    ]);

    $studio = Clinic::query()->create([
        'organization_id' => $org->id,
        'name' => 'Studio Killer Milano',
        'slug' => 'studio-killer-'.uniqid(),
        'facility_type' => 'dental_clinic',
        'city' => 'Milano',
        'is_active' => true,
    ]);

    $lab = Clinic::query()->create([
        'organization_id' => $org->id,
        'name' => 'Lab Killer CAD/CAM',
        'slug' => 'lab-killer-'.uniqid(),
        'facility_type' => 'dental_lab',
        'city' => 'Milano',
        'is_active' => true,
    ]);

    $owner = User::factory()->create(['default_clinic_id' => $studio->id]);
    $owner->attachToClinic($studio, ClinicRole::Owner);

    Chair::query()->create(['clinic_id' => $studio->id, 'name' => 'Poltrona 1', 'is_active' => true]);
    Service::query()->create(['clinic_id' => $studio->id, 'name' => 'Impianto', 'duration_minutes' => 60, 'default_price_cents' => 110000, 'is_active' => true]);

    $patient = Patient::query()->create([
        'clinic_id' => $studio->id,
        'first_name' => 'Luca',
        'last_name' => 'Verdi',
        'fiscal_code' => 'VRDLCU82A01F205X',
        'phone' => '+393401112233',
    ]);

    // 1. Preventivatore Multi-Opzione + Accettazione Tablet (genera Piano + Consenso + Rate)
    $this->actingAs($owner)
        ->post('/quotes', [
            'patient_id' => $patient->id,
            'title' => 'Impianto Dente 14',
            'teeth_fdi' => '14',
            'base_name' => 'Ponte',
            'base_eur' => 1000,
            'base_desc' => 'Base',
            'rec_name' => 'Impianto Zirconia',
            'rec_eur' => 1800,
            'rec_desc' => 'Consigliato',
            'prem_name' => 'Impianto SLActive',
            'prem_eur' => 2400,
            'prem_desc' => 'Premium',
        ])
        ->assertRedirect();

    $quote = MultiOptionQuote::query()->withoutGlobalScope('clinic')->firstOrFail();

    $this->actingAs($owner)
        ->post("/quotes/{$quote->id}/accept", [
            'tier' => 'recommended',
            'installments_count' => 6,
            'signer_name' => 'Luca Verdi',
            'signature_data' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
        ])
        ->assertRedirect();

    expect($quote->fresh()?->status)->toBe('accepted')
        ->and(TreatmentPlan::query()->withoutGlobalScope('clinic')->count())->toBe(1)
        ->and(DigitalConsent::query()->withoutGlobalScope('clinic')->where('status', 'signed')->count())->toBe(1)
        ->and(InstallmentPlan::query()->withoutGlobalScope('clinic')->count())->toBe(1);

    // 2. Importatore CSV da vecchi gestionali (con blocco duplicati su CF)
    $csvContent = "nome;cognome;codice_fiscale;telefono;email\n"
        ."Luca;Verdi;VRDLCU82A01F205X;+393401112233;luca@test.it\n"
        ."Sara;Neri;NRESRA90B42F205Y;+393409998877;sara.neri@test.it\n";

    $file = UploadedFile::fake()->createWithContent('orisdent_export.csv', $csvContent);

    $this->actingAs($owner)
        ->post('/importer/run', [
            'source_system' => 'orisdent',
            'entity_type' => 'patients',
            'csv_file' => $file,
        ])
        ->assertRedirect();

    $batch = ImportBatch::query()->withoutGlobalScope('clinic')->firstOrFail();
    expect($batch->rows_total)->toBe(2)
        ->and($batch->rows_imported)->toBe(1)
        ->and($batch->rows_skipped)->toBe(1);

    // 3. Chat Interna GDPR Cifrata Studio <-> Lab & Studio <-> Paziente
    $labOrder = LabOrder::query()->create([
        'clinic_id' => $studio->id,
        'lab_clinic_id' => $lab->id,
        'lab_name' => $lab->name,
        'patient_id' => $patient->id,
        'doctor_id' => $owner->id,
        'order_code' => 'LAB-CHAT-01',
        'work_type' => 'Corona',
        'price_cents' => 30000,
    ]);

    $this->actingAs($owner)
        ->post('/messages', [
            'thread_type' => 'lab_order',
            'lab_order_id' => $labOrder->id,
            'body' => 'Conferma colore A2 per corona dente 14',
        ])
        ->assertRedirect();

    $storedMsg = SecureMessage::query()->firstOrFail();
    expect($storedMsg->body)->toBe('Conferma colore A2 per corona dente 14');

    // 4. Copilota AI Controllo di Gestione & Landing Pubblica ROI
    $this->actingAs($owner)
        ->get('/copilot')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('reception/copilot')
            ->where('report.headline.quote_acceptance_rate', 100)
        );

    $this->get('/')->assertOk();
});
