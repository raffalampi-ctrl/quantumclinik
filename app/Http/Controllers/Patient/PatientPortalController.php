<?php

namespace App\Http\Controllers\Patient;

use App\Domain\Clinical\Models\DigitalConsent;
use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Models\Payment;
use App\Domain\Clinical\Models\Prescription;
use App\Domain\Clinical\Models\TreatmentPlan;
use App\Domain\Clinical\Models\TreatmentPlanItem;
use App\Domain\Finance\Services\ClinicStripeConnectService;
use App\Domain\Growth\Models\Installment;
use App\Domain\Growth\Models\InstallmentPlan;
use App\Domain\Messaging\Models\SecureMessage;
use App\Domain\Messaging\Services\PatientMessagingService;
use App\Domain\Scheduling\Data\AvailableSlot;
use App\Domain\Scheduling\Enums\AppointmentSource;
use App\Domain\Scheduling\Enums\AppointmentStatus;
use App\Domain\Scheduling\Exceptions\SlotConflictException;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Scheduling\Models\Chair;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Scheduling\Services\AppointmentService;
use App\Domain\Scheduling\Services\SlotEngine;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class PatientPortalController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var Patient $patient */
        $patient = $request->attributes->get('portal_patient');
        $clinic = $patient->clinic;
        $tz = $clinic->timezone;
        $now = CarbonImmutable::now($tz);

        $appointments = Appointment::query()
            ->withoutGlobalScope('clinic')
            ->with(['doctor:id,name', 'service:id,name,duration_minutes,color_hex'])
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->orderByDesc('starts_at')
            ->limit(60)
            ->get()
            ->map(static function (Appointment $a) use ($tz, $now): array {
                $startLocal = CarbonImmutable::instance($a->starts_at)->setTimezone($tz);
                $endLocal = CarbonImmutable::instance($a->ends_at)->setTimezone($tz);
                $isActiveStatus = in_array($a->status, [
                    AppointmentStatus::Scheduled,
                    AppointmentStatus::Confirmed,
                ], true);
                $isUpcoming = $isActiveStatus && $startLocal->isFuture();

                return [
                    'id' => $a->id,
                    'starts_at' => $startLocal->toIso8601String(),
                    'ends_at' => $endLocal->toIso8601String(),
                    'date_iso' => $startLocal->toDateString(),
                    'time_label' => $startLocal->format('H:i'),
                    'duration_minutes' => (int) $startLocal->diffInMinutes($endLocal),
                    'service_id' => $a->service_id,
                    'service_name' => $a->service->name,
                    'service_color' => $a->service->color_hex,
                    'doctor_id' => $a->doctor_id,
                    'doctor_name' => $a->doctor->name,
                    'status' => $a->status->value,
                    'status_label' => $a->status->label(),
                    'source_label' => $a->source->label(),
                    'is_urgent' => $a->is_urgent,
                    'notes' => $a->notes,
                    'is_upcoming' => $isUpcoming,
                    'can_modify' => $isUpcoming && $startLocal->greaterThan($now->addHours(2)),
                ];
            })
            ->values();

        $bookableServices = Service::query()
            ->withoutGlobalScope('clinic')
            ->with(['doctors:id,name'])
            ->where('clinic_id', $clinic->id)
            ->where('is_active', true)
            ->whereHas('doctors', static fn ($q) => $q->where('doctor_service.clinic_id', $clinic->id))
            ->whereHas('chairs', static fn ($q) => $q->where('chair_service.clinic_id', $clinic->id)->where('chairs.is_active', true))
            ->orderBy('name')
            ->get()
            ->map(static fn (Service $service): array => [
                'id' => $service->id,
                'name' => $service->name,
                'duration_minutes' => $service->duration_minutes,
                'default_price_cents' => $service->default_price_cents,
                'is_emergency_eligible' => $service->is_emergency_eligible,
                'color_hex' => $service->color_hex,
                'doctors' => $service->doctors->map(static fn (User $doc): array => [
                    'id' => $doc->id,
                    'name' => $doc->name,
                ])->values()->all(),
            ])
            ->values();

        $treatmentPlans = TreatmentPlan::query()
            ->withoutGlobalScope('clinic')
            ->with(['doctor:id,name', 'items' => static fn ($q) => $q->withoutGlobalScope('clinic')])
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->latest('created_at')
            ->get()
            ->map(static fn (TreatmentPlan $plan): array => [
                'id' => $plan->id,
                'title' => $plan->title,
                'status' => $plan->status,
                'doctor_name' => $plan->doctor !== null ? $plan->doctor->name : null,
                'total_cents' => (int) $plan->items->where('status', '!=', 'cancelled')->sum('price_cents'),
                'items' => $plan->items->map(static fn (TreatmentPlanItem $item): array => [
                    'id' => $item->id,
                    'tooth_fdi' => $item->tooth_fdi,
                    'title' => $item->title,
                    'price_cents' => $item->price_cents,
                    'status' => $item->status,
                ])->values()->all(),
            ])
            ->values();

        $payments = Payment::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->latest('paid_at')
            ->get()
            ->map(static fn (Payment $p): array => [
                'id' => $p->id,
                'amount_cents' => $p->amount_cents,
                'method' => $p->method,
                'method_label' => $p->methodLabel(),
                'is_traceable' => $p->is_traceable,
                'sts_status' => $p->sts_status,
                'reconciliation_status' => $p->reconciliation_status,
                'paid_at' => $p->paid_at->setTimezone($tz)->toIso8601String(),
                'receipt_reference' => $p->receipt_reference,
                'notes' => $p->notes,
            ])
            ->values();

        $totalPlannedCents = (int) $treatmentPlans->sum('total_cents');
        $totalPaidCents = (int) $payments->sum('amount_cents');
        $deductiblePaidCents = (int) $payments->where('is_traceable', true)->sum('amount_cents');

        $checkInUrl = URL::temporarySignedRoute(
            'patient.checkin.show',
            now()->addDays(7),
            ['patient' => $patient->id],
        );

        // Prossimo giorno lavorativo utile (salta domenica)
        $defaultDate = $now->addDay();
        if ($defaultDate->isSunday()) {
            $defaultDate = $defaultDate->addDay();
        }

        $digitalConsents = DigitalConsent::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->latest('id')
            ->get()
            ->map(static fn (DigitalConsent $c): array => [
                'id' => $c->id,
                'title' => $c->title,
                'body_text' => $c->body_text,
                'status' => $c->status,
                'signed_at' => $c->signed_at?->format('d/m/Y H:i'),
            ])
            ->values();

        $prescriptions = Prescription::query()
            ->withoutGlobalScope('clinic')
            ->with('doctor:id,name')
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->latest('issued_at')
            ->get()
            ->map(static fn (Prescription $p): array => [
                'id' => $p->id,
                'title' => $p->title,
                'doctor_name' => $p->doctor !== null ? $p->doctor->name : 'Odontoiatra',
                'medications' => $p->medications,
                'post_op_instructions' => $p->post_op_instructions,
                'issued_at' => $p->issued_at->format('d/m/Y'),
            ])
            ->values();

        $installmentPlans = InstallmentPlan::query()
            ->withoutGlobalScope('clinic')
            ->with(['installments' => static fn ($q) => $q->withoutGlobalScope('clinic')->orderBy('number')])
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->latest('id')
            ->get()
            ->map(static fn (InstallmentPlan $plan): array => [
                'id' => $plan->id,
                'title' => $plan->title,
                'total_cents' => $plan->total_cents,
                'status' => $plan->status,
                'installments' => $plan->installments->map(static fn (Installment $inst): array => [
                    'id' => $inst->id,
                    'number' => $inst->number,
                    'amount_cents' => $inst->amount_cents,
                    'due_date' => $inst->due_date->format('d/m/Y'),
                    'status' => $inst->status,
                ])->values()->all(),
            ])
            ->values();

        $secureMessages = SecureMessage::query()
            ->where('clinic_id', $clinic->id)
            ->where('thread_type', 'patient')
            ->where('patient_id', $patient->id)
            ->orderBy('created_at')
            ->limit(30)
            ->get()
            ->map(static fn (SecureMessage $m): array => [
                'id' => $m->id,
                'sender_type' => $m->sender_type,
                'sender_name' => $m->sender_name,
                'body' => $m->body,
                'created_at' => $m->created_at?->format('d/m H:i'),
            ])
            ->values();

        return Inertia::render('patient/portal', [
            'clinic' => [
                'name' => $clinic->name,
                'city' => $clinic->city,
                'phone_landline' => $clinic->phone_landline,
                'iban' => $clinic->iban,
                'logo_url' => $clinic->logoUrl(),
                'stripe_connect_enabled' => $clinic->stripe_connect_enabled,
            ],
            'patient' => [
                'id' => $patient->id,
                'first_name' => $patient->first_name,
                'full_name' => $patient->full_name,
                'fiscal_code' => $patient->fiscal_code,
                'email' => $patient->email,
                'sts_opposition' => $patient->sts_opposition,
                'privacy_accepted' => $patient->privacy_accepted_at !== null,
            ],
            'summary' => [
                'total_planned_cents' => $totalPlannedCents,
                'total_paid_cents' => $totalPaidCents,
                'balance_due_cents' => max(0, $totalPlannedCents - $totalPaidCents),
                'deductible_730_cents' => $deductiblePaidCents,
            ],
            'defaultBookingDate' => $defaultDate->toDateString(),
            'bookableServices' => $bookableServices,
            'appointments' => $appointments,
            'treatmentPlans' => $treatmentPlans,
            'payments' => $payments,
            'digitalConsents' => $digitalConsents,
            'prescriptions' => $prescriptions,
            'installmentPlans' => $installmentPlans,
            'secureMessages' => $secureMessages,
            'checkInUrl' => $checkInUrl,
        ]);
    }

    public function availableSlots(Request $request, SlotEngine $slotEngine): JsonResponse
    {
        /** @var Patient $patient */
        $patient = $request->attributes->get('portal_patient');
        $clinic = $patient->clinic;
        $tz = $clinic->timezone;

        $validated = $request->validate([
            'service_id' => ['required', 'integer'],
            'date' => ['required', 'date'],
            'days' => ['nullable', 'integer', 'min:1', 'max:7'],
            'doctor_id' => ['nullable', 'integer'],
            'is_urgent' => ['nullable', 'boolean'],
        ]);

        /** @var Service $service */
        $service = Service::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('is_active', true)
            ->findOrFail((int) $validated['service_id']);

        $fromDate = CarbonImmutable::parse((string) $validated['date'], $tz)->startOfDay();
        $days = (int) ($validated['days'] ?? 1);
        $toDate = $fromDate->addDays($days - 1)->endOfDay();

        $doctorId = isset($validated['doctor_id'])
            ? (int) $validated['doctor_id']
            : null;

        $slots = $slotEngine->findAvailableSlots(
            clinic: $clinic,
            service: $service,
            fromDate: $fromDate,
            toDate: $toDate,
            preferredDoctorId: $doctorId,
            isUrgent: (bool) ($validated['is_urgent'] ?? false),
            stepMinutes: 30,
            limit: 36,
        );

        return response()->json([
            'slots' => array_map(static fn (AvailableSlot $slot): array => [
                'starts_at' => $slot->startsAt->toIso8601String(),
                'ends_at' => $slot->endsAt->toIso8601String(),
                'date_iso' => $slot->startsAt->toDateString(),
                'date_label' => $slot->startsAt->format('d/m/Y'),
                'time_label' => $slot->startsAt->format('H:i'),
                'doctor_id' => $slot->doctorId,
                'doctor_name' => $slot->doctorName,
                'chair_id' => $slot->chairId,
                'chair_name' => $slot->chairName,
                'is_emergency_slot' => $slot->isEmergencyBuffer,
            ], $slots),
        ]);
    }

    public function bookAppointment(
        Request $request,
        AppointmentService $appointmentService,
        PatientMessagingService $messagingService,
    ): RedirectResponse {
        /** @var Patient $patient */
        $patient = $request->attributes->get('portal_patient');
        $clinic = $patient->clinic;

        $validated = $request->validate([
            'service_id' => ['required', 'integer'],
            'doctor_id' => ['required', 'integer'],
            'chair_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date', 'after:now'],
            'is_urgent' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var Service $service */
        $service = Service::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('is_active', true)
            ->findOrFail((int) $validated['service_id']);

        /** @var Chair $chair */
        $chair = Chair::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('is_active', true)
            ->findOrFail((int) $validated['chair_id']);

        /** @var User $doctor */
        $doctor = User::query()->findOrFail((int) $validated['doctor_id']);

        $startsAt = CarbonImmutable::parse((string) $validated['starts_at'], $clinic->timezone);

        try {
            $appointment = $appointmentService->book(
                clinic: $clinic,
                patient: $patient,
                doctor: $doctor,
                chair: $chair,
                service: $service,
                startsAt: $startsAt,
                source: AppointmentSource::Portal,
                isUrgent: (bool) ($validated['is_urgent'] ?? false),
                notes: isset($validated['notes']) && trim((string) $validated['notes']) !== ''
                    ? trim((string) $validated['notes'])
                    : null,
            );
        } catch (SlotConflictException $exception) {
            return back()->withErrors([
                'starts_at' => $exception->getMessage().' Scegli un altro orario disponibile.',
            ]);
        }

        $messagingService->sendBookingConfirmation($clinic, $appointment);

        return back()->with('status', 'Visita prenotata con successo! Ti abbiamo inviato il riepilogo.');
    }

    public function rescheduleAppointment(
        Request $request,
        int $appointment,
        AppointmentService $appointmentService,
    ): RedirectResponse {
        /** @var Patient $patient */
        $patient = $request->attributes->get('portal_patient');
        $clinic = $patient->clinic;

        /** @var Appointment $record */
        $record = Appointment::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->findOrFail($appointment);

        if (! in_array($record->status, [AppointmentStatus::Scheduled, AppointmentStatus::Confirmed], true)
            || $record->starts_at->lessThanOrEqualTo(now()->addHours(2))) {
            return back()->withErrors([
                'starts_at' => 'Questo appuntamento non può più essere spostato online (contatta la segreteria).',
            ]);
        }

        $validated = $request->validate([
            'starts_at' => ['required', 'date', 'after:now'],
            'doctor_id' => ['required', 'integer'],
            'chair_id' => ['required', 'integer'],
        ]);

        // Verifica che dottore e poltrona appartengano alla stessa clinica
        $chair = Chair::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('is_active', true)
            ->findOrFail((int) $validated['chair_id']);

        $doctor = User::query()->findOrFail((int) $validated['doctor_id']);
        abort_unless($doctor->belongsToClinic($clinic), 403);

        $newStart = CarbonImmutable::parse((string) $validated['starts_at'], $clinic->timezone);

        try {
            $appointmentService->reschedule(
                appointment: $record,
                newStartsAt: $newStart,
                newDoctorId: $doctor->id,
                newChairId: $chair->id,
            );
        } catch (SlotConflictException $exception) {
            return back()->withErrors([
                'starts_at' => $exception->getMessage().' Scegli un altro orario disponibile.',
            ]);
        }

        return back()->with('status', 'Appuntamento spostato al nuovo orario selezionato.');
    }

    public function cancelAppointment(
        Request $request,
        int $appointment,
        AppointmentService $appointmentService,
        PatientMessagingService $messagingService,
    ): RedirectResponse {
        /** @var Patient $patient */
        $patient = $request->attributes->get('portal_patient');
        $clinic = $patient->clinic;

        /** @var Appointment $record */
        $record = Appointment::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->findOrFail($appointment);

        if (! in_array($record->status, [AppointmentStatus::Scheduled, AppointmentStatus::Confirmed], true)
            || $record->starts_at->lessThanOrEqualTo(now()->addHours(2))) {
            return back()->withErrors([
                'appointment' => 'La disdetta online è consentita fino a 2 ore prima della visita. Chiama la segreteria.',
            ]);
        }

        $candidates = $appointmentService->transitionStatus(
            appointment: $record,
            newStatus: AppointmentStatus::Cancelled,
            reason: 'Disdetta self-service dal Portale Paziente',
        );

        $firstCandidate = $candidates->first();
        if ($firstCandidate !== null) {
            $messagingService->sendWaitlistSlotOffer($clinic, $firstCandidate, $record);
        }

        return back()->with('status', 'Appuntamento disdetto. Lo slot è stato liberato.');
    }

    public function payOnline(
        Request $request,
        ClinicStripeConnectService $stripeConnectService,
    ): RedirectResponse {
        /** @var Patient $patient */
        $patient = $request->attributes->get('portal_patient');
        $clinic = $patient->clinic;

        if (! $clinic->stripe_connect_enabled) {
            return back()->withErrors([
                'amount_eur' => 'I pagamenti online Stripe Connect non sono ancora attivi per questa clinica.',
            ]);
        }

        $validated = $request->validate([
            'amount_eur' => ['required', 'numeric', 'min:1', 'max:50000'],
            'treatment_plan_id' => ['nullable', 'integer'],
            'card_last4' => ['nullable', 'regex:/^\d{4}$/'],
        ]);

        $plan = null;
        if (! empty($validated['treatment_plan_id'])) {
            $plan = TreatmentPlan::query()
                ->withoutGlobalScope('clinic')
                ->where('clinic_id', $clinic->id)
                ->where('patient_id', $patient->id)
                ->find((int) $validated['treatment_plan_id']);
        }

        $stripeConnectService->chargePatientDirectlyToClinic(
            clinic: $clinic,
            patient: $patient,
            amountCents: (int) round(((float) $validated['amount_eur']) * 100),
            treatmentPlan: $plan,
            cardLast4: (string) ($validated['card_last4'] ?? '4242'),
        );

        return back();
    }

    public function toggleStsOpposition(Request $request): RedirectResponse
    {
        /** @var Patient $patient */
        $patient = $request->attributes->get('portal_patient');
        $patient->forceFill(['sts_opposition' => ! $patient->sts_opposition])->save();

        return back();
    }

    public function receipt(Request $request, int $payment): Response
    {
        /** @var Patient $patient */
        $patient = $request->attributes->get('portal_patient');
        $clinic = $patient->clinic;
        $clinic->loadMissing('organization');

        /** @var Payment $record */
        $record = Payment::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->findOrFail($payment);

        return Inertia::render('patient/receipt', [
            'clinic' => [
                'name' => $clinic->name,
                'organization_name' => $clinic->organization->name,
                'vat_number' => $clinic->organization->vat_number,
                'address' => $clinic->address,
                'city' => $clinic->city,
                'postal_code' => $clinic->postal_code,
                'logo_url' => $clinic->logoUrl(),
            ],
            'patient' => [
                'full_name' => $patient->full_name,
                'fiscal_code' => $patient->fiscal_code,
                'address' => $patient->address,
                'sts_opposition' => $patient->sts_opposition,
            ],
            'payment' => [
                'id' => $record->id,
                'receipt_reference' => $record->receipt_reference ?? ('RIC-'.$record->id),
                'amount_cents' => $record->amount_cents,
                'method_label' => $record->methodLabel(),
                'is_traceable' => $record->is_traceable,
                'sts_status' => $record->sts_status,
                'reconciliation_status' => $record->reconciliation_status,
                'paid_at' => $record->paid_at->setTimezone($clinic->timezone)->format('d/m/Y H:i'),
                'notes' => $record->notes,
            ],
        ]);
    }

    public function signConsent(Request $request, int $consent): RedirectResponse
    {
        /** @var Patient $patient */
        $patient = $request->attributes->get('portal_patient');
        $clinic = $patient->clinic;

        $validated = $request->validate([
            'signature_data' => ['required', 'string'],
        ]);

        abort_unless(str_starts_with((string) $validated['signature_data'], 'data:image/'), 422);

        /** @var DigitalConsent $record */
        $record = DigitalConsent::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->findOrFail($consent);

        $signedAt = now();
        $hash = hash('sha256', $clinic->id.'|'.$patient->id.'|'.$record->title.'|'.$record->body_text.'|'.$signedAt->toIso8601String());

        $record->update([
            'status' => 'signed',
            'signer_name' => $patient->full_name,
            'signature_data' => (string) $validated['signature_data'],
            'signed_at' => $signedAt,
            'signed_ip' => $request->ip(),
            'document_hash' => $hash,
        ]);

        if ($record->treatment_plan_id !== null) {
            TreatmentPlan::query()
                ->withoutGlobalScope('clinic')
                ->whereKey($record->treatment_plan_id)
                ->update(['status' => 'accepted']);
        }

        return back()->with('status', 'Consenso firmato digitalmente con successo.');
    }

    public function payInstallment(Request $request, int $installment): RedirectResponse
    {
        /** @var Patient $patient */
        $patient = $request->attributes->get('portal_patient');
        $clinic = $patient->clinic;

        /** @var Installment $record */
        $record = Installment::query()
            ->withoutGlobalScope('clinic')
            ->with(['plan' => static fn ($q) => $q->withoutGlobalScope('clinic')])
            ->where('clinic_id', $clinic->id)
            ->findOrFail($installment);

        abort_unless($record->plan->patient_id === $patient->id, 404);

        if ($record->status === 'paid') {
            return back()->with('status', 'Questa rata risulta già pagata.');
        }

        $payment = Payment::query()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'treatment_plan_id' => $record->plan->treatment_plan_id,
            'amount_cents' => $record->amount_cents,
            'method' => 'stripe_online',
            'is_traceable' => true,
            'sts_status' => 'pending',
            'reconciliation_status' => 'reconciled',
            'reconciled_at' => now(),
            'paid_at' => now(),
            'receipt_reference' => 'RATA-ONL-'.now()->format('Y').'-'.$record->id,
            'notes' => "Rata #{$record->number} pagata dal Portale Paziente · {$record->plan->title}",
        ]);

        $record->update([
            'status' => 'paid',
            'paid_at' => now(),
            'payment_id' => $payment->id,
        ]);

        $remaining = Installment::query()
            ->withoutGlobalScope('clinic')
            ->where('installment_plan_id', $record->installment_plan_id)
            ->where('status', '!=', 'paid')
            ->count();

        if ($remaining === 0) {
            $record->plan->update(['status' => 'completed']);
        }

        return back()->with('status', "Rata #{$record->number} saldata online con successo!");
    }

    public function printPrescription(Request $request, int $prescription): HttpResponse
    {
        /** @var Patient $patient */
        $patient = $request->attributes->get('portal_patient');
        $clinic = $patient->clinic;

        /** @var Prescription $record */
        $record = Prescription::query()
            ->withoutGlobalScope('clinic')
            ->with(['patient' => static fn ($q) => $q->withoutGlobalScope('clinic'), 'doctor:id,name'])
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->findOrFail($prescription);

        return response(
            view('pdf.prescription-document', ['prescription' => $record, 'clinic' => $clinic])->render(),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8'],
        );
    }

    public function sendMessage(Request $request): RedirectResponse
    {
        /** @var Patient $patient */
        $patient = $request->attributes->get('portal_patient');
        $clinic = $patient->clinic;

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1500'],
        ]);

        SecureMessage::query()->create([
            'clinic_id' => $clinic->id,
            'thread_type' => 'patient',
            'patient_id' => $patient->id,
            'sender_type' => 'patient',
            'sender_name' => $patient->full_name,
            'body' => (string) $validated['body'],
        ]);

        return back()->with('status', 'Messaggio cifrato inviato allo studio.');
    }
}
