<?php

return [
    'voice' => [
        'default_provider' => env('QUANTUM_VOICE_PROVIDER', 'mock'),
        'tool_secret' => env('QUANTUM_VOICE_TOOL_SECRET', 'quantumclinik-dev-voice-secret'),
        'retell' => [
            'api_key' => env('RETELL_API_KEY'),
            'webhook_secret' => env('RETELL_WEBHOOK_SECRET', 'quantumclinik-dev-retell-secret'),
            'default_voice_id' => env('ELEVENLABS_IT_VOICE_ID', '11labs-it-sofia-reception'),
            'language' => 'it-IT',
        ],
    ],

    'messaging' => [
        'default_driver' => env('QUANTUM_MESSAGING_DRIVER', 'mock'),
        'whatsapp' => [
            'phone_number_id' => env('META_WHATSAPP_PHONE_ID'),
            'access_token' => env('META_WHATSAPP_ACCESS_TOKEN'),
        ],
        'sms' => [
            'twilio_sid' => env('TWILIO_ACCOUNT_SID'),
            'twilio_token' => env('TWILIO_AUTH_TOKEN'),
            'from' => env('TWILIO_SMS_FROM'),
        ],
    ],

    'ai_scribe' => [
        'provider' => env('QUANTUM_AI_SCRIBE_PROVIDER', 'mock'),
        'openai_api_key' => env('OPENAI_API_KEY'),
        'model' => env('QUANTUM_AI_SCRIBE_MODEL', 'gpt-4o-mini'),
    ],
];
