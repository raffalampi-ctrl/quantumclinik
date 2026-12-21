<?php

use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\ClinicMembership;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;

it('creates multi-clinic doctor credentials and redirects doctors directly to /doctor upon login', function (): void {
    $org = Organization::query()->create([
        'name' => 'Gruppo Staff Test',
        'slug' => 'gruppo-staff-test-'.uniqid(),
        'plan_tier' => 'pro',
    ]);

    $clinicA = Clinic::query()->create([
        'organization_id' => $org->id,
        'name' => 'Studio Alfa',
        'slug' => 'studio-alfa-'.uniqid(),
        'timezone' => 'Europe/Rome',
    ]);

    $clinicB = Clinic::query()->create([
        'organization_id' => $org->id,
        'name' => 'Studio Beta',
        'slug' => 'studio-beta-'.uniqid(),
        'timezone' => 'Europe/Rome',
    ]);

    $owner = User::factory()->create([
        'default_clinic_id' => $clinicA->id,
    ]);
    $owner->attachToClinic($clinicA, ClinicRole::Owner);
    $owner->attachToClinic($clinicB, ClinicRole::Owner);

    // Owner creates a new collaborator doctor enabled on BOTH clinics
    $this->actingAs($owner)
        ->post('/team-members', [
            'name' => 'Dr. Andrea Ferretti',
            'email' => 'andrea.ferretti@test.it',
            'phone' => '+393409998877',
            'password' => 'Sicura2026!',
            'role' => ClinicRole::Doctor->value,
            'commission_rate' => 42.5,
            'color_hex' => '#0284c7',
            'clinic_ids' => [$clinicA->id, $clinicB->id],
        ])
        ->assertRedirect()
        ->assertSessionHas('created_member');

    $newDoctor = User::query()->where('email', 'andrea.ferretti@test.it')->firstOrFail();
    expect($newDoctor->belongsToClinic($clinicA))->toBeTrue();
    expect($newDoctor->belongsToClinic($clinicB))->toBeTrue();
    expect($newDoctor->membershipFor($clinicA)?->default_workspace)->toBe('doctor');

    // Doctor cannot create other staff members (no manage_settings)
    $this->actingAs($newDoctor)
        ->post('/team-members', [
            'name' => 'Unauthorized',
            'email' => 'unauth@test.it',
            'password' => 'Password123!',
            'role' => ClinicRole::Doctor->value,
            'color_hex' => '#0d9488',
            'clinic_ids' => [$clinicA->id],
        ])
        ->assertForbidden();

    // Logout owner/doctor and login with the new doctor's own credentials -> auto-redirects to /doctor
    $this->post('/logout');

    $this->post('/login', [
        'email' => 'andrea.ferretti@test.it',
        'password' => 'Sicura2026!',
    ])->assertRedirect(route('doctor.today'));

    // Logout and login as owner -> redirects to /dashboard
    $this->post('/logout');

    $this->post('/login', [
        'email' => $owner->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    // Owner can deactivate a member from the active clinic
    $membership = ClinicMembership::query()
        ->where('clinic_id', $clinicA->id)
        ->where('user_id', $newDoctor->id)
        ->firstOrFail();

    $this->actingAs($owner)
        ->delete("/team-members/{$membership->id}")
        ->assertRedirect();

    expect($newDoctor->belongsToClinic($clinicA))->toBeFalse();
    expect($newDoctor->belongsToClinic($clinicB))->toBeTrue();
});

it('prevents cross-organization user hijacking when adding team members', function (): void {
    $orgA = Organization::query()->create(['name' => 'Org A', 'slug' => 'org-a-'.uniqid(), 'plan_tier' => 'pro']);
    $orgB = Organization::query()->create(['name' => 'Org B', 'slug' => 'org-b-'.uniqid(), 'plan_tier' => 'pro']);

    $clinicA = Clinic::query()->create(['organization_id' => $orgA->id, 'name' => 'Clinica A', 'slug' => 'cl-a-'.uniqid()]);
    $clinicB = Clinic::query()->create(['organization_id' => $orgB->id, 'name' => 'Clinica B', 'slug' => 'cl-b-'.uniqid()]);

    $ownerA = User::factory()->create(['default_clinic_id' => $clinicA->id]);
    $ownerA->attachToClinic($clinicA, ClinicRole::Owner);

    $doctorB = User::factory()->create(['email' => 'dottore.orgb@test.it', 'default_clinic_id' => $clinicB->id]);
    $doctorB->attachToClinic($clinicB, ClinicRole::Doctor);

    $this->actingAs($ownerA)
        ->post('/team-members', [
            'name' => 'Hijack Attempt',
            'email' => 'dottore.orgb@test.it',
            'password' => 'Password123!',
            'role' => ClinicRole::Doctor->value,
            'color_hex' => '#0d9488',
            'clinic_ids' => [$clinicA->id],
        ])
        ->assertSessionHasErrors('email');
});
