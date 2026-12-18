<?php

namespace Database\Factories;

use App\Domain\Scheduling\Models\Chair;
use App\Domain\Tenancy\Models\Clinic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Chair>
 */
class ChairFactory extends Factory
{
    protected $model = Chair::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'name' => 'Poltrona '.fake()->numberBetween(1, 6),
            'category' => 'standard',
            'color_hex' => '#0d9488',
            'sort_order' => 1,
            'is_active' => true,
        ];
    }
}
