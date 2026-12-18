<?php

namespace Database\Factories;

use App\Domain\Scheduling\Models\Service;
use App\Domain\Tenancy\Models\Clinic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'name' => fake()->randomElement([
                'Prima Visita Odontoiatrica',
                'Igiene Orale Professionale',
                'Otturazione Composita',
                'Urgenza Odontoiatrica',
            ]),
            'code' => strtoupper(fake()->bothify('SRV-###')),
            'category' => 'general',
            'duration_minutes' => 30,
            'buffer_minutes' => 0,
            'default_price_cents' => 8000,
            'is_emergency_eligible' => false,
            'color_hex' => '#0284c7',
            'is_active' => true,
        ];
    }
}
