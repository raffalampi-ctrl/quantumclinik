<?php

namespace App\Domain\Messaging\Adapters;

use App\Domain\Messaging\Contracts\MessagingDriverInterface;
use Illuminate\Support\Facades\Http;

final class WhatsAppMetaAdapter implements MessagingDriverInterface
{
    public function name(): string
    {
        return 'meta_whatsapp';
    }

    public function send(string $channel, string $recipient, string $body): array
    {
        $phoneId = (string) config('quantumclinik.messaging.whatsapp.phone_number_id', '');
        $token = (string) config('quantumclinik.messaging.whatsapp.access_token', '');

        if ($phoneId === '' || $token === '') {
            return ['status' => 'failed', 'external_id' => null];
        }

        $normalizedRecipient = preg_replace('/[^0-9]/', '', $recipient) ?? $recipient;

        $response = Http::withToken($token)
            ->timeout(8)
            ->post("https://graph.facebook.com/v21.0/{$phoneId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $normalizedRecipient,
                'type' => 'text',
                'text' => ['body' => $body],
            ]);

        if (! $response->successful()) {
            return ['status' => 'failed', 'external_id' => null];
        }

        $messageId = $response->json('messages.0.id');

        return [
            'status' => 'sent',
            'external_id' => is_string($messageId) ? $messageId : null,
        ];
    }
}
