<?php

namespace App\Domain\Messaging\Adapters;

use App\Domain\Messaging\Contracts\MessagingDriverInterface;
use Illuminate\Support\Str;

final class MockMessagingAdapter implements MessagingDriverInterface
{
    public function name(): string
    {
        return 'mock';
    }

    public function send(string $channel, string $recipient, string $body): array
    {
        return [
            'status' => 'sent',
            'external_id' => 'mock_msg_'.Str::lower(Str::random(10)),
        ];
    }
}
