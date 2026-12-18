<?php

use App\Domain\Clinical\Models\ClinicalNote;
use App\Domain\Clinical\Models\OdontogramEntry;
use App\Domain\Clinical\Models\Patient;
use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\AuditLog;
use App\Domain\Tenancy\Models\Clinic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('clinic owner can upload, view, and remove custom clinic logo while doctor cannot', function (): void {
    Storage::fake('local');

    $clinic = Clinic::factory()->create();
    $owner = User::factory()->create();
    $owner->attachToClinic($clinic, ClinicRole::Owner);

    $doctor = User::factory()->create();
    $doctor->attachToClinic($clinic, ClinicRole::Doctor);

    // Doctor lacks manage_settings -> 403
    $this->actingAs($doctor)
        ->post(route('reception.resources.logo.store'), [
            'logo' => UploadedFile::fake()->image('clinic-logo.png', 200, 200),
        ])
        ->assertForbidden();

    // Owner uploads logo
    $this->actingAs($owner)
        ->post(route('reception.resources.logo.store'), [
            'logo' => UploadedFile::fake()->image('clinic-logo.png', 200, 200),
        ])
        ->assertRedirect();

    $clinic->refresh();
    expect($clinic->logo_path)->not->toBeNull();
    Storage::disk('local')->assertExists((string) $clinic->logo_path);

    // Logo endpoint serves the image cleanly
    $this->get(route('clinics.logo', $clinic))->assertOk();

    // Owner removes logo
    $this->actingAs($owner)
        ->delete(route('reception.resources.logo.destroy'))
        ->assertRedirect();

    expect($clinic->fresh()->logo_path)->toBeNull();
    $this->get(route('clinics.logo', $clinic))->assertNotFound();
});

test('doctor wake-word command records filling on tooth 43 in Nicola chart and updates odontogram + encrypted diary', function (): void {
    $clinic = Clinic::factory()->create(['name' => 'Studio Milano Duomo']);
    $doctor = User::factory()->create(['name' => 'Dr.ssa Elena Rossi']);
    $doctor->attachToClinic($clinic, ClinicRole::Doctor);

    $nicola = Patient::factory()->create([
        'clinic_id' => $clinic->id,
        'first_name' => 'Nicola',
        'last_name' => 'Ferretti',
    ]);

    $response = $this->actingAs($doctor)
        ->postJson(route('doctor.voice-command'), [
            'command' => 'Ehi QuantumClinik, segnami oggi otturazione sulla cartella clinica di Nicola, dente 43',
            'device' => 'pwa',
        ])
        ->assertOk()
        ->assertJsonPath('status', 'executed')
        ->assertJsonPath('patient.id', $nicola->id)
        ->assertJsonPath('parsed.condition', 'filling')
        ->assertJsonPath('parsed.tooth_fdi', '43');

    expect($response->json('spoken_response'))->toContain('Otturazione')->toContain('43')->toContain('Nicola Ferretti');

    $entry = OdontogramEntry::query()
        ->withoutGlobalScope('clinic')
        ->where('patient_id', $nicola->id)
        ->where('tooth_fdi', '43')
        ->first();

    expect($entry)->not->toBeNull();
    expect($entry?->condition)->toBe('filling');

    $note = ClinicalNote::query()
        ->withoutGlobalScope('clinic')
        ->where('patient_id', $nicola->id)
        ->first();

    expect($note)->not->toBeNull();
    expect($note?->body)->toContain('FDI #43');

    expect(AuditLog::query()
        ->withoutGlobalScope('clinic')
        ->where('action', 'doctor_voice_command_executed')
        ->where('user_id', $doctor->id)
        ->exists())->toBeTrue();
});

test('voice command prevents accidental writes on homonyms and works from smartwatch API token with strict tenant isolation', function (): void {
    $clinicA = Clinic::factory()->create();
    $clinicB = Clinic::factory()->create();

    $doctor = User::factory()->create();
    $doctor->attachToClinic($clinicA, ClinicRole::Doctor);

    $nicola1 = Patient::factory()->create(['clinic_id' => $clinicA->id, 'first_name' => 'Nicola', 'last_name' => 'Ferretti']);
    $nicola2 = Patient::factory()->create(['clinic_id' => $clinicA->id, 'first_name' => 'Nicola', 'last_name' => 'Russo']);
    Patient::factory()->create(['clinic_id' => $clinicB->id, 'first_name' => 'Esterno', 'last_name' => 'Privato']);

    // Ambiguous when two Nicolas exist in clinicA
    $this->actingAs($doctor)
        ->postJson(route('doctor.voice-command'), [
            'command' => 'Ehi QuantumClinik, segnami carie occlusale sulla cartella clinica di Nicola, dente 16',
        ])
        ->assertOk()
        ->assertJsonPath('status', 'ambiguous')
        ->assertJsonCount(2, 'candidates');

    expect(OdontogramEntry::query()->withoutGlobalScope('clinic')->count())->toBe(0);

    // Generate personal Smartwatch Sanctum token and call /api/v1/doctor/voice-command
    $tokenResp = $this->actingAs($doctor)
        ->postJson(route('doctor.watch-token'), ['device_name' => 'Apple Watch Ultra'])
        ->assertOk();

    $plainToken = (string) $tokenResp->json('token');
    expect($plainToken)->not->toBeEmpty();

    // Disambiguate with patient_id via Smartwatch API
    $this->withHeaders([
        'Authorization' => 'Bearer '.$plainToken,
        'X-Clinic-Id' => (string) $clinicA->id,
    ])
        ->postJson(route('api.v1.doctor.voice-command'), [
            'command' => 'Ehi QuantumClinik, segnami carie occlusale sulla cartella clinica di Nicola, dente 16',
            'patient_id' => $nicola2->id,
            'device' => 'apple_watch',
        ])
        ->assertOk()
        ->assertJsonPath('status', 'executed')
        ->assertJsonPath('patient.id', $nicola2->id)
        ->assertJsonPath('parsed.surface', 'O');

    // Cross-clinic isolation: patient in clinicB is invisible
    $this->withHeaders([
        'Authorization' => 'Bearer '.$plainToken,
        'X-Clinic-Id' => (string) $clinicA->id,
    ])
        ->postJson(route('api.v1.doctor.voice-command'), [
            'command' => 'Ehi QuantumClinik, otturazione su cartella di Esterno, dente 21',
            'device' => 'apple_watch',
        ])
        ->assertOk()
        ->assertJsonPath('status', 'patient_not_found');

    expect($nicola1->odontogramEntries()->withoutGlobalScope('clinic')->count())->toBe(0);
    expect($nicola2->odontogramEntries()->withoutGlobalScope('clinic')->count())->toBe(1);
});
