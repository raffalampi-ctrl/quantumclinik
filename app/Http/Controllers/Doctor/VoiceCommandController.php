<?php

namespace App\Http\Controllers\Doctor;

use App\Domain\Clinical\Services\DoctorVoiceCommandService;
use App\Domain\Tenancy\ClinicContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoiceCommandController extends Controller
{
    public function execute(
        Request $request,
        ClinicContext $clinicContext,
        DoctorVoiceCommandService $voiceCommandService,
    ): JsonResponse {
        $validated = $request->validate([
            'command' => ['required', 'string', 'min:4', 'max:1000'],
            'patient_id' => ['nullable', 'integer'],
            'dry_run' => ['nullable', 'boolean'],
            'device' => ['nullable', 'in:pwa,phone,apple_watch,wear_os,siri_shortcut'],
        ]);

        /** @var User $doctor */
        $doctor = $request->user();
        $clinic = $clinicContext->require();

        $result = $voiceCommandService->handle(
            clinic: $clinic,
            doctor: $doctor,
            rawCommand: (string) $validated['command'],
            patientIdOverride: isset($validated['patient_id']) ? (int) $validated['patient_id'] : null,
            dryRun: (bool) ($validated['dry_run'] ?? false),
            device: (string) ($validated['device'] ?? ($request->is('api/*') ? 'apple_watch' : 'pwa')),
        );

        return response()->json($result);
    }

    public function createWatchToken(Request $request, ClinicContext $clinicContext): JsonResponse
    {
        /** @var User $doctor */
        $doctor = $request->user();
        $clinic = $clinicContext->require();

        $deviceName = $request->string('device_name', 'Smartwatch / Telefono Dottore')->toString();

        // Revoca vecchi token con lo stesso nome per mantenere ordine e sicurezza
        $doctor->tokens()->where('name', $deviceName)->delete();

        $token = $doctor->createToken($deviceName, ['doctor:voice-command']);

        return response()->json([
            'token' => $token->plainTextToken,
            'endpoint' => rtrim((string) config('app.url'), '/').'/api/v1/doctor/voice-command',
            'clinic_id' => $clinic->id,
            'clinic_name' => $clinic->name,
        ]);
    }
}
