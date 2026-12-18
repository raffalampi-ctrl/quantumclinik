<?php

use App\Domain\Clinical\Models\AnamnesisSubmission;
use App\Domain\Clinical\Models\ClinicalNote;
use App\Domain\Clinical\Models\OdontogramEntry;
use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Models\PatientAttachment;
use App\Domain\Clinical\Models\PatientMedicalAlert;
use App\Domain\Clinical\Models\TreatmentPlan;
use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\AuditLog;
use App\Domain\Tenancy\Models\Clinic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

test('clinical chart enforces permissions, clinic isolation, and GDPR audit logging', function (): void {
    $clinicA = Clinic::factory()->create();
    $clinicB = Clinic::factory()->create();

    $doctor = User::factory()->create();
    $doctor->attachToClinic($clinicA, ClinicRole::Doctor);

    $reception = User::factory()->create();
    $reception->attachToClinic($clinicA, ClinicRole::Reception);

    $patientA = Patient::factory()->create(['clinic_id' => $clinicA->id]);
    $patientB = Patient::factory()->create(['clinic_id' => $clinicB->id]);

    // Reception cannot open clinical chart by default (view_all_patients = false)
    $this->actingAs($reception)
        ->get(route('clinical.patients.show', $patientA))
        ->assertForbidden();

    // Doctor can open shared clinic chart and audit log is recorded
    $this->actingAs($doctor)
        ->get(route('clinical.patients.show', $patientA))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('clinical/patient-chart')
            ->where('patient.id', $patientA->id));

    expect(AuditLog::query()
        ->withoutGlobalScope('clinic')
        ->where('clinic_id', $clinicA->id)
        ->where('user_id', $doctor->id)
        ->where('action', 'viewed_patient_chart')
        ->exists())->toBeTrue();

    // Doctor cannot access patient belonging to another clinic
    $this->actingAs($doctor)
        ->get(route('clinical.patients.show', $patientB))
        ->assertNotFound();
});

test('clinical notes and anamnesis are encrypted at rest in the database', function (): void {
    $clinic = Clinic::factory()->create();
    $doctor = User::factory()->create();
    $doctor->attachToClinic($clinic, ClinicRole::Doctor);
    $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);

    $secretNote = 'Paziente positivo a sensibilità dentinale severa su elemento 36';

    $this->actingAs($doctor)
        ->post(route('clinical.notes.store', $patient), [
            'body' => $secretNote,
            'handover_task_text' => 'Fissare controllo tra 14 giorni',
        ])
        ->assertRedirect();

    $rawRow = DB::table('clinical_notes')->where('patient_id', $patient->id)->first();
    expect($rawRow)->not->toBeNull();
    expect((string) $rawRow->body)->not->toContain('sensibilità dentinale severa');

    $decrypted = ClinicalNote::query()->withoutGlobalScope('clinic')->where('patient_id', $patient->id)->first();
    expect($decrypted?->body)->toBe($secretNote);
});

test('pre-visit signed check-in portal works without login and auto-creates critical medical alerts', function (): void {
    $clinic = Clinic::factory()->create();
    $patient = Patient::factory()->create([
        'clinic_id' => $clinic->id,
        'privacy_accepted_at' => null,
    ]);

    // Unsigned URL must be rejected
    $this->get("/check-in/{$patient->id}")->assertForbidden();

    $signedShowUrl = URL::temporarySignedRoute('patient.checkin.show', now()->addHour(), ['patient' => $patient->id]);
    $this->get($signedShowUrl)
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('patient/check-in'));

    $signedPostUrl = URL::temporarySignedRoute('patient.checkin.store', now()->addHour(), ['patient' => $patient->id]);
    $this->post($signedPostUrl, [
        'allergies' => 'Penicillina e Lattice',
        'medications' => 'Eliquis 5mg',
        'anticoagulants' => true,
        'bisphosphonates' => false,
        'diabetes' => false,
        'hypertension' => true,
        'pregnancy' => false,
        'smoker' => false,
        'notes' => 'Dolore lieve a destra',
        'signature_name' => $patient->full_name,
        'privacy_accepted' => true,
    ])->assertRedirect();

    expect($patient->fresh()->privacy_accepted_at)->not->toBeNull();

    // Verify encrypted at rest
    $rawSubmission = DB::table('anamnesis_submissions')->where('patient_id', $patient->id)->first();
    expect((string) $rawSubmission->answers)->not->toContain('Penicillina');

    $submission = AnamnesisSubmission::query()->withoutGlobalScope('clinic')->where('patient_id', $patient->id)->first();
    expect($submission?->answers['allergies'])->toBe('Penicillina e Lattice');

    // Verify auto-generated critical medical alerts
    $alerts = PatientMedicalAlert::query()->withoutGlobalScope('clinic')->where('patient_id', $patient->id)->get();
    expect($alerts->count())->toBe(2);
    expect($alerts->pluck('severity')->unique()->all())->toBe(['critical']);
});

