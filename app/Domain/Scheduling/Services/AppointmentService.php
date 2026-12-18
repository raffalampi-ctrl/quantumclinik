<?php

namespace App\Domain\Scheduling\Services;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Scheduling\Enums\AppointmentSource;
use App\Domain\Scheduling\Enums\AppointmentStatus;
use App\Domain\Scheduling\Events\AppointmentBroadcastEvent;
use App\Domain\Scheduling\Exceptions\SlotConflictException;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Scheduling\Models\Chair;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Scheduling\Models\WaitlistEntry;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Services\AuditLogger;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class AppointmentService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function book(
        Clinic $clinic,
        Patient $patient,
        User $doctor,
        Chair $chair,
        Service $service,
        CarbonInterface $startsAt,
        ?CarbonInterface $endsAt = null,
        AppointmentSource $source = AppointmentSource::Manual,
        bool $isUrgent = false,
        ?string $notes = null,
        ?User $actor = null,
    ): Appointment {
        if (
            $patient->clinic_id !== $clinic->id
            || $chair->clinic_id !== $clinic->id
            || $service->clinic_id !== $clinic->id
            || ! $doctor->belongsToClinic($clinic)
        ) {
            throw SlotConflictException::resourceMismatch();
        }

        $start = CarbonImmutable::instance($startsAt);
        $end = $endsAt !== null
            ? CarbonImmutable::instance($endsAt)
            : $start->addMinutes($service->totalMinutes());

        try {
            /** @var Appointment $appointment */
            $appointment = DB::transaction(function () use (
                $clinic,
                $patient,
                $doctor,
                $chair,
                $service,
                $start,
                $end,
                $source,
                $isUrgent,
                $notes,
                $actor,
            ): Appointment {
                $this->assertNoConflicts($clinic->id, $doctor->id, $chair->id, $start, $end);

                return Appointment::query()->create([
                    'clinic_id' => $clinic->id,
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor->id,
                    'chair_id' => $chair->id,
                    'service_id' => $service->id,
                    'starts_at' => $start,
                    'ends_at' => $end,
                    'status' => AppointmentStatus::Scheduled,
                    'source' => $source,
                    'is_urgent' => $isUrgent,
                    'notes' => $notes,
                    'created_by' => $actor?->id,
                ]);
            });
        } catch (QueryException $exception) {
            // PostgreSQL exclusion constraint violation (SQLSTATE 23P01)
            if ($exception->getCode() === '23P01') {
                throw SlotConflictException::doctorBusy();
            }

            throw $exception;
        }

        $this->auditLogger->record(
            action: 'appointment_created',
            auditable: $appointment,
            metadata: [
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'chair_id' => $chair->id,
                'source' => $source->value,
                'is_urgent' => $isUrgent,
            ],
            user: $actor,
            clinicId: $clinic->id,
        );

        AppointmentBroadcastEvent::dispatch($appointment, 'created');

        return $appointment;
    }

    public function reschedule(
        Appointment $appointment,
        CarbonInterface $newStartsAt,
        ?CarbonInterface $newEndsAt = null,
        ?int $newDoctorId = null,
        ?int $newChairId = null,
        ?User $actor = null,
    ): Appointment {
        $appointment->loadMissing('service');
        $start = CarbonImmutable::instance($newStartsAt);
        $end = $newEndsAt !== null
            ? CarbonImmutable::instance($newEndsAt)
            : $start->addMinutes($appointment->service->totalMinutes());

        $doctorId = $newDoctorId ?? $appointment->doctor_id;
        $chairId = $newChairId ?? $appointment->chair_id;

        DB::transaction(function () use ($appointment, $doctorId, $chairId, $start, $end): void {
            $this->assertNoConflicts($appointment->clinic_id, $doctorId, $chairId, $start, $end, $appointment->id);

            $appointment->forceFill([
                'doctor_id' => $doctorId,
                'chair_id' => $chairId,
                'starts_at' => $start,
                'ends_at' => $end,
                'status' => $appointment->status === AppointmentStatus::Cancelled
                    ? AppointmentStatus::Scheduled
                    : $appointment->status,
            ])->save();
        });

        $this->auditLogger->record(
            action: 'appointment_rescheduled',
            auditable: $appointment,
            metadata: [
                'starts_at' => $start->toIso8601String(),
                'doctor_id' => $doctorId,
                'chair_id' => $chairId,
            ],
            user: $actor,
            clinicId: $appointment->clinic_id,
        );

        AppointmentBroadcastEvent::dispatch($appointment->refresh(), 'updated');

        return $appointment;
    }

    /**
     * @return Collection<int, WaitlistEntry> Candidati in lista d'attesa se l'appuntamento viene cancellato
     */
    public function transitionStatus(
        Appointment $appointment,
        AppointmentStatus $newStatus,
        ?string $reason = null,
        ?User $actor = null,
    ): Collection {
        $updates = ['status' => $newStatus];

        if ($newStatus === AppointmentStatus::WaitingRoom && $appointment->checked_in_at === null) {
            $updates['checked_in_at'] = now();
        }

        if ($newStatus === AppointmentStatus::InChair && $appointment->seated_at === null) {
            $updates['seated_at'] = now();
        }

        if ($newStatus === AppointmentStatus::Completed && $appointment->completed_at === null) {
            $updates['completed_at'] = now();
        }

        if ($newStatus === AppointmentStatus::Cancelled) {
            $updates['cancelled_at'] = now();
            $updates['cancellation_reason'] = $reason;
        }

        DB::transaction(function () use ($appointment, $updates, $newStatus): void {
            $appointment->forceFill($updates)->save();

            if ($newStatus === AppointmentStatus::NoShow) {
                $appointment->patient()->increment('no_show_count');
            }
        });

        $this->auditLogger->record(
            action: 'appointment_status_'.$newStatus->value,
            auditable: $appointment,
            metadata: [
                'status' => $newStatus->value,
                'reason' => $reason,
            ],
            user: $actor,
            clinicId: $appointment->clinic_id,
        );

        $eventType = $newStatus === AppointmentStatus::Cancelled ? 'cancelled' : 'status_changed';
        AppointmentBroadcastEvent::dispatch($appointment->refresh(), $eventType);

        if ($newStatus === AppointmentStatus::Cancelled) {
            return WaitlistEntry::query()
                ->forClinic($appointment->clinic_id)
                ->with('patient')
                ->where('status', 'waiting')
                ->where('service_id', $appointment->service_id)
                ->where(static function ($query) use ($appointment): void {
                    $query->whereNull('preferred_doctor_id')
                        ->orWhere('preferred_doctor_id', $appointment->doctor_id);
                })
                ->orderByDesc('is_urgent')
                ->orderBy('created_at')
                ->limit(5)
                ->get();
        }

        return collect();
    }

    private function assertNoConflicts(
        int $clinicId,
        int $doctorId,
        int $chairId,
        CarbonImmutable $startsAt,
        CarbonImmutable $endsAt,
        ?int $ignoreAppointmentId = null,
    ): void {
        $baseQuery = static fn () => Appointment::query()
            ->forClinic($clinicId)
            ->whereIn('status', AppointmentStatus::activeValues())
            ->when($ignoreAppointmentId !== null, static fn ($q) => $q->where('id', '!=', $ignoreAppointmentId))
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->lockForUpdate();

        if ($baseQuery()->where('doctor_id', $doctorId)->exists()) {
            throw SlotConflictException::doctorBusy();
        }

        if ($baseQuery()->where('chair_id', $chairId)->exists()) {
            throw SlotConflictException::chairBusy();
        }
    }
}
