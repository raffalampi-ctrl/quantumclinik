<?php

namespace App\Domain\Messaging\Contracts;

interface MessagingDriverInterface
{
    public function name(): string;

    /**
     * @return array{status: string, external_id: string|null}
     */
    public function send(string $channel, string $recipient, string $body): array;
}
