<?php

return [
    'currency' => 'EUR',

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'plans' => [
        'starter' => [
            'name' => 'Starter Studio',
            'description' => 'Ideale per studi mono-sede fino a 2 poltrone con Assistente Vocale AI.',
            'monthly_price_eur' => 149,
            'max_clinics' => 1,
            'max_chairs_per_clinic' => 2,
            'max_doctors_per_clinic' => 3,
            'included_voice_minutes' => 300,
            'overage_cents_per_minute' => 25,
            'stripe_price_id' => env('STRIPE_PRICE_STARTER'),
        ],
        'pro' => [
            'name' => 'Pro Clinica',
            'description' => 'Per studi strutturati fino a 5 poltrone con AI Scribe e WhatsApp illimitato.',
            'monthly_price_eur' => 299,
            'max_clinics' => 3,
            'max_chairs_per_clinic' => 5,
            'max_doctors_per_clinic' => 10,
            'included_voice_minutes' => 1000,
            'overage_cents_per_minute' => 20,
            'stripe_price_id' => env('STRIPE_PRICE_PRO'),
        ],
        'clinic_group' => [
            'name' => 'Clinic Group',
            'description' => 'Per gruppi e poliambulatori multi-sede con SLA dedicato e volumi elevati.',
            'monthly_price_eur' => 599,
            'max_clinics' => 20,
            'max_chairs_per_clinic' => 20,
            'max_doctors_per_clinic' => 50,
            'included_voice_minutes' => 3500,
            'overage_cents_per_minute' => 15,
            'stripe_price_id' => env('STRIPE_PRICE_GROUP'),
        ],
    ],
];
