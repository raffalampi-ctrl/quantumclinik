<?php

namespace App\Domain\VoiceAI\Services;

use App\Domain\VoiceAI\Adapters\MockVoiceAdapter;
use App\Domain\VoiceAI\Adapters\RetellVoiceAdapter;
use App\Domain\VoiceAI\Contracts\VoiceProviderInterface;
use InvalidArgumentException;

final class VoiceProviderManager
{
    public function __construct(
        private readonly RetellVoiceAdapter $retellAdapter,
        private readonly MockVoiceAdapter $mockAdapter,
    ) {}

    public function resolve(?string $provider = null): VoiceProviderInterface
    {
        $name = $provider ?? (string) config('quantumclinik.voice.default_provider', 'mock');

        return match ($name) {
            'retell' => $this->retellAdapter,
            'mock' => $this->mockAdapter,
            default => throw new InvalidArgumentException("Provider Voice AI non supportato: {$name}"),
        };
    }
}
