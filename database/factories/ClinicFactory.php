<?php

namespace Database\Factories;

use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Clinic>
 */
class ClinicFactory extends Factory
{
    protected $model = Clinic::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $city = fake()->city();
        $name = 'Studio '.$city;

        return [
            'organization_id' => Organization::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'email' => fake()->unique()->safeEmail(),
            'phone_landline' => '+3902'.fake()->numerify('#######'),
            'ai_virtual_phone' => '+3902'.fake()->numerify('#######'),
            'address' => fake()->streetAddress(),
            'city' => $city,
            'postal_code' => fake()->postcode(),
            'timezone' => 'Europe/Rome',
            'opening_hours' => [
                'mon' => [['09:00', '13:00'], ['14:30', '19:00']],
                'tue' => [['09:00', '13:00'], ['14:30', '19:00']],
                'wed' => [['09:00', '13:00'], ['14:30', '19:00']],
                'thu' => [['09:00', '13:00'], ['14:30', '19:00']],
                'fri' => [['09:00', '13:00'], ['14:30', '18:30']],
            ],
            'ai_settings' => [
                'provider' => 'retell',
                'voice_engine' => 'elevenlabs_it',
                'routing_mode' => 'hybrid',
                'privacy_notice_enabled' => true,
            ],
            'recording_retention_days' => 30,
            'is_active' => true,
        ];
    }
}
