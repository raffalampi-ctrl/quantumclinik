<?php

namespace App\Domain\Scheduling\Services;

use App\Domain\Scheduling\Data\AvailableSlot;
use App\Domain\Scheduling\Enums\AppointmentStatus;
use App\Domain\Scheduling\Enums\ScheduleExceptionType;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Scheduling\Models\Chair;
use App\Domain\Scheduling\Models\DoctorSchedule;
use App\Domain\Scheduling\Models\ScheduleException;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Tenancy\Models\Clinic;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class SlotEngine
{
    /**
     * Calcola gli slot prenotabili incrociando:
     * Prestazione -> Dottori abilitati -> Turni Dottori -> Poltrone compatibili -> Eccezioni/Urgenze -> Appuntamenti esistenti.
     *
     * @return list<AvailableSlot>
     */
    public function findAvailableSlots(
        Clinic $clinic,
        Service $service,
        CarbonInterface $fromDate,
        CarbonInterface $toDate,
        ?int $preferredDoctorId = null,
        bool $isUrgent = false,
        int $stepMinutes = 15,
        int $limit = 40,
        ?CarbonInterface $referenceNow = null,
    ): array {
        $tz = $clinic->timezone;
        $now = $referenceNow !== null
            ? CarbonImmutable::instance($referenceNow)->setTimezone($tz)
            : CarbonImmutable::now($tz);

        $rangeStart = CarbonImmutable::instance($fromDate)->setTimezone($tz)->startOfDay();
        $rangeEnd = CarbonImmutable::instance($toDate)->setTimezone($tz)->endOfDay();
        $durationMinutes = max(5, $service->totalMinutes());
        $step = max(5, $stepMinutes);

        /** @var Collection<int, User> $eligibleDoctors */
        $eligibleDoctors = $service->doctors()
            ->wherePivot('clinic_id', $clinic->id)
            ->when($preferredDoctorId !== null, static fn ($q) => $q->where('users.id', $preferredDoctorId))
            ->get()
            ->keyBy('id');

        if ($eligibleDoctors->isEmpty()) {
            return [];
        }

        /** @var Collection<int, Chair> $eligibleChairs */
        $eligibleChairs = $service->chairs()
            ->wherePivot('clinic_id', $clinic->id)
            ->where('chairs.is_active', true)
            ->orderBy('chairs.sort_order')
            ->get()
            ->keyBy('id');

        if ($eligibleChairs->isEmpty()) {
            return [];
        }

        $doctorIds = array_values($eligibleDoctors->keys()->all());
        $chairIds = array_values($eligibleChairs->keys()->all());

        $schedules = DoctorSchedule::query()
            ->forClinic($clinic)
            ->whereIn('user_id', $doctorIds)
            ->where('is_active', true)
            ->get()
            ->groupBy('day_of_week');

        $existingAppointments = Appointment::query()
            ->forClinic($clinic)
            ->whereIn('status', AppointmentStatus::activeValues())
            ->where('starts_at', '<', $rangeEnd)
            ->where('ends_at', '>', $rangeStart)
            ->get(['doctor_id', 'chair_id', 'starts_at', 'ends_at']);

        $exceptions = ScheduleException::query()
            ->forClinic($clinic)
            ->where('starts_at', '<', $rangeEnd)
            ->where('ends_at', '>', $rangeStart)
            ->get();

        $slots = [];
        $cursorDay = $rangeStart;

        while ($cursorDay->lessThanOrEqualTo($rangeEnd) && count($slots) < $limit) {
            $dayOfWeek = $cursorDay->dayOfWeekIso;
            /** @var Collection<int, DoctorSchedule> $daySchedules */
            $daySchedules = $schedules->get($dayOfWeek, collect());

            foreach ($daySchedules as $schedule) {
                $doctor = $eligibleDoctors->get($schedule->user_id);

                if (! $doctor instanceof User) {
                    continue;
                }

                $windowStart = $this->parseTimeOnDay($cursorDay, $schedule->start_time);
                $windowEnd = $this->parseTimeOnDay($cursorDay, $schedule->end_time);

                $slotStart = $windowStart;

                while ($slotStart->addMinutes($durationMinutes)->lessThanOrEqualTo($windowEnd)) {
                    $slotEnd = $slotStart->addMinutes($durationMinutes);

                    if ($slotStart->lessThan($now)) {
                        $slotStart = $slotStart->addMinutes($step);

                        continue;
                    }

                    $doctorExceptionState = $this->evaluateExceptions(
                        exceptions: $exceptions,
                        slotStart: $slotStart,
                        slotEnd: $slotEnd,
                        doctorId: $doctor->id,
                        chairId: null,
                        isUrgent: $isUrgent && $service->is_emergency_eligible,
                        referenceNow: $now,
                    );

                    if ($doctorExceptionState === 'blocked') {
                        $slotStart = $slotStart->addMinutes($step);

                        continue;
                    }

                    if ($this->hasDoctorOverlap($existingAppointments, $doctor->id, $slotStart, $slotEnd)) {
                        $slotStart = $slotStart->addMinutes($step);

                        continue;
                    }

                    $chair = $this->pickAvailableChair(
                        eligibleChairs: $eligibleChairs,
                        preferredChairId: $schedule->default_chair_id,
                        chairIds: $chairIds,
                        existingAppointments: $existingAppointments,
                        exceptions: $exceptions,
                        slotStart: $slotStart,
                        slotEnd: $slotEnd,
                        isUrgent: $isUrgent && $service->is_emergency_eligible,
                        referenceNow: $now,
                    );

                    if ($chair !== null) {
                        $slots[] = new AvailableSlot(
                            startsAt: $slotStart,
                            endsAt: $slotEnd,
                            doctorId: $doctor->id,
                            doctorName: $doctor->name,
                            chairId: $chair->id,
                            chairName: $chair->name,
                            isEmergencyBuffer: $doctorExceptionState === 'emergency_buffer',
                        );
                    }

                    if (count($slots) >= $limit) {
                        break 2;
                    }

                    $slotStart = $slotStart->addMinutes($step);
                }
            }

            $cursorDay = $cursorDay->addDay();
        }

        usort($slots, static function (AvailableSlot $a, AvailableSlot $b) use ($isUrgent): int {
            if ($isUrgent && $a->isEmergencyBuffer !== $b->isEmergencyBuffer) {
                return $a->isEmergencyBuffer ? -1 : 1;
            }

            return $a->startsAt->getTimestamp() <=> $b->startsAt->getTimestamp();
        });

        return array_slice($slots, 0, $limit);
    }

    private function parseTimeOnDay(CarbonImmutable $day, string $hhmm): CarbonImmutable
    {
        [$hour, $minute] = array_map('intval', explode(':', $hhmm));

        return $day->setTime($hour, $minute, 0);
    }

    /**
     * @param  Collection<int, Appointment>  $appointments
     */
    private function hasDoctorOverlap(
        Collection $appointments,
        int $doctorId,
        CarbonImmutable $slotStart,
        CarbonImmutable $slotEnd,
    ): bool {
        foreach ($appointments as $appointment) {
            if ($appointment->doctor_id !== $doctorId) {
                continue;
            }

            if ($appointment->starts_at->lessThan($slotEnd) && $appointment->ends_at->greaterThan($slotStart)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Collection<int, Chair>  $eligibleChairs
     * @param  list<int>  $chairIds
     * @param  Collection<int, Appointment>  $existingAppointments
     * @param  Collection<int, ScheduleException>  $exceptions
     */
    private function pickAvailableChair(
        Collection $eligibleChairs,
        ?int $preferredChairId,
        array $chairIds,
        Collection $existingAppointments,
        Collection $exceptions,
        CarbonImmutable $slotStart,
        CarbonImmutable $slotEnd,
        bool $isUrgent,
        CarbonImmutable $referenceNow,
    ): ?Chair {
        $orderedIds = $chairIds;

        if ($preferredChairId !== null && in_array($preferredChairId, $orderedIds, true)) {
            $orderedIds = array_values(array_unique([$preferredChairId, ...$orderedIds]));
        }

        foreach ($orderedIds as $chairId) {
            $chair = $eligibleChairs->get($chairId);

            if (! $chair instanceof Chair) {
                continue;
            }

            $chairBusy = false;

            foreach ($existingAppointments as $appointment) {
                if ($appointment->chair_id !== $chairId) {
                    continue;
                }

                if ($appointment->starts_at->lessThan($slotEnd) && $appointment->ends_at->greaterThan($slotStart)) {
                    $chairBusy = true;

                    break;
                }
            }

            if ($chairBusy) {
                continue;
            }

            $exceptionState = $this->evaluateExceptions(
                exceptions: $exceptions,
                slotStart: $slotStart,
                slotEnd: $slotEnd,
                doctorId: null,
                chairId: $chairId,
                isUrgent: $isUrgent,
                referenceNow: $referenceNow,
            );

            if ($exceptionState !== 'blocked') {
                return $chair;
            }
        }

        return null;
    }

    /**
     * @param  Collection<int, ScheduleException>  $exceptions
     * @return 'free'|'blocked'|'emergency_buffer'
     */
    private function evaluateExceptions(
        Collection $exceptions,
        CarbonImmutable $slotStart,
        CarbonImmutable $slotEnd,
        ?int $doctorId,
        ?int $chairId,
        bool $isUrgent,
        CarbonImmutable $referenceNow,
    ): string {
        $inEmergencyBuffer = false;

        foreach ($exceptions as $exception) {
            if (! ($exception->starts_at->lessThan($slotEnd) && $exception->ends_at->greaterThan($slotStart))) {
                continue;
            }

            $appliesToClinic = $exception->user_id === null && $exception->chair_id === null;
            $appliesToDoctor = $doctorId !== null && $exception->user_id === $doctorId;
            $appliesToChair = $chairId !== null && $exception->chair_id === $chairId;

            if (! ($appliesToClinic || $appliesToDoctor || $appliesToChair)) {
                continue;
            }

            if ($exception->type === ScheduleExceptionType::EmergencyBuffer) {
                if ($isUrgent) {
                    $inEmergencyBuffer = true;

                    continue;
                }

                if ($exception->isReleasedForRoutine($referenceNow)) {
                    continue;
                }

                return 'blocked';
            }

            return 'blocked';
        }

        return $inEmergencyBuffer ? 'emergency_buffer' : 'free';
    }
}
