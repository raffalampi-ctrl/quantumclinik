<?php

namespace App\Domain\VoiceAI\Contracts;

use App\Domain\Tenancy\Models\Clinic;
use App\Domain\VoiceAI\Data\PostCallPayload;
use Illuminate\Http\Request;

interface VoiceProviderInterface
{
    public function name(): string;

    public function verifyWebhookSignature(Request $request): bool;

    public function parsePostCallWebhook(Request $request): PostCallPayload;

    /**
     * Restituisce la configurazione pronta per provisionare l'agente vocale della sede.
     *
     * @return array<string, mixed>
     */
    public function buildClinicAgentBlueprint(Clinic $clinic): array;
}
