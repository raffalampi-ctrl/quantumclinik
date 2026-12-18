<?php

namespace App\Domain\Scheduling\Data;

use Carbon\CarbonImmutable;

final readonly class AvailableSlot
{
    public function __construct(
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public int $doctorId,
        public string $doctorName,
        public int $chairId,
        public string $chairName,
        public bool $isEmergencyBuffer = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'starts_at' => $this->startsAt->toIso8601String(),
            'ends_at' => $this->endsAt->toIso8601String(),
            'date' => $this->startsAt->toDateString(),
            'start_time' => $this->startsAt->format('H:i'),
            'end_time' => $this->endsAt->format('H:i'),
            'doctor_id' => $this->doctorId,
            'doctor_name' => $this->doctorName,
            'chair_id' => $this->chairId,
            'chair_name' => $this->chairName,
            'is_emergency_buffer' => $this->isEmergencyBuffer,
        ];
    }
}
