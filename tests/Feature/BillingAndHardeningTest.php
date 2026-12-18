<?php

use App\Domain\Billing\Services\PlanQuotaService;
use App\Domain\Clinical\Models\Patient;
use App\Domain\Messaging\Models\PatientMessage;
use App\Domain\Scheduling\Enums\AppointmentStatus;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Scheduling\Models\Chair;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\AuditLog;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\Organization;
use App\Domain\VoiceAI\Models\VoiceCall;
use App\Domain\VoiceAI\Models\VoiceUsageRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('billing quotas enforce chair limits on starter plan and unlock after upgrading to pro', function (): void {
    $org = Organization::factory()->create(['plan_tier' => 'starter']);
    $clinic = Clinic::factory()->create(['organization_id' => $org->id]);

    $owner = User::factory()->create();
    $owner->attachToClinic($clinic, ClinicRole::Owner);

    $doctor = User::factory()->create();
    $doctor->attachToClinic($clinic, ClinicRole::Doctor);

    // Doctor cannot access billing
    $this->actingAs($doctor)->get(route('reception.billing'))->assertForbidden();

    // Owner sees billing page
    $this->actingAs($owner)
        ->get(route('reception.billing'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('reception/billing'));

    // Create 2 chairs (Starter limit = 2)
    Chair::factory()->count(2)->create(['clinic_id' => $clinic->id]);

    // 3rd chair must be rejected with quota validation error
    $this->actingAs($owner)
        ->post(route('reception.resources.chairs.store'), [
            'name' => 'Poltrona 3',
            'category' => 'standard',
            'color_hex' => '#0d9488',
        ])
        ->assertSessionHasErrors('name');

    // Upgrade to Pro (limit = 5 chairs)
    $this->actingAs($owner)
        ->post(route('reception.billing.plan'), ['plan_tier' => 'pro'])
        ->assertRedirect();

    expect($org->fresh()->plan_tier)->toBe('pro');
    expect(AuditLog::query()->withoutGlobalScope('clinic')->where('action', 'organization_plan_changed')->exists())->toBeTrue();

    // Now adding 3rd chair succeeds
    $this->actingAs($owner)
        ->post(route('reception.resources.chairs.store'), [
            'name' => 'Poltrona 3',
            'category' => 'standard',
            'color_hex' => '#0d9488',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(Chair::query()->withoutGlobalScope('clinic')->where('clinic_id', $clinic->id)->count())->toBe(3);
});

test('plan quota service detects 80% warning and 100% overage thresholds accurately', function (): void {
    $org = Organization::factory()->create(['plan_tier' => 'starter']); // 300 min included, €0.25/min extra
    $clinic = Clinic::factory()->create(['organization_id' => $org->id]);
    $period = now($clinic->timezone)->format('Y-m');
    $quota = app(PlanQuotaService::class);

    // 250 minutes used -> 83% -> warning_80
    VoiceUsageRecord::query()->create([
        'organization_id' => $org->id,
        'clinic_id' => $clinic->id,
        'billable_seconds' => 250 * 60,
        'billing_period' => $period,
    ]);

    $warnSnapshot = $quota->clinicUsageSnapshot($clinic, $period);
    expect($warnSnapshot['threshold_alert'])->toBe('warning_80');
    expect($warnSnapshot['overage_minutes'])->toBe(0);

    // +70 minutes -> 320 min total -> limit_100 + 20 overage min (500 cents)
    VoiceUsageRecord::query()->create([
        'organization_id' => $org->id,
        'clinic_id' => $clinic->id,
        'billable_seconds' => 70 * 60,
        'billing_period' => $period,
    ]);

    $overSnapshot = $quota->clinicUsageSnapshot($clinic, $period);
    expect($overSnapshot['threshold_alert'])->toBe('limit_100');
    expect($overSnapshot['overage_minutes'])->toBe(20);
    expect($overSnapshot['overage_cost_cents'])->toBe(500);
});

test('super admin panel is strictly restricted to super admins', function (): void {
    $clinic = Clinic::factory()->create();
    $regularOwner = User::factory()->create(['is_super_admin' => false]);
    $regularOwner->attachToClinic($clinic, ClinicRole::Owner);

    $superAdmin = User::factory()->create(['is_super_admin' => true]);
    $superAdmin->attachToClinic($clinic, ClinicRole::Owner);

    $this->actingAs($regularOwner)->get(route('admin.overview'))->assertForbidden();

    $this->actingAs($superAdmin)
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/overview'));
});

test('gdpr recording purge command deletes only expired audio recordings and logs audit trail', function (): void {
    Storage::fake('local');

    $clinic = Clinic::factory()->create(['recording_retention_days' => 30]);

    Storage::disk('local')->put('recordings/old.mp3', 'old-audio');
    Storage::disk('local')->put('recordings/recent.mp3', 'recent-audio');

    $oldCall = VoiceCall::query()->create([
        'clinic_id' => $clinic->id,
        'provider' => 'retell',
        'external_call_id' => 'purge_old_1',
        'caller_phone' => '+393401112233',
        'recording_path' => 'recordings/old.mp3',
        'started_at' => now()->subDays(45),
    ]);

    $recentCall = VoiceCall::query()->create([
        'clinic_id' => $clinic->id,
        'provider' => 'retell',
        'external_call_id' => 'purge_recent_1',
        'caller_phone' => '+393401112244',
        'recording_path' => 'recordings/recent.mp3',
        'started_at' => now()->subDays(5),
    ]);

    $this->artisan('quantumclinik:purge-expired-recordings')->assertSuccessful();

    expect($oldCall->fresh()->recording_path)->toBeNull();
    Storage::disk('local')->assertMissing('recordings/old.mp3');

    expect($recentCall->fresh()->recording_path)->toBe('recordings/recent.mp3');
    Storage::disk('local')->assertExists('recordings/recent.mp3');

    expect(AuditLog::query()->withoutGlobalScope('clinic')->where('action', 'voice_recordings_purged')->exists())->toBeTrue();
});

test('appointment reminder 24h command sends reminders once idempotently', function (): void {
    $clinic = Clinic::factory()->create();
    $doctor = User::factory()->create();
    $doctor->attachToClinic($clinic, ClinicRole::Doctor);
    $chair = Chair::factory()->create(['clinic_id' => $clinic->id]);
    $service = Service::factory()->create(['clinic_id' => $clinic->id]);
    $patient = Patient::factory()->create([
        'clinic_id' => $clinic->id,
        'phone' => '+393481234567',
        'whatsapp_opt_in' => true,
    ]);

    Appointment::query()->create([
        'clinic_id' => $clinic->id,
        'patient_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'chair_id' => $chair->id,
        'service_id' => $service->id,
        'starts_at' => now()->addHours(12),
        'ends_at' => now()->addHours(12)->addMinutes(30),
        'status' => AppointmentStatus::Confirmed,
    ]);

    $this->artisan('quantumclinik:send-reminders')->assertSuccessful();
    $this->artisan('quantumclinik:send-reminders')->assertSuccessful();

    expect(PatientMessage::query()
        ->withoutGlobalScope('clinic')
        ->where('template', 'reminder_24h')
        ->count())->toBe(1);
});
