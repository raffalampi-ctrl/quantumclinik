<?php

use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Enums\ClinicPermission;
use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\AuditLog;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\Organization;
use App\Domain\Tenancy\Services\AuditLogger;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('new user can onboard an organization and first clinic', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('onboarding.clinic.store'), [
            'organization_name' => 'Gruppo Dentale Test',
            'clinic_name' => 'Studio Roma Prati',
            'city' => 'Roma',
            'phone_landline' => '+39061234567',
        ])
        ->assertRedirect(route('dashboard'));

    expect(Organization::query()->where('name', 'Gruppo Dentale Test')->exists())->toBeTrue();
    expect(Clinic::query()->where('name', 'Studio Roma Prati')->exists())->toBeTrue();
    expect($user->fresh()->clinics()->count())->toBe(1);
    expect(AuditLog::query()->where('action', 'created')->where('user_id', $user->id)->exists())->toBeTrue();
});

test('collaborator doctor can switch between authorized clinics and cannot switch to unauthorized clinic', function (): void {
    $clinicA = Clinic::factory()->create(['name' => 'Studio A']);
    $clinicB = Clinic::factory()->create(['name' => 'Studio B']);
    $clinicForeign = Clinic::factory()->create(['name' => 'Studio Esterno']);

    $doctor = User::factory()->create();
    $doctor->attachToClinic($clinicA, ClinicRole::Doctor, commissionRate: 40.0);
    $doctor->attachToClinic($clinicB, ClinicRole::Doctor, commissionRate: 45.0);

    $this->actingAs($doctor)
        ->get(route('doctor.today'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('doctor/today')
            ->where('activeClinic.id', $clinicA->id)
            ->where('doctorProfile.can_view_all_schedules', false)
            ->where('doctorProfile.can_view_all_patients', true));

    $this->actingAs($doctor)
        ->post(route('clinics.switch'), ['clinic_id' => $clinicB->id])
        ->assertRedirect();

    $this->actingAs($doctor)
        ->get(route('doctor.today'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('activeClinic.id', $clinicB->id));

    expect(AuditLog::query()
        ->where('clinic_id', $clinicB->id)
        ->where('user_id', $doctor->id)
        ->where('action', 'switched_clinic')
        ->exists())->toBeTrue();

    $this->actingAs($doctor)
        ->post(route('clinics.switch'), ['clinic_id' => $clinicForeign->id])
        ->assertForbidden();
});

test('api rejects unauthorized X-Clinic-Id header and resolves authorized clinic', function (): void {
    $clinicA = Clinic::factory()->create(['name' => 'Sede API A']);
    $clinicForeign = Clinic::factory()->create(['name' => 'Sede API Esterna']);

    $user = User::factory()->create();
    $user->attachToClinic($clinicA, ClinicRole::Reception);

    Sanctum::actingAs($user);

    $this->withHeader('X-Clinic-Id', (string) $clinicA->id)
        ->getJson(route('api.v1.clinic'))
        ->assertOk()
        ->assertJsonPath('clinic.id', $clinicA->id)
        ->assertJsonPath('role', 'reception');

    $this->withHeader('X-Clinic-Id', (string) $clinicForeign->id)
        ->getJson(route('api.v1.clinic'))
        ->assertForbidden();
});

test('audit logs enforce role permissions, clinic isolation, and immutability', function (): void {
    $clinicA = Clinic::factory()->create();
    $clinicB = Clinic::factory()->create();

    $owner = User::factory()->create();
    $owner->attachToClinic($clinicA, ClinicRole::Owner);

    $doctor = User::factory()->create();
    $doctor->attachToClinic($clinicA, ClinicRole::Doctor);

    $auditLogger = app(AuditLogger::class);
    $logA = $auditLogger->record('viewed', $clinicA, ['note' => 'clinic-a-event'], $owner, $clinicA->id);
    $auditLogger->record('viewed', $clinicB, ['note' => 'clinic-b-secret'], null, $clinicB->id);

    // Doctor lacks view_audit_logs permission by default
    expect($doctor->membershipFor($clinicA)?->hasPermission(ClinicPermission::ViewAuditLogs))->toBeFalse();

    $this->actingAs($doctor)
        ->get(route('reception.audit-logs'))
        ->assertForbidden();

    // Owner sees only Clinic A audit logs, zero leakage from Clinic B
    $this->actingAs($owner)
        ->get(route('reception.audit-logs'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('reception/audit-logs')
            ->has('logs', 1)
            ->where('logs.0.id', $logA->id));

    // Immutability check (GDPR Art. 9)
    expect(fn () => $logA->update(['action' => 'tampered']))->toThrow(LogicException::class);
    expect(fn () => $logA->delete())->toThrow(LogicException::class);
});

test('clinic context properly sets, requires, and clears active tenant', function (): void {
    $context = app(ClinicContext::class);
    $context->clear();

    expect($context->hasClinic())->toBeFalse();
    expect(fn () => $context->require())->toThrow(RuntimeException::class);

    $clinic = Clinic::factory()->create();
    $context->set($clinic);

    expect($context->hasClinic())->toBeTrue();
    expect($context->id())->toBe($clinic->id);
    expect($context->require()->id)->toBe($clinic->id);
});

test('belongs to clinic global scope isolates audit log queries automatically', function (): void {
    $clinicA = Clinic::factory()->create();
    $clinicB = Clinic::factory()->create();

    $auditLogger = app(AuditLogger::class);
    $auditLogger->record('viewed', $clinicA, [], null, $clinicA->id);
    $auditLogger->record('viewed', $clinicB, [], null, $clinicB->id);

    $context = app(ClinicContext::class);
    $context->set($clinicA);

    expect(AuditLog::query()->count())->toBe(1);
    expect(AuditLog::query()->first()?->clinic_id)->toBe($clinicA->id);

    $context->set($clinicB);

    expect(AuditLog::query()->count())->toBe(1);
    expect(AuditLog::query()->first()?->clinic_id)->toBe($clinicB->id);
});
