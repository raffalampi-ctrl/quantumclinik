<?php

namespace Tests\Feature;

use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\Clinic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_without_clinic_are_redirected_to_onboarding(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('onboarding.clinic.create'));
    }

    public function test_authenticated_users_with_active_clinic_can_visit_the_dashboard(): void
    {
        $clinic = Clinic::factory()->create();
        $user = User::factory()->create();
        $user->attachToClinic($clinic, ClinicRole::Owner);

        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }
}
