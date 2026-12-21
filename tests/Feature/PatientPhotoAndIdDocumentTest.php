<?php

use App\Domain\Clinical\Models\Patient;
use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\AuditLog;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('uploads, serves with GDPR audit, updates, and isolates patient photo and ID document across clinics', function (): void {
    Storage::fake('local');

    $org = Organization::query()->create([
        'name' => 'Gruppo Media Pazienti',
        'slug' => 'media-pazienti-'.uniqid(),
        'plan_tier' => 'pro',
    ]);

    $clinicA = Clinic::query()->create([
        'organization_id' => $org->id,
        'name' => 'Clinica A',
        'slug' => 'clinica-a-'.uniqid(),
    ]);

    $clinicB = Clinic::query()->create([
        'organization_id' => $org->id,
        'name' => 'Clinica B',
        'slug' => 'clinica-b-'.uniqid(),
    ]);

    $doctorA = User::factory()->create(['default_clinic_id' => $clinicA->id]);
    $doctorA->attachToClinic($clinicA, ClinicRole::Doctor);

    $doctorB = User::factory()->create(['default_clinic_id' => $clinicB->id]);
    $doctorB->attachToClinic($clinicB, ClinicRole::Doctor);

    // Create patient with both face photo and ID document
    $this->actingAs($doctorA)
        ->post('/patients', [
            'first_name' => 'Sofia',
            'last_name' => 'Marchetti',
            'phone' => '+393401112233',
            'photo' => UploadedFile::fake()->image('sofia-face.jpg', 400, 400),
            'id_document' => UploadedFile::fake()->image('sofia-ci.png', 800, 500),
        ])
        ->assertRedirect();

    $patient = Patient::query()->withoutGlobalScope('clinic')->where('last_name', 'Marchetti')->firstOrFail();
    expect($patient->photo_path)->not->toBeNull();
    expect($patient->id_document_path)->not->toBeNull();
    Storage::disk('local')->assertExists((string) $patient->photo_path);
    Storage::disk('local')->assertExists((string) $patient->id_document_path);

    // Doctor in Clinic A can view both photo and ID document (ID document logs GDPR audit)
    $this->actingAs($doctorA)->get("/patients/{$patient->id}/media/photo")->assertOk();
    $this->actingAs($doctorA)->get("/patients/{$patient->id}/media/id_document")->assertOk();

    expect(
        AuditLog::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinicA->id)
            ->where('action', 'viewed_patient_id_document')
            ->exists()
    )->toBeTrue();

    // Doctor in Clinic B CANNOT access Clinic A's patient photo or ID document
    $this->flushSession();
    $this->actingAs($doctorB)->get("/patients/{$patient->id}/media/photo")->assertNotFound();
    $this->actingAs($doctorB)->get("/patients/{$patient->id}/media/id_document")->assertNotFound();

    // Doctor in Clinic A replaces photo -> old file removed from private storage
    $this->flushSession();
    $oldPhotoPath = (string) $patient->photo_path;
    $this->actingAs($doctorA)
        ->post("/patients/{$patient->id}/media", [
            'photo' => UploadedFile::fake()->image('sofia-new.png', 300, 300),
        ])
        ->assertRedirect();

    $patient->refresh();
    expect($patient->photo_path)->not->toBe($oldPhotoPath);
    Storage::disk('local')->assertMissing($oldPhotoPath);
    Storage::disk('local')->assertExists((string) $patient->photo_path);

    // Doctor in Clinic A deletes ID document -> file removed and column cleared
    $docPath = (string) $patient->id_document_path;
    $this->actingAs($doctorA)
        ->delete("/patients/{$patient->id}/media/id_document")
        ->assertRedirect();

    expect($patient->fresh()->id_document_path)->toBeNull();
    Storage::disk('local')->assertMissing($docPath);
});
