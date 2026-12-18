<?php

use App\Domain\Clinical\Models\Patient;
use App\Domain\Scheduling\Enums\AppointmentSource;
use App\Domain\Scheduling\Enums\AppointmentStatus;
use App\Domain\Scheduling\Enums\ScheduleExceptionType;
use App\Domain\Scheduling\Events\AppointmentBroadcastEvent;
use App\Domain\Scheduling\Exceptions\SlotConflictException;
use App\Domain\Scheduling\Models\Chair;
use App\Domain\Scheduling\Models\DoctorSchedule;
use App\Domain\Scheduling\Models\ScheduleException;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Scheduling\Models\WaitlistEntry;
use App\Domain\Scheduling\Services\AppointmentService;
use App\Domain\Scheduling\Services\SlotEngine;
use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\Clinic;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function setupClinicSchedulingFixture(): array
{
    $clinic = Clinic::factory()->create(['timezone' => 'Europe/Rome']);
    $doctorA = User::factory()->create(['name' => 'Dr. Rossi']);
    $doctorB = User::factory()->create(['name' => 'Dr. Bianchi']);
    $doctorA->attachToClinic($clinic, ClinicRole::Doctor);
    $doctorB->attachToClinic($clinic, ClinicRole::Owner);

    $chair1 = Chair::factory()->create(['clinic_id' => $clinic->id, 'name' => 'Riunito 1']);
    $chair2 = Chair::factory()->create(['clinic_id' => $clinic->id, 'name' => 'Riunito 2']);

    $routineService = Service::factory()->create([
        'clinic_id' => $clinic->id,
        'name' => 'Visita Controllo',
        'duration_minutes' => 30,
        'buffer_minutes' => 0,
        'is_emergency_eligible' => false,
    ]);
    $routineService->doctors()->attach($doctorA->id, ['clinic_id' => $clinic->id]);
    $routineService->chairs()->attach($chair1->id, ['clinic_id' => $clinic->id]);

    $urgentService = Service::factory()->create([
        'clinic_id' => $clinic->id,
        'name' => 'Urgenza Dolore',
        'duration_minutes' => 30,
        'buffer_minutes' => 0,
        'is_emergency_eligible' => true,
    ]);
    $urgentService->doctors()->attach($doctorA->id, ['clinic_id' => $clinic->id]);
    $urgentService->chairs()->attach($chair1->id, ['clinic_id' => $clinic->id]);

    $monday = CarbonImmutable::parse('2026-12-21 08:00:00', 'Europe/Rome');

    DoctorSchedule::query()->create([
        'clinic_id' => $clinic->id,
        'user_id' => $doctorA->id,
        'default_chair_id' => $chair1->id,
        'day_of_week' => $monday->dayOfWeekIso,
        'start_time' => '09:00',
        'end_time' => '11:00',
        'is_active' => true,
    ]);

    $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);

    return compact('clinic', 'doctorA', 'doctorB', 'chair1', 'chair2', 'routineService', 'urgentService', 'monday', 'patient');
}

test('slot engine enforces both doctor and chair availability and handles emergency buffers', function (): void {
    $fixture = setupClinicSchedulingFixture();
    $slotEngine = app(SlotEngine::class);
    $appointmentService = app(AppointmentService::class);

    // Occupy chair1 at 09:00-09:30 with doctorB (doctorA is free, but chair1 is busy!)
    $appointmentService->book(
        clinic: $fixture['clinic'],
        patient: $fixture['patient'],
        doctor: $fixture['doctorB'],
        chair: $fixture['chair1'],
        service: $fixture['routineService'],
        startsAt: $fixture['monday']->setTime(9, 0),
    );

    // Add Emergency Buffer at 10:00-10:30 with auto_release 2h before (08:00)
    ScheduleException::query()->create([
        'clinic_id' => $fixture['clinic']->id,
        'user_id' => $fixture['doctorA']->id,
        'chair_id' => $fixture['chair1']->id,
        'type' => ScheduleExceptionType::EmergencyBuffer,
        'starts_at' => $fixture['monday']->setTime(10, 0),
        'ends_at' => $fixture['monday']->setTime(10, 30),
        'auto_release_hours_before' => 2,
        'reason' => 'Urgenze mattina',
    ]);

    // Before 08:00 (e.g. 07:00), routine booking cannot use 09:00 (chair busy) nor 10:00 (emergency buffer)
    $routineSlots = $slotEngine->findAvailableSlots(
        clinic: $fixture['clinic'],
        service: $fixture['routineService'],
        fromDate: $fixture['monday'],
        toDate: $fixture['monday'],
        isUrgent: false,
        stepMinutes: 30,
        referenceNow: $fixture['monday']->setTime(7, 0),
    );

    $routineTimes = array_map(static fn ($s): string => $s->startsAt->format('H:i'), $routineSlots);
    expect($routineTimes)->toBe(['09:30', '10:30']);

    // Urgent booking prioritizes the 10:00 emergency buffer slot!
    $urgentSlots = $slotEngine->findAvailableSlots(
        clinic: $fixture['clinic'],
        service: $fixture['urgentService'],
        fromDate: $fixture['monday'],
        toDate: $fixture['monday'],
        isUrgent: true,
        stepMinutes: 30,
        referenceNow: $fixture['monday']->setTime(7, 0),
    );

    expect($urgentSlots[0]->startsAt->format('H:i'))->toBe('10:00');
    expect($urgentSlots[0]->isEmergencyBuffer)->toBeTrue();

    // At 08:15 (within 2h auto-release), 10:00 becomes available for routine bookings too!
    $releasedRoutineSlots = $slotEngine->findAvailableSlots(
        clinic: $fixture['clinic'],
        service: $fixture['routineService'],
        fromDate: $fixture['monday'],
        toDate: $fixture['monday'],
        isUrgent: false,
        stepMinutes: 30,
        referenceNow: $fixture['monday']->setTime(8, 15),
    );

    $releasedTimes = array_map(static fn ($s): string => $s->startsAt->format('H:i'), $releasedRoutineSlots);
    expect($releasedTimes)->toBe(['09:30', '10:00', '10:30']);
});

