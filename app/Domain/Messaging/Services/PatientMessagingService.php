<?php

namespace App\Domain\Messaging\Services;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Messaging\Adapters\MockMessagingAdapter;
use App\Domain\Messaging\Adapters\WhatsAppMetaAdapter;
use App\Domain\Messaging\Contracts\MessagingDriverInterface;
use App\Domain\Messaging\Models\PatientMessage;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Scheduling\Models\WaitlistEntry;
use App\Domain\Tenancy\Models\Clinic;
use Illuminate\Support\Facades\URL;

final class PatientMessagingService
{
    public function __construct(
        private readonly MockMessagingAdapter $mockAdapter,
        private readonly WhatsAppMetaAdapter $whatsAppAdapter,
    ) {}

    public function sendBookingConfirmation(Clinic $clinic, Appointment $appointment): ?PatientMessage
    {
        $appointment->load(['patient', 'doctor', 'service']);
        $patient = $appointment->patient;

        if ($patient->phone === null || $patient->phone === '' || ! $patient->whatsapp_opt_in) {
            return null;
        }

        $when = $appointment->starts_at->setTimezone($clinic->timezone)->format('d/m/Y \a\l\l\e H:i');
        $body = "Ciao {$patient->first_name}, confermiamo il tuo appuntamento presso {$clinic->name} il {$when} ({$appointment->service->name} con {$appointment->doctor->name}).";

        if ($patient->privacy_accepted_at === null) {
            $checkInUrl = URL::temporarySignedRoute(
                'patient.checkin.show',
                now()->addDays(7),
                ['patient' => $patient->id],
            );
            $body .= " Compila anamnesi e privacy prima della visita: {$checkInUrl}";
        }

        return $this->dispatchMessage(
            clinic: $clinic,
            patient: $patient,
            appointment: $appointment,
            template: 'booking_confirmation',
            recipient: $patient->phone,
            body: $body,
        );
    }

    public function sendWaitlistSlotOffer(Clinic $clinic, WaitlistEntry $entry, Appointment $freedAppointment): ?PatientMessage
    {
        $entry->load(['patient', 'service']);
        $patient = $entry->patient;

        if ($patient->phone === null || $patient->phone === '' || ! $patient->whatsapp_opt_in) {
            return null;
        }

        $when = $freedAppointment->starts_at->setTimezone($clinic->timezone)->format('d/m/Y \a\l\l\e H:i');
        $body = "Ciao {$patient->first_name}, si è appena liberato un posto presso {$clinic->name} il {$when} per {$entry->service->name}. Rispondi SI per confermarlo subito!";

        $message = $this->dispatchMessage(
            clinic: $clinic,
            patient: $patient,
            appointment: null,
            template: 'waitlist_offer',
            recipient: $patient->phone,
            body: $body,
        );

        $entry->forceFill([
            'status' => 'contacted',
            'contacted_at' => now(),
        ])->save();

        return $message;
    }

    public function sendAppointmentReminder24h(Clinic $clinic, Appointment $appointment): ?PatientMessage
    {
        $appointment->load(['patient', 'doctor', 'service']);
        $patient = $appointment->patient;

        if ($patient->phone === null || $patient->phone === '' || ! $patient->whatsapp_opt_in) {
            return null;
        }

        $when = $appointment->starts_at->setTimezone($clinic->timezone)->format('d/m/Y \a\l\l\e H:i');
        $body = "Promemoria {$clinic->name}: ti ricordiamo il tuo appuntamento il {$when} ({$appointment->service->name} con {$appointment->doctor->name}). Rispondi 1 per confermare o chiamaci se devi spostare.";

        return $this->dispatchMessage(
            clinic: $clinic,
            patient: $patient,
            appointment: $appointment,
            template: 'reminder_24h',
            recipient: $patient->phone,
            body: $body,
        );
    }

    private function dispatchMessage(
        Clinic $clinic,
        Patient $patient,
        ?Appointment $appointment,
        string $template,
        string $recipient,
        string $body,
    ): PatientMessage {
        $driver = $this->resolveDriver();
        $result = $driver->send('whatsapp', $recipient, $body);

        return PatientMessage::query()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'appointment_id' => $appointment?->id,
            'channel' => 'whatsapp',
            'driver' => $driver->name(),
            'template' => $template,
            'recipient' => $recipient,
            'body' => $body,
            'status' => $result['status'],
            'external_id' => $result['external_id'],
            'sent_at' => $result['status'] === 'sent' ? now() : null,
        ]);
    }

    private function resolveDriver(): MessagingDriverInterface
    {
        $configured = (string) config('quantumclinik.messaging.default_driver', 'mock');

        return match ($configured) {
            'meta_whatsapp' => $this->whatsAppAdapter,
            default => $this->mockAdapter,
        };
    }
}
