<?php

namespace App\Console\Commands;

use App\Domain\Messaging\Models\PatientMessage;
use App\Domain\Messaging\Services\PatientMessagingService;
use App\Domain\Scheduling\Enums\AppointmentStatus;
use App\Domain\Scheduling\Models\Appointment;
use Illuminate\Console\Command;

class SendAppointmentReminders extends Command
{
    protected $signature = 'quantumclinik:send-reminders';

    protected $description = 'Invia promemoria WhatsApp automatici 24 ore prima degli appuntamenti confermati o prenotati';

    public function handle(PatientMessagingService $messagingService): int
    {
        $windowStart = now()->addHour();
        $windowEnd = now()->addHours(25);

        $appointments = Appointment::query()
            ->withoutGlobalScope('clinic')
            ->with(['clinic', 'patient', 'doctor', 'service'])
            ->whereIn('status', [AppointmentStatus::Scheduled->value, AppointmentStatus::Confirmed->value])
            ->whereBetween('starts_at', [$windowStart, $windowEnd])
            ->get();

        $sentCount = 0;

        foreach ($appointments as $appointment) {
            $alreadySent = PatientMessage::query()
                ->withoutGlobalScope('clinic')
                ->where('appointment_id', $appointment->id)
                ->where('template', 'reminder_24h')
                ->exists();

            if ($alreadySent) {
                continue;
            }

            $message = $messagingService->sendAppointmentReminder24h($appointment->clinic, $appointment);

            if ($message !== null) {
                $sentCount++;
            }
        }

        $this->info("Promemoria 24h inviati: {$sentCount}");

        return self::SUCCESS;
    }
}
