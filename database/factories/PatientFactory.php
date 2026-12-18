<?php

namespace Database\Factories;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Tenancy\Models\Clinic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    protected $model = Patient::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'birth_date' => fake()->dateTimeBetween('-75 years', '-12 years')->format('Y-m-d'),
            'fiscal_code' => strtoupper(fake()->bothify('??????##?##?###?')),
            'phone' => '+393'.fake()->numerify('#########'),
            'email' => fake()->unique()->safeEmail(),
            'address' => fake()->streetAddress(),
            'whatsapp_opt_in' => true,
            'privacy_accepted_at' => now(),
            'no_show_count' => 0,
        ];
    }
}
