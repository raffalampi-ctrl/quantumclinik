<?php

namespace App\Domain\VoiceAI\Data;

use Carbon\CarbonImmutable;

final readonly class PostCallPayload
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public string $provider,
        public string $externalCallId,
        public ?int $clinicId,
        public ?string $clinicVirtualPhone,
        public string $callerPhone,
        public string $outcome,
        public string $triageLevel,
        public int $durationSeconds,
        public ?string $summaryAi,
        public ?string $transcript,
        public ?string $recordingUrl,
        public ?int $appointmentId,
        public CarbonImmutable $startedAt,
        public CarbonImmutable $endedAt,
        public array $metadata = [],
    ) {}
}
