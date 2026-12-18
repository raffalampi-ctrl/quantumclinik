<?php

namespace App\Http\Controllers\Reception;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Scheduling\Enums\AppointmentSource;
use App\Domain\Scheduling\Enums\AppointmentStatus;
use App\Domain\Scheduling\Exceptions\SlotConflictException;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Scheduling\Models\Chair;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Scheduling\Services\AppointmentService;
use App\Domain\Tenancy\ClinicContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    public function store(
        Request $request,
        ClinicContext $clinicContext,
        AppointmentService $appointmentService,
    ): RedirectResponse {
        $clinic = $clinicContext->require();

        $validated = $request->validate([
            'patient_id' => ['nullable', 'integer'],
            'new_patient_first_name' => ['required_without:patient_id', 'nullable', 'string', 'max:120'],
            'new_patient_last_name' => ['required_without:patient_id', 'nullable', 'string', 'max:120'],
            'new_patient_phone' => ['nullable', 'string', 'max:32'],
            'doctor_id' => ['required', 'integer'],
            'chair_id' => ['required', 'integer'],
            'service_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date'],
            'is_urgent' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        if (! empty($validated['patient_id'])) {
            /** @var Patient $patient */
            $patient = Patient::query()->whereKey((int) $validated['patient_id'])->firstOrFail();
        } else {
            /** @var Patient $patient */
            $patient = Patient::query()->create([
                'clinic_id' => $clinic->id,
                'first_name' => (string) $validated['new_patient_first_name'],
                'last_name' => (string) $validated['new_patient_last_name'],
                'phone' => $validated['new_patient_phone'] ?? null,
                'preferred_doctor_id' => (int) $validated['doctor_id'],
            ]);
        }

        /** @var User $doctor */
        $doctor = User::query()->whereKey((int) $validated['doctor_id'])->firstOrFail();
        /** @var Chair $chair */
        $chair = Chair::query()->whereKey((int) $validated['chair_id'])->firstOrFail();
        /** @var Service $service */
        $service = Service::query()->whereKey((int) $validated['service_id'])->firstOrFail();

        try {
            $appointmentService->book(
                clinic: $clinic,
                patient: $patient,
                doctor: $doctor,
                chair: $chair,
                service: $service,
                startsAt: CarbonImmutable::parse((string) $validated['starts_at'], $clinic->timezone),
                source: AppointmentSource::Manual,
                isUrgent: (bool) ($validated['is_urgent'] ?? false),
                notes: $validated['notes'] ?? null,
                actor: $actor,
            );
        } catch (SlotConflictException $exception) {
            return back()->withErrors([
                'starts_at' => $exception->getMessage(),
            ]);
        }

        return back();
    }

    public function updateStatus(
        Request $request,
        Appointment $appointment,
        AppointmentService $appointmentService,
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::enum(AppointmentStatus::class)],
            'cancellation_reason' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $appointmentService->transitionStatus(
            appointment: $appointment,
            newStatus: AppointmentStatus::from((string) $validated['status']),
            reason: $validated['cancellation_reason'] ?? null,
            actor: $actor,
        );

        return back();
    }

    public function reschedule(
        Request $request,
        Appointment $appointment,
        ClinicContext $clinicContext,
        AppointmentService $appointmentService,
    ): RedirectResponse {
        $clinic = $clinicContext->require();

        $validated = $request->validate([
            'starts_at' => ['required', 'date'],
            'doctor_id' => ['nullable', 'integer'],
            'chair_id' => ['nullable', 'integer'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $appointmentService->reschedule(
                appointment: $appointment,
                newStartsAt: CarbonImmutable::parse((string) $validated['starts_at'], $clinic->timezone),
                newDoctorId: isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
                newChairId: isset($validated['chair_id']) ? (int) $validated['chair_id'] : null,
                actor: $actor,
            );
        } catch (SlotConflictException $exception) {
            return back()->withErrors([
                'starts_at' => $exception->getMessage(),
            ]);
        }

        return back();
    }
}
