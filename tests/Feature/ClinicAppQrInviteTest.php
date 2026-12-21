<?php

use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\AuditLog;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Controllers\Tenancy\ClinicAppQrController;
use App\Models\User;
use Illuminate\Support\Facades\URL;

it('generates local SVG QR codes and allows doctors and chairside assistants to self-register via signed QR invite', function (): void {
    $org = Organization::query()->create([
        'name' => 'Gruppo QR Test',
        'slug' => 'gruppo-qr-test-'.uniqid(),
        'plan_tier' => 'pro',
    ]);

    $clinic = Clinic::query()->create([
        'organization_id' => $org->id,
        'name' => 'Studio QR Milano',
        'slug' => 'studio-qr-milano-'.uniqid(),
        'city' => 'Milano',
        'is_active' => true,
    ]);

    $owner = User::factory()->create(['default_clinic_id' => $clinic->id]);
    $owner->attachToClinic($clinic, ClinicRole::Owner);

    // Owner generates both vector SVG QR codes locally
    $this->actingAs($owner)
        ->get('/clinics/app-qr/install')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml; charset=utf-8')
        ->assertSee('<svg', false);

    $this->actingAs($owner)
        ->get('/clinics/app-qr/invite')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml; charset=utf-8')
        ->assertSee('<svg', false);

    // Public install page works without login
    $this->post('/logout');
    $this->get("/installa-app/{$clinic->slug}")
        ->assertOk()
        ->assertSee('Studio QR Milano');

    // Unsigned registration attempt is blocked by signed middleware
    $this->post("/installa-app/{$clinic->slug}/register", [
        'name' => 'Unauthorized',
        'email' => 'unauth-qr@test.it',
        'role' => ClinicRole::Assistant->value,
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertForbidden();

    // Signed invite URL renders cleanly and allows ASO registration
    $inviteUrl = ClinicAppQrController::inviteUrlFor($clinic);
    $this->get($inviteUrl)->assertOk();

    $registerUrl = URL::temporarySignedRoute(
        'clinic.app-install.register',
        now()->addHour(),
        ['clinic' => $clinic->slug],
    );

    $this->post($registerUrl, [
        'name' => 'Martina Galli',
        'email' => 'martina.aso@test.it',
        'phone' => '+393401112233',
        'role' => ClinicRole::Assistant->value,
        'password' => 'Sicura2026!',
        'password_confirmation' => 'Sicura2026!',
    ])->assertRedirect(route('reception.agenda'));

    $assistant = User::query()->where('email', 'martina.aso@test.it')->firstOrFail();
    expect($assistant->belongsToClinic($clinic))->toBeTrue();
    expect($assistant->membershipFor($clinic)?->role)->toBe(ClinicRole::Assistant);
    expect(
        AuditLog::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('action', 'staff_registered_via_qr_invite')
            ->exists()
    )->toBeTrue();

    // Doctor registering via signed QR invite lands directly on /doctor
    $this->post('/logout');

    $this->post($registerUrl, [
        'name' => 'Dr. Matteo Serra',
        'email' => 'matteo.serra@test.it',
        'role' => ClinicRole::Doctor->value,
        'password' => 'Sicura2026!',
        'password_confirmation' => 'Sicura2026!',
    ])->assertRedirect(route('doctor.today'));
});