test('odontogram, treatment plans, commissions, and signed attachments work end-to-end', function (): void {
    Storage::fake('local');

    $clinic = Clinic::factory()->create();
    $doctor = User::factory()->create();
    $doctor->attachToClinic($clinic, ClinicRole::Doctor, commissionRate: 40.0);
    $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);

    // Odontogram update
    $this->actingAs($doctor)
        ->post(route('clinical.odontogram.store', $patient), [
            'tooth_fdi' => '26',
            'surface' => 'O',
            'condition' => 'caries',
            'notes' => 'Carie occlusale',
        ])
        ->assertRedirect();

    expect(OdontogramEntry::query()->withoutGlobalScope('clinic')->where('tooth_fdi', '26')->exists())->toBeTrue();

    // Treatment plan + item + completion -> appears in Doctor Commissions
    $this->actingAs($doctor)
        ->post(route('clinical.plans.store', $patient), [
            'title' => 'Piano Conservativa',
            'status' => 'accepted',
        ])
        ->assertRedirect();

    $plan = TreatmentPlan::query()->withoutGlobalScope('clinic')->where('patient_id', $patient->id)->firstOrFail();

    $this->actingAs($doctor)
        ->post(route('clinical.plans.items.store', $plan), [
            'tooth_fdi' => '26',
            'title' => 'Otturazione composita',
            'price_eur' => 150,
        ])
        ->assertRedirect();

    $item = $plan->items()->withoutGlobalScope('clinic')->firstOrFail();

    $this->actingAs($doctor)
        ->patch(route('clinical.plans.items.status', $item), ['status' => 'completed'])
        ->assertRedirect();

    $this->actingAs($doctor)
        ->get(route('doctor.commissions'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('doctor/commissions')
            ->where('totalRevenueCents', 15000)
            ->where('totalCommissionCents', 6000));

    // Attachment upload + signed download + audit trail
    $this->actingAs($doctor)
        ->post(route('clinical.attachments.store', $patient), [
            'category' => 'intraoral_photo',
            'title' => 'Foto elemento 26',
            'file' => UploadedFile::fake()->image('tooth26.jpg'),
        ])
        ->assertRedirect();

    $attachment = PatientAttachment::query()->withoutGlobalScope('clinic')->where('patient_id', $patient->id)->firstOrFail();

    // Unsigned download rejected
    $this->actingAs($doctor)
        ->get("/attachments/{$attachment->id}/download")
        ->assertForbidden();

    // Signed download succeeds and logs audit
    $signedDownloadUrl = URL::temporarySignedRoute('clinical.attachments.download', now()->addMinutes(10), ['attachment' => $attachment->id]);
    $this->actingAs($doctor)
        ->get($signedDownloadUrl)
        ->assertOk();

    expect(AuditLog::query()
        ->withoutGlobalScope('clinic')
        ->where('action', 'attachment_downloaded')
        ->where('auditable_id', $attachment->id)
        ->exists())->toBeTrue();
});
