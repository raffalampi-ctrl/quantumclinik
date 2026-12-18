<?php

namespace App\Domain\VoiceAI\Adapters;

use App\Domain\Tenancy\Models\Clinic;
use App\Domain\VoiceAI\Contracts\VoiceProviderInterface;
use App\Domain\VoiceAI\Data\PostCallPayload;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

final class MockVoiceAdapter implements VoiceProviderInterface
{
    public function name(): string
    {
        return 'mock';
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        return true;
    }

    public function parsePostCallWebhook(Request $request): PostCallPayload
    {
        $now = CarbonImmutable::now();
        $duration = max(1, (int) $request->integer('duration_seconds', 75));

        return new PostCallPayload(
            provider: $this->name(),
            externalCallId: $request->string('call_id', 'mock_'.uniqid())->toString(),
            clinicId: $request->filled('clinic_id') ? $request->integer('clinic_id') : null,
            clinicVirtualPhone: $request->filled('to_number') ? $request->string('to_number')->toString() : null,
            callerPhone: $request->string('from_number', '+393401234567')->toString(),
            outcome: $request->string('outcome', 'booked')->toString(),
            triageLevel: $request->string('triage_level', 'routine')->toString(),
            durationSeconds: $duration,
            summaryAi: $request->string('summary_ai', 'Chiamata simulata conclusa correttamente.')->toString(),
            transcript: $request->string('transcript', 'AI: Buongiorno, come posso aiutarla? Paziente: Vorrei prenotare una visita.')->toString(),
            recordingUrl: null,
            appointmentId: $request->filled('appointment_id') ? $request->integer('appointment_id') : null,
            startedAt: $now->subSeconds($duration),
            endedAt: $now,
            metadata: ['simulated' => true],
        );
    }

    public function buildClinicAgentBlueprint(Clinic $clinic): array
    {
        return [
            'provider' => 'mock',
            'tts_engine' => 'elevenlabs_simulated',
            'language' => 'it-IT',
            'clinic_name' => $clinic->name,
        ];
    }
}
