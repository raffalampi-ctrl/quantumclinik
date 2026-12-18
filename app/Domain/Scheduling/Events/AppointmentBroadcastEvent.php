<?php

namespace App\Domain\Scheduling\Events;

use App\Domain\Scheduling\Models\Appointment;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class AppointmentBroadcastEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Appointment $appointment,
        public readonly string $eventType, // created, updated, status_changed, cancelled
    ) {}

    /**
     * @return list<PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("clinic.{$this->appointment->clinic_id}.agenda"),
            new PrivateChannel("clinic.{$this->appointment->clinic_id}.doctor.{$this->appointment->doctor_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'appointment.'.$this->eventType;
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $this->appointment->loadMissing(['patient', 'doctor', 'chair', 'service']);

        return [
            'id' => $this->appointment->id,
            'clinic_id' => $this->appointment->clinic_id,
            'doctor_id' => $this->appointment->doctor_id,
            'chair_id' => $this->appointment->chair_id,
            'status' => $this->appointment->status->value,
            'status_label' => $this->appointment->status->label(),
            'is_urgent' => $this->appointment->is_urgent,
            'starts_at' => $this->appointment->starts_at->toIso8601String(),
            'ends_at' => $this->appointment->ends_at->toIso8601String(),
            'patient_name' => $this->appointment->patient->full_name,
            'doctor_name' => $this->appointment->doctor->name,
            'chair_name' => $this->appointment->chair->name,
            'service_name' => $this->appointment->service->name,
            'event_type' => $this->eventType,
        ];
    }
}
