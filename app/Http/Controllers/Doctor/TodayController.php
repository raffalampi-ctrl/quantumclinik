<?php

namespace App\Http\Controllers\Doctor;

use App\Domain\Scheduling\Enums\AppointmentStatus;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Tenancy\ClinicContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TodayController extends Controller
{
    public function __invoke(Request $request, ClinicContext $clinicContext): Response
    {
        $clinic = $clinicContext->require();
        $membership = $clinicContext->membership();

        /** @var User $user */
        $user = $request->user();

        $dateParam = $request->string('date')->toString();
        $selectedDate = $dateParam !== ''
            ? CarbonImmutable::parse($dateParam, $clinic->timezone)->startOfDay()
            : CarbonImmutable::now($clinic->timezone)->startOfDay();

        $dayStart = $selectedDate->startOfDay();
        $dayEnd = $selectedDate->endOfDay();

        $doctorClinics = $user->memberships()
            ->with('clinic.organization')
            ->where('is_active', true)
            ->get()
            ->map(static fn ($item): array => [
                'id' => $item->clinic->id,
                'name' => $item->clinic->name,
                'city' => $item->clinic->city,
                'role_label' => $item->role->label(),
                'commission_rate' => $item->commission_rate,
                'color_hex' => $item->color_hex,
            ]);

        $appointments = Appointment::query()
            ->with([
                'patient:id,first_name,last_name,phone,photo_path,updated_at',
                'patient.activeMedicalAlerts:id,patient_id,severity,label',
                'chair:id,name,color_hex',
                'service:id,name,duration_minutes,color_hex',
            ])
            ->where('doctor_id', $user->id)
            ->where('starts_at', '<', $dayEnd)
            ->where('ends_at', '>', $dayStart)
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->orderBy('starts_at')
            ->get()
            ->map(static fn (Appointment $appointment): array => [
                'id' => $appointment->id,
                'patient_id' => $appointment->patient_id,
                'patient_name' => $appointment->patient->full_name,
                'patient_photo_url' => $appointment->patient->photoUrl(),
                'patient_phone' => $appointment->patient->phone,
                'medical_alerts' => $appointment->patient->activeMedicalAlerts
                    ->map(static fn ($a): array => ['id' => $a->id, 'severity' => $a->severity, 'label' => $a->label])
                    ->values()
                    ->all(),
                'chair_name' => $appointment->chair->name,
                'service_name' => $appointment->service->name,
                'service_color' => $appointment->service->color_hex,
                'duration_minutes' => $appointment->service->duration_minutes,
                'start_time' => $appointment->starts_at->setTimezone($clinic->timezone)->format('H:i'),
                'end_time' => $appointment->ends_at->setTimezone($clinic->timezone)->format('H:i'),
                'status' => $appointment->status->value,
                'status_label' => $appointment->status->label(),
                'source' => $appointment->source->value,
                'source_label' => $appointment->source->label(),
                'is_urgent' => $appointment->is_urgent,
                'checked_in_at' => $appointment->checked_in_at?->setTimezone($clinic->timezone)->format('H:i'),
                'notes' => $appointment->notes,
            ])
            ->values();

        return Inertia::render('doctor/today', [
            'activeClinic' => [
                'id' => $clinic->id,
                'name' => $clinic->name,
                'city' => $clinic->city,
                'organization_name' => $clinic->organization->name,
            ],
            'doctorProfile' => [
                'role' => $membership?->role->value,
                'role_label' => $membership?->role->label(),
                'commission_rate' => $membership?->commission_rate,
                'color_hex' => $membership !== null ? $membership->color_hex : '#0d9488',
                'can_view_all_schedules' => $membership?->hasPermission('view_all_schedules') ?? false,
                'can_view_all_patients' => $membership?->hasPermission('view_all_patients') ?? false,
            ],
            'doctorClinics' => $doctorClinics,
            'selectedDate' => $selectedDate->toDateString(),
            'todayDate' => $selectedDate->translatedFormat('l d F Y'),
            'appointments' => $appointments,
            'stats' => [
                'total' => $appointments->count(),
                'waiting_room' => $appointments->where('status', AppointmentStatus::WaitingRoom->value)->count(),
                'in_chair' => $appointments->where('status', AppointmentStatus::InChair->value)->count(),
                'completed' => $appointments->where('status', AppointmentStatus::Completed->value)->count(),
                'urgent' => $appointments->where('is_urgent', true)->count(),
            ],
        ]);
    }
}
