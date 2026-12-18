<?php

namespace App\Http\Controllers\Reception;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Scheduling\Enums\AppointmentStatus;
use App\Domain\Scheduling\Enums\ScheduleExceptionType;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Scheduling\Models\Chair;
use App\Domain\Scheduling\Models\ScheduleException;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Scheduling\Models\WaitlistEntry;
use App\Domain\Scheduling\Services\SlotEngine;
use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Enums\ClinicPermission;
use App\Domain\Tenancy\Models\ClinicMembership;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AgendaController extends Controller
{
    public function index(Request $request, ClinicContext $clinicContext): Response
    {
        $clinic = $clinicContext->require();
        $membership = $clinicContext->membership();

        /** @var User $user */
        $user = $request->user();
        $canViewAllSchedules = $membership?->hasPermission(ClinicPermission::ViewAllSchedules) ?? false;

        $dateParam = $request->string('date')->toString();
        $selectedDate = $dateParam !== ''
            ? CarbonImmutable::parse($dateParam, $clinic->timezone)->startOfDay()
            : CarbonImmutable::now($clinic->timezone)->startOfDay();

        $dayStart = $selectedDate->startOfDay();
        $dayEnd = $selectedDate->endOfDay();

        $doctors = ClinicMembership::query()
            ->with('user:id,name,email')
            ->where('clinic_id', $clinic->id)
            ->where('is_active', true)
            ->whereIn('role', ['owner', 'doctor', 'hygienist'])
            ->when(! $canViewAllSchedules, static fn ($q) => $q->where('user_id', $user->id))
            ->orderBy('id')
            ->get()
            ->map(static fn (ClinicMembership $item): array => [
                'id' => $item->user_id,
                'name' => $item->user->name,
                'role_label' => $item->role->label(),
                'color_hex' => $item->color_hex,
            ])
            ->values();

        $chairs = Chair::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (Chair $chair): array => [
                'id' => $chair->id,
                'name' => $chair->name,
                'category' => $chair->category,
                'color_hex' => $chair->color_hex,
            ])
            ->values();

        $services = Service::query()
            ->with(['doctors:id', 'chairs:id'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(static fn (Service $service): array => [
                'id' => $service->id,
                'name' => $service->name,
                'code' => $service->code,
                'duration_minutes' => $service->duration_minutes,
                'buffer_minutes' => $service->buffer_minutes,
                'default_price_cents' => $service->default_price_cents,
                'is_emergency_eligible' => $service->is_emergency_eligible,
                'color_hex' => $service->color_hex,
                'doctor_ids' => $service->doctors->pluck('id')->values()->all(),
                'chair_ids' => $service->chairs->pluck('id')->values()->all(),
            ])
            ->values();

        $appointments = Appointment::query()
            ->with([
                'patient:id,first_name,last_name,phone',
                'patient.activeMedicalAlerts:id,patient_id,severity,label',
                'doctor:id,name',
                'chair:id,name,color_hex',
                'service:id,name,color_hex,duration_minutes',
            ])
            ->where('starts_at', '<', $dayEnd)
            ->where('ends_at', '>', $dayStart)
            ->when(! $canViewAllSchedules, static fn ($q) => $q->where('doctor_id', $user->id))
            ->orderBy('starts_at')
            ->get()
            ->map(static fn (Appointment $appointment): array => [
                'id' => $appointment->id,
                'patient_id' => $appointment->patient_id,
                'patient_name' => $appointment->patient->full_name,
                'patient_phone' => $appointment->patient->phone,
                'medical_alerts' => $appointment->patient->activeMedicalAlerts
                    ->map(static fn ($a): array => ['id' => $a->id, 'severity' => $a->severity, 'label' => $a->label])
                    ->values()
                    ->all(),
                'doctor_id' => $appointment->doctor_id,
                'doctor_name' => $appointment->doctor->name,
                'chair_id' => $appointment->chair_id,
                'chair_name' => $appointment->chair->name,
                'service_id' => $appointment->service_id,
                'service_name' => $appointment->service->name,
                'service_color' => $appointment->service->color_hex,
                'starts_at' => $appointment->starts_at->setTimezone($clinic->timezone)->toIso8601String(),
                'ends_at' => $appointment->ends_at->setTimezone($clinic->timezone)->toIso8601String(),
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

        $emergencyBuffers = ScheduleException::query()
            ->where('type', ScheduleExceptionType::EmergencyBuffer)
            ->where('starts_at', '<', $dayEnd)
            ->where('ends_at', '>', $dayStart)
            ->orderBy('starts_at')
            ->get()
            ->map(static fn (ScheduleException $exception): array => [
                'id' => $exception->id,
                'doctor_id' => $exception->user_id,
                'chair_id' => $exception->chair_id,
                'start_time' => $exception->starts_at->setTimezone($clinic->timezone)->format('H:i'),
                'end_time' => $exception->ends_at->setTimezone($clinic->timezone)->format('H:i'),
                'reason' => $exception->reason,
            ])
            ->values();

        $patients = Patient::query()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(200)
            ->get(['id', 'first_name', 'last_name', 'phone', 'preferred_doctor_id'])
            ->map(static fn (Patient $patient): array => [
                'id' => $patient->id,
                'full_name' => $patient->full_name,
                'phone' => $patient->phone,
                'preferred_doctor_id' => $patient->preferred_doctor_id,
            ])
            ->values();

        $waitlist = WaitlistEntry::query()
            ->with(['patient:id,first_name,last_name,phone', 'service:id,name', 'preferredDoctor:id,name'])
            ->where('status', 'waiting')
            ->orderByDesc('is_urgent')
            ->orderBy('created_at')
            ->limit(20)
            ->get()
            ->map(static fn (WaitlistEntry $entry): array => [
                'id' => $entry->id,
                'patient_id' => $entry->patient_id,
                'patient_name' => $entry->patient->full_name,
                'patient_phone' => $entry->patient->phone,
                'service_id' => $entry->service_id,
                'service_name' => $entry->service->name,
                'preferred_doctor_name' => $entry->preferredDoctor !== null ? $entry->preferredDoctor->name : null,
                'preferred_time_window' => $entry->preferred_time_window,
                'is_urgent' => $entry->is_urgent,
                'notes' => $entry->notes,
            ])
            ->values();

        return Inertia::render('reception/agenda', [
            'selectedDate' => $selectedDate->toDateString(),
            'selectedDateLabel' => $selectedDate->translatedFormat('l d F Y'),
            'viewMode' => $request->string('view', 'doctor')->toString() === 'chair' ? 'chair' : 'doctor',
            'doctors' => $doctors,
            'chairs' => $chairs,
            'services' => $services,
            'patients' => $patients,
            'appointments' => $appointments,
            'emergencyBuffers' => $emergencyBuffers,
            'waitlist' => $waitlist,
            'statuses' => collect(AppointmentStatus::cases())->map(static fn (AppointmentStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ])->values(),
        ]);
    }

    public function availableSlots(Request $request, ClinicContext $clinicContext, SlotEngine $slotEngine): JsonResponse
    {
        $validated = $request->validate([
            'service_id' => ['required', 'integer'],
            'date' => ['required', 'date'],
            'days' => ['nullable', 'integer', 'min:1', 'max:14'],
            'doctor_id' => ['nullable', 'integer'],
            'is_urgent' => ['nullable', 'boolean'],
        ]);

        $clinic = $clinicContext->require();
        /** @var Service $service */
        $service = Service::query()->whereKey((int) $validated['service_id'])->firstOrFail();

        $fromDate = CarbonImmutable::parse((string) $validated['date'], $clinic->timezone)->startOfDay();
        $days = isset($validated['days']) ? (int) $validated['days'] : 1;
        $toDate = $fromDate->addDays(max(0, $days - 1))->endOfDay();

        $slots = $slotEngine->findAvailableSlots(
            clinic: $clinic,
            service: $service,
            fromDate: $fromDate,
            toDate: $toDate,
            preferredDoctorId: isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
            isUrgent: (bool) ($validated['is_urgent'] ?? false),
            limit: 30,
        );

        return response()->json([
            'slots' => array_map(static fn ($slot): array => $slot->toArray(), $slots),
        ]);
    }
}
