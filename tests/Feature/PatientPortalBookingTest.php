<?php

use App\Domain\Clinical\Models\Patient;
use App\Domain\Messaging\Models\PatientMessage;
use App\Domain\Scheduling\Enums\AppointmentSource;
use App\Domain\Scheduling\Enums\AppointmentStatus;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Scheduling\Models\Chair;
use App\Domain\Scheduling\Models\DoctorSchedule;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Hash;

function setupPortalBookingScenario(): array
{
    $org = Organization::query()->create([
        'name' => 'Gruppo Portal Booking Test',
        'slug' => 'portal-booking-'.uniqid(),
        'plan_tier' => 'pro',
    ]);

    $clinic = Clinic::query()->create([
        'organization_id' => $org->id,
        'name' => 'Studio Portal Booking',
        'slug' => 'studio-portal-booking-'.uniqid(),
        'timezone' => 'Europe/Rome',
    ]);

    $doctor = User::factory()->create(['name' => 'Dr.ssa Sofia Verdi']);
    $clinic->users()->attach($doctor->id, [
        'role' => ClinicRole::Doctor->value,
        'is_active' => true,
    ]);

    $chair = Chair::query()->create([
        'clinic_id' => $clinic->id,
        'name' => 'Riunito 1',
        'category' => 'standard',
        'color_hex' => '#0d9488',
        'is_active' => true,
    ]);

    $service = Service::query()->create([
        'clinic_id' => $clinic->id,
        'name' => 'Igiene Orale Professionale',
        'code' => 'IGI-01',
        'category' => 'hygiene',
        'duration_minutes' => 30,
        'buffer_minutes' => 0,
        'default_price_cents' => 8000,
        'is_emergency_eligible' => false,
        'color_hex' => '#0ea5e9',
        'is_active' => true,
    ]);

    $service->doctors()->attach($doctor->id, ['clinic_id' => $clinic->id]);
    $service->chairs()->attach($chair->id, ['clinic_id' => $clinic->id]);

    for ($day = 1; $day <= 6; $day++) {
        DoctorSchedule::query()->create([
            'clinic_id' => $clinic->id,
            'user_id' => $doctor->id,
            'day_of_week' => $day,
            'start_time' => '09:00',
            'end_time' => '18:00',
            'is_active' => true,
        ]);
    }

    $patient = Patient::query()->create([
        'clinic_id' => $clinic->id,
        'first_name' => 'Alessandro',
        'last_name' => 'Moretti',
        'email' => 'alessandro.portal@example.it',
        'phone' => '+393401112233',
        'whatsapp_opt_in' => true,
        'portal_enabled' => true,
        'portal_password' => Hash::make('password'),
    ]);

    $otherPatient = Patient::query()->create([
        'clinic_id' => $clinic->id,
        'first_name' => 'Giulia',
        'last_name' => 'Neri',
        'email' => 'giulia.portal@example.it',
        'portal_enabled' => true,
        'portal_password' => Hash::make('password'),
    ]);

    return [$clinic, $doctor, $chair, $service, $patient, $otherPatient];
}

it('allows authenticated patients to search slots, book, reschedule, and cancel their own visits', function (): void {
    [$clinic, $doctor, $chair, $service, $patient, $otherPatient] = setupPortalBookingScenario();

    // Login as patient
    $this->post('/portale/login', [
        'identifier' => 'alessandro.portal@example.it',
        'password' => 'password',
    ])->assertRedirect('/portale');

    $this->get('/portale')->assertOk();

    // Pick next weekday (skip Sunday)
    $targetDay = CarbonImmutable::now($clinic->timezone)->addDays(2);
    if ($targetDay->isSunday()) {
        $targetDay = $targetDay->addDay();
    }

    // Query real-time available slots from SlotEngine
    $slotsResponse = $this->getJson('/portale/slots?service_id='.$service->id.'&date='.$targetDay->toDateString())
        ->assertOk();

    $slots = $slotsResponse->json('slots');
    expect($slots)->toBeArray()->not->toBeEmpty();

    $firstSlot = $slots[0];
    $secondSlot = $slots[1];

    // Book first available slot
    $this->post('/portale/appointments', [
        'service_id' => $service->id,
        'doctor_id' => $firstSlot['doctor_id'],
        'chair_id' => $firstSlot['chair_id'],
        'starts_at' => $firstSlot['starts_at'],
        'notes' => 'Controllo semestrale prenotato da app paziente',
    ])->assertRedirect();

    $appointment = Appointment::query()
        ->withoutGlobalScope('clinic')
        ->where('patient_id', $patient->id)
        ->firstOrFail();

    expect($appointment->source)->toBe(AppointmentSource::Portal);
    expect($appointment->status)->toBe(AppointmentStatus::Scheduled);
    expect(PatientMessage::query()->withoutGlobalScope('clinic')->where('appointment_id', $appointment->id)->exists())->toBeTrue();

    // Double booking the exact same slot is rejected cleanly
    $this->post('/portale/appointments', [
        'service_id' => $service->id,
        'doctor_id' => $firstSlot['doctor_id'],
        'chair_id' => $firstSlot['chair_id'],
        'starts_at' => $firstSlot['starts_at'],
    ])->assertSessionHasErrors('starts_at');

    // Reschedule own appointment to the second slot
    $this->patch("/portale/appointments/{$appointment->id}/reschedule", [
        'starts_at' => $secondSlot['starts_at'],
        'doctor_id' => $secondSlot['doctor_id'],
        'chair_id' => $secondSlot['chair_id'],
    ])->assertRedirect();

    $appointment->refresh();
    expect($appointment->starts_at->setTimezone($clinic->timezone)->format('H:i'))->toBe($secondSlot['time_label']);

    // Another patient CANNOT cancel Alessandro's appointment
    $this->post('/portale/logout');
    $this->post('/portale/login', [
        'identifier' => 'giulia.portal@example.it',
        'password' => 'password',
    ])->assertRedirect('/portale');

    $this->patch("/portale/appointments/{$appointment->id}/cancel")->assertNotFound();

    // Log back in as Alessandro and cancel own appointment
    $this->post('/portale/logout');
    $this->post('/portale/login', [
        'identifier' => 'alessandro.portal@example.it',
        'password' => 'password',
    ])->assertRedirect('/portale');

    $this->patch("/portale/appointments/{$appointment->id}/cancel")->assertRedirect();
    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Cancelled);
});