test('appointment service prevents simultaneous doctor or chair overlaps and handles lifecycle', function (): void {
    Event::fake([AppointmentBroadcastEvent::class]);

    $fixture = setupClinicSchedulingFixture();
    $service = app(AppointmentService::class);
    $slotStart = $fixture['monday']->setTime(9, 0);

    $first = $service->book(
        clinic: $fixture['clinic'],
        patient: $fixture['patient'],
        doctor: $fixture['doctorA'],
        chair: $fixture['chair1'],
        service: $fixture['routineService'],
        startsAt: $slotStart,
        source: AppointmentSource::VoiceAi,
        actor: $fixture['doctorB'],
    );

    Event::assertDispatched(AppointmentBroadcastEvent::class);

    // Same doctor, different chair -> conflict
    expect(fn () => $service->book(
        clinic: $fixture['clinic'],
        patient: $fixture['patient'],
        doctor: $fixture['doctorA'],
        chair: $fixture['chair2'],
        service: $fixture['routineService'],
        startsAt: $slotStart->addMinutes(15),
    ))->toThrow(SlotConflictException::class);

    // Different doctor, same chair -> conflict
    expect(fn () => $service->book(
        clinic: $fixture['clinic'],
        patient: $fixture['patient'],
        doctor: $fixture['doctorB'],
        chair: $fixture['chair1'],
        service: $fixture['routineService'],
        startsAt: $slotStart,
    ))->toThrow(SlotConflictException::class);

    // Add waitlist candidate and verify transition + cancellation frees slot and returns candidate
    $waitlistPatient = Patient::factory()->create(['clinic_id' => $fixture['clinic']->id]);
    WaitlistEntry::query()->create([
        'clinic_id' => $fixture['clinic']->id,
        'patient_id' => $waitlistPatient->id,
        'service_id' => $fixture['routineService']->id,
        'preferred_doctor_id' => $fixture['doctorA']->id,
        'status' => 'waiting',
    ]);

    $service->transitionStatus($first, AppointmentStatus::WaitingRoom, actor: $fixture['doctorB']);
    expect($first->fresh()->checked_in_at)->not->toBeNull();

    $candidates = $service->transitionStatus($first, AppointmentStatus::Cancelled, 'Imprevisto paziente', $fixture['doctorB']);
    expect($candidates)->toHaveCount(1);
    expect($candidates->first()?->patient_id)->toBe($waitlistPatient->id);

    // Rebooking the cancelled slot now succeeds
    $rebooked = $service->book(
        clinic: $fixture['clinic'],
        patient: $waitlistPatient,
        doctor: $fixture['doctorA'],
        chair: $fixture['chair1'],
        service: $fixture['routineService'],
        startsAt: $slotStart,
    );
    expect($rebooked->id)->not->toBe($first->id);
});

test('agenda pages and slot api enforce clinic isolation and doctor schedule visibility', function (): void {
    $fixture = setupClinicSchedulingFixture();
    $otherClinic = Clinic::factory()->create();
    $otherPatient = Patient::factory()->create(['clinic_id' => $otherClinic->id]);
    $otherChair = Chair::factory()->create(['clinic_id' => $otherClinic->id]);
    $otherService = Service::factory()->create(['clinic_id' => $otherClinic->id]);
    $otherDoctor = User::factory()->create();
    $otherDoctor->attachToClinic($otherClinic, ClinicRole::Doctor);

    $service = app(AppointmentService::class);

    // Appointment for doctorA and doctorB in clinic 1
    $service->book($fixture['clinic'], $fixture['patient'], $fixture['doctorA'], $fixture['chair1'], $fixture['routineService'], $fixture['monday']->setTime(9, 0));
    $service->book($fixture['clinic'], $fixture['patient'], $fixture['doctorB'], $fixture['chair2'], $fixture['routineService'], $fixture['monday']->setTime(9, 0));

    // Appointment in clinic 2
    $service->book($otherClinic, $otherPatient, $otherDoctor, $otherChair, $otherService, $fixture['monday']->setTime(9, 0));

    // DoctorA (view_all_schedules = false) sees only their 1 appointment on /agenda
    $this->actingAs($fixture['doctorA'])
        ->get(route('reception.agenda', ['date' => '2026-12-21']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('reception/agenda')
            ->has('appointments', 1)
            ->where('appointments.0.doctor_id', $fixture['doctorA']->id));

    // Owner (view_all_schedules = true) sees both clinic 1 appointments, zero from clinic 2
    $this->actingAs($fixture['doctorB'])
        ->get(route('reception.agenda', ['date' => '2026-12-21']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('appointments', 2));

    // API slots endpoint enforces tenant isolation
    Sanctum::actingAs($fixture['doctorB']);

    $this->withHeader('X-Clinic-Id', (string) $fixture['clinic']->id)
        ->getJson(route('api.v1.scheduling.available-slots', [
            'service_id' => $fixture['routineService']->id,
            'date' => '2026-12-21',
        ]))
        ->assertOk()
        ->assertJsonPath('clinic_id', $fixture['clinic']->id);

    // Trying to query another clinic's service returns 404 due to BelongsToClinic global scope
    $this->withHeader('X-Clinic-Id', (string) $fixture['clinic']->id)
        ->getJson(route('api.v1.scheduling.available-slots', [
            'service_id' => $otherService->id,
            'date' => '2026-12-21',
        ]))
        ->assertNotFound();
});
