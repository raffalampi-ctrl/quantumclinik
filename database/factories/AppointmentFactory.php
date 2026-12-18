<?php

namespace Database\Factories;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Scheduling\Enums\AppointmentSource;
use App\Domain\Scheduling\Enums\AppointmentStatus;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Scheduling\Models\Chair;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Tenancy\Models\Clinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    protected $model = Appointment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = now()->setTime(10, 0)->startOfMinute();

        return [
            'clinic_id' => Clinic::factory(),
            'patient_id' => Patient::factory(),
            'doctor_id' => User::factory(),
            'chair_id' => Chair::factory(),
            'service_id' => Service::factory(),
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addMinutes(30),
            'status' => AppointmentStatus::Scheduled,
            'source' => AppointmentSource::Manual,
            'is_urgent' => false,
        ];
    }
}
