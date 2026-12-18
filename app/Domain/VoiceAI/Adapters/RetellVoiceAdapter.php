<?php

namespace App\Domain\VoiceAI\Adapters;

use App\Domain\Tenancy\Models\Clinic;
use App\Domain\VoiceAI\Contracts\VoiceProviderInterface;
use App\Domain\VoiceAI\Data\PostCallPayload;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

final class RetellVoiceAdapter implements VoiceProviderInterface
{
    public function name(): string
    {
        return 'retell';
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        $secret = (string) config('quantumclinik.voice.retell.webhook_secret', '');

        if ($secret === '') {
            return false;
        }

        $signature = (string) ($request->header('X-Retell-Signature') ?? '');

        if ($signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expected, $signature);
    }

    public function parsePostCallWebhook(Request $request): PostCallPayload
    {
        /** @var array<string, mixed> $payload */
        $payload = $request->all();
        /** @var array<string, mixed> $call */
        $call = is_array($payload['call'] ?? null) ? $payload['call'] : $payload;
        /** @var array<string, mixed> $analysis */
        $analysis = is_array($call['call_analysis'] ?? null) ? $call['call_analysis'] : [];
        /** @var array<string, mixed> $custom */
        $custom = is_array($analysis['custom_analysis_data'] ?? null) ? $analysis['custom_analysis_data'] : [];
        /** @var array<string, mixed> $metadata */
        $metadata = is_array($call['metadata'] ?? null) ? $call['metadata'] : [];

        $startMs = isset($call['start_timestamp']) && is_numeric($call['start_timestamp'])
            ? (int) $call['start_timestamp']
            : (int) (now()->getTimestamp() * 1000);
        $endMs = isset($call['end_timestamp']) && is_numeric($call['end_timestamp'])
            ? (int) $call['end_timestamp']
            : $startMs;

        $durationSeconds = isset($call['duration_ms']) && is_numeric($call['duration_ms'])
            ? (int) ceil(((int) $call['duration_ms']) / 1000)
            : max(0, (int) ceil(($endMs - $startMs) / 1000));

        return new PostCallPayload(
            provider: $this->name(),
            externalCallId: (string) ($call['call_id'] ?? ('retell_'.uniqid())),
            clinicId: isset($metadata['clinic_id']) && is_numeric($metadata['clinic_id']) ? (int) $metadata['clinic_id'] : null,
            clinicVirtualPhone: is_string($call['to_number'] ?? null) ? $call['to_number'] : null,
            callerPhone: is_string($call['from_number'] ?? null) ? $call['from_number'] : 'unknown',
            outcome: is_string($custom['outcome'] ?? null) ? $custom['outcome'] : 'info',
            triageLevel: is_string($custom['triage_level'] ?? null) ? $custom['triage_level'] : 'routine',
            durationSeconds: $durationSeconds,
            summaryAi: is_string($analysis['call_summary'] ?? null) ? $analysis['call_summary'] : null,
            transcript: is_string($call['transcript'] ?? null) ? $call['transcript'] : null,
            recordingUrl: is_string($call['recording_url'] ?? null) ? $call['recording_url'] : null,
            appointmentId: isset($custom['appointment_id']) && is_numeric($custom['appointment_id']) ? (int) $custom['appointment_id'] : null,
            startedAt: CarbonImmutable::createFromTimestampMs($startMs),
            endedAt: CarbonImmutable::createFromTimestampMs($endMs),
            metadata: $metadata,
        );
    }

    public function buildClinicAgentBlueprint(Clinic $clinic): array
    {
        return [
            'provider' => 'retell',
            'tts_engine' => 'elevenlabs',
            'voice_id' => config('quantumclinik.voice.retell.default_voice_id'),
            'language' => 'it-IT',
            'clinic_name' => $clinic->name,
            'privacy_opening_notice' => "Benvenuto in {$clinic->name}. Questa telefonata è gestita dal nostro assistente virtuale e potrà essere registrata per la gestione della prenotazione secondo l'informativa privacy GDPR.",
            'warm_transfer_number' => $clinic->phone_landline,
            'tools_base_url' => rtrim((string) config('app.url'), '/').'/api/v1/voice',
        ];
    }
}
