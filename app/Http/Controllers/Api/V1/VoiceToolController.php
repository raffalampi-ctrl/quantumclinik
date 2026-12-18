<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Scheduling\Exceptions\SlotConflictException;
use App\Domain\Tenancy\ClinicContext;
use App\Domain\VoiceAI\Services\VoiceProviderManager;
use App\Domain\VoiceAI\Services\VoiceToolService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class VoiceToolController extends Controller
{
    public function lookupCaller(
        Request $request,
        ClinicContext $clinicContext,
        VoiceToolService $voiceToolService,
    ): JsonResponse {
        $validated = $request->validate([
            'caller_phone' => ['required', 'string', 'max:32'],
        ]);

        return response()->json(
            $voiceToolService->lookupCaller($clinicContext->require(), (string) $validated['caller_phone']),
        );
    }

    public function verifyPatient(
        Request $request,
        ClinicContext $clinicContext,
        VoiceToolService $voiceToolService,
    ): JsonResponse {
        $validated = $request->validate([
            'caller_phone' => ['required', 'string', 'max:32'],
            'last_name' => ['required', 'string', 'max:120'],
            'birth_date' => ['required', 'date_format:Y-m-d'],
        ]);

        return response()->json(
            $voiceToolService->verifyPatient(
                clinic: $clinicContext->require(),
                phone: (string) $validated['caller_phone'],
                lastName: (string) $validated['last_name'],
                birthDate: (string) $validated['birth_date'],
            ),
        );
    }

    public function availableSlots(
        Request $request,
        ClinicContext $clinicContext,
        VoiceToolService $voiceToolService,
    ): JsonResponse {
        $validated = $request->validate([
            'service_id' => ['required', 'integer'],
            'date' => ['required', 'date'],
            'days' => ['nullable', 'integer', 'min:1', 'max:14'],
            'preferred_doctor_id' => ['nullable', 'integer'],
            'is_urgent' => ['nullable', 'boolean'],
        ]);

        return response()->json(
            $voiceToolService->availableSlots(
                clinic: $clinicContext->require(),
                serviceId: (int) $validated['service_id'],
                date: (string) $validated['date'],
                days: isset($validated['days']) ? (int) $validated['days'] : 3,
                preferredDoctorId: isset($validated['preferred_doctor_id']) ? (int) $validated['preferred_doctor_id'] : null,
                isUrgent: (bool) ($validated['is_urgent'] ?? false),
            ),
        );
    }

    public function bookAppointment(
        Request $request,
        ClinicContext $clinicContext,
        VoiceToolService $voiceToolService,
    ): JsonResponse {
        $validated = $request->validate([
            'caller_phone' => ['required', 'string', 'max:32'],
            'service_id' => ['required', 'integer'],
            'doctor_id' => ['required', 'integer'],
            'chair_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date'],
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'is_urgent' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $result = $voiceToolService->bookAppointment(
                clinic: $clinicContext->require(),
                callerPhone: (string) $validated['caller_phone'],
                serviceId: (int) $validated['service_id'],
                doctorId: (int) $validated['doctor_id'],
                chairId: (int) $validated['chair_id'],
                startsAtIso: (string) $validated['starts_at'],
                firstName: $validated['first_name'] ?? null,
                lastName: $validated['last_name'] ?? null,
                isUrgent: (bool) ($validated['is_urgent'] ?? false),
                notes: $validated['notes'] ?? null,
            );
        } catch (SlotConflictException $exception) {
            return response()->json([
                'booked' => false,
                'conflict' => true,
                'message' => $exception->getMessage(),
            ], 409);
        }

        return response()->json($result, 201);
    }

    public function rescheduleAppointment(
        Request $request,
        ClinicContext $clinicContext,
        VoiceToolService $voiceToolService,
    ): JsonResponse {
        $validated = $request->validate([
            'appointment_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date'],
            'doctor_id' => ['nullable', 'integer'],
            'chair_id' => ['nullable', 'integer'],
        ]);

        try {
            $result = $voiceToolService->rescheduleAppointment(
                clinic: $clinicContext->require(),
                appointmentId: (int) $validated['appointment_id'],
                newStartsAtIso: (string) $validated['starts_at'],
                newDoctorId: isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
                newChairId: isset($validated['chair_id']) ? (int) $validated['chair_id'] : null,
            );
        } catch (SlotConflictException $exception) {
            return response()->json([
                'rescheduled' => false,
                'conflict' => true,
                'message' => $exception->getMessage(),
            ], 409);
        }

        return response()->json($result);
    }

    public function cancelAppointment(
        Request $request,
        ClinicContext $clinicContext,
        VoiceToolService $voiceToolService,
    ): JsonResponse {
        $validated = $request->validate([
            'appointment_id' => ['required', 'integer'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json(
            $voiceToolService->cancelAppointment(
                clinic: $clinicContext->require(),
                appointmentId: (int) $validated['appointment_id'],
                reason: $validated['reason'] ?? null,
            ),
        );
    }

    public function escalate(
        Request $request,
        ClinicContext $clinicContext,
        VoiceToolService $voiceToolService,
    ): JsonResponse {
        $validated = $request->validate([
            'caller_phone' => ['required', 'string', 'max:32'],
            'reason' => ['required', 'string', 'max:500'],
            'triage_level' => ['nullable', 'in:routine,urgent,emergency'],
            'external_call_id' => ['nullable', 'string', 'max:120'],
        ]);

        return response()->json(
            $voiceToolService->escalateCall(
                clinic: $clinicContext->require(),
                callerPhone: (string) $validated['caller_phone'],
                reason: (string) $validated['reason'],
                triageLevel: (string) ($validated['triage_level'] ?? 'urgent'),
                externalCallId: $validated['external_call_id'] ?? null,
            ),
        );
    }

    public function postCallWebhook(
        Request $request,
        string $provider,
        VoiceProviderManager $providerManager,
        VoiceToolService $voiceToolService,
    ): JsonResponse {
        try {
            $adapter = $providerManager->resolve($provider);
        } catch (InvalidArgumentException) {
            abort(404, 'Provider Voice AI non riconosciuto.');
        }

        if (! $adapter->verifyWebhookSignature($request)) {
            abort(401, 'Firma webhook Voice AI non valida.');
        }

        $payload = $adapter->parsePostCallWebhook($request);
        $voiceCall = $voiceToolService->ingestPostCallWebhook($payload);

        return response()->json([
            'received' => true,
            'voice_call_id' => $voiceCall->id,
            'clinic_id' => $voiceCall->clinic_id,
            'billable_seconds' => $voiceCall->duration_seconds,
        ]);
    }
}
