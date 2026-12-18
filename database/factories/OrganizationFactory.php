<?php

namespace Database\Factories;

use App\Domain\Tenancy\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    protected $model = Organization::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Gruppo Odontoiatrico '.fake()->lastName();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'vat_number' => 'IT'.fake()->numerify('###########'),
            'billing_email' => fake()->unique()->companyEmail(),
            'plan_tier' => 'pro',
            'trial_ends_at' => now()->addDays(14),
            'settings' => [
                'locale' => 'it',
            ],
        ];
    }
}
