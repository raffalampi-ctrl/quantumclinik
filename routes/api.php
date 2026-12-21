<?php

use App\Domain\Scheduling\Models\Service;
use App\Domain\Scheduling\Services\SlotEngine;
use App\Domain\Tenancy\ClinicContext;
use App\Http\Controllers\Api\V1\VoiceToolController;
use App\Http\Controllers\Doctor\VoiceCommandController;
use App\Http\Controllers\Reception\FatturaQuantumController;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
        'timestamp' => now()->toIso8601String(),
    ]))->name('api.v1.health');

    // Voice AI Tools (Retell / Vapi / ElevenLabs / Mock) — autenticazione per sede via X-Voice-Secret + X-Clinic-Id
    Route::prefix('voice')->middleware(['throttle:120,1', 'voice.tool'])->group(function (): void {
        Route::post('/lookup-caller', [VoiceToolController::class, 'lookupCaller'])
            ->name('api.v1.voice.lookup-caller');
        Route::post('/verify-patient', [VoiceToolController::class, 'verifyPatient'])
            ->name('api.v1.voice.verify-patient');
        Route::post('/available-slots', [VoiceToolController::class, 'availableSlots'])
            ->name('api.v1.voice.available-slots');
        Route::post('/appointments', [VoiceToolController::class, 'bookAppointment'])
            ->name('api.v1.voice.appointments.book');
        Route::post('/appointments/reschedule', [VoiceToolController::class, 'rescheduleAppointment'])
            ->name('api.v1.voice.appointments.reschedule');
        Route::post('/appointments/cancel', [VoiceToolController::class, 'cancelAppointment'])
            ->name('api.v1.voice.appointments.cancel');
        Route::post('/escalate', [VoiceToolController::class, 'escalate'])
            ->name('api.v1.voice.escalate');
    });

    // Post-Call Webhook (verifica firma HMAC specifica del provider)
    Route::post('/voice/webhooks/{provider}', [VoiceToolController::class, 'postCallWebhook'])
        ->middleware('throttle:120,1')
        ->name('api.v1.voice.webhook');

    // RL Quantum Bridge Webhook (FatturaQuantum -> QuantumClinik, firma HMAC-SHA256)
    Route::post('/integrations/fatturaquantum/webhook/{clinic}', [FatturaQuantumController::class, 'webhook'])
        ->middleware('throttle:120,1')
        ->name('api.v1.integrations.fatturaquantum.webhook');

    Route::middleware(['auth:sanctum', 'clinic.resolve', 'clinic.active'])->group(function (): void {
        Route::get('/clinic', function (Request $request, ClinicContext $clinicContext) {
            $clinic = $clinicContext->require();
            $membership = $clinicContext->membership();

            return response()->json([
                'user_id' => $request->user()?->id,
                'clinic' => [
                    'id' => $clinic->id,
                    'name' => $clinic->name,
                    'slug' => $clinic->slug,
                    'timezone' => $clinic->timezone,
                ],
                'role' => $membership?->role->value,
                'permissions' => $membership?->resolvedPermissions() ?? [],
            ]);
        })->name('api.v1.clinic');

        Route::get('/scheduling/available-slots', function (
            Request $request,
            ClinicContext $clinicContext,
            SlotEngine $slotEngine,
        ) {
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
                'clinic_id' => $clinic->id,
                'service' => [
                    'id' => $service->id,
                    'name' => $service->name,
                    'total_minutes' => $service->totalMinutes(),
                ],
                'slots' => array_map(static fn ($slot): array => $slot->toArray(), $slots),
            ]);
        })->name('api.v1.scheduling.available-slots');

        // Assistente Vocale Dottore da Telefono / Apple Watch (Siri Shortcuts) / Wear OS
        Route::post('/doctor/voice-command', [VoiceCommandController::class, 'execute'])
            ->middleware('clinic.permission:manage_clinical_records')
            ->name('api.v1.doctor.voice-command');
    });
});
