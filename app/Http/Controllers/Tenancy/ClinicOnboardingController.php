<?php

namespace App\Http\Controllers\Tenancy;

use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\Organization;
use App\Domain\Tenancy\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Middleware\ResolveClinicTenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ClinicOnboardingController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('onboarding/clinic');
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validate([
            'organization_name' => ['required', 'string', 'max:160'],
            'clinic_name' => ['required', 'string', 'max:160'],
            'city' => ['nullable', 'string', 'max:120'],
            'phone_landline' => ['nullable', 'string', 'max:32'],
        ]);

        /** @var User $user */
        $user = $request->user();

        /** @var Clinic $clinic */
        $clinic = DB::transaction(function () use ($validated, $user): Clinic {
            $organization = Organization::query()->create([
                'name' => $validated['organization_name'],
                'slug' => Str::slug($validated['organization_name']).'-'.Str::lower(Str::random(5)),
                'billing_email' => $user->email,
                'plan_tier' => 'starter',
                'trial_ends_at' => now()->addDays(14),
            ]);

            $clinic = Clinic::query()->create([
                'organization_id' => $organization->id,
                'name' => $validated['clinic_name'],
                'slug' => Str::slug($validated['clinic_name']).'-'.Str::lower(Str::random(5)),
                'email' => $user->email,
                'city' => $validated['city'] ?? null,
                'phone_landline' => $validated['phone_landline'] ?? null,
                'timezone' => 'Europe/Rome',
                'recording_retention_days' => 30,
                'ai_settings' => [
                    'provider' => 'retell',
                    'voice_engine' => 'elevenlabs_it',
                    'routing_mode' => 'hybrid',
                    'privacy_notice_enabled' => true,
                ],
                'is_active' => true,
            ]);

            $user->attachToClinic($clinic, ClinicRole::Owner);

            return $clinic;
        });

        $request->session()->put(ResolveClinicTenant::SESSION_KEY, $clinic->id);

        $auditLogger->record(
            action: 'created',
            auditable: $clinic,
            metadata: ['source' => 'onboarding'],
            user: $user,
            clinicId: $clinic->id,
            request: $request,
        );

        return redirect()->route('dashboard');
    }
}
