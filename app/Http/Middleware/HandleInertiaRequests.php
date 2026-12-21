<?php

namespace App\Http\Middleware;

use App\Domain\PartnerHub\Models\PartnerCampaign;
use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Enums\ClinicModule;
use App\Domain\Tenancy\Models\ClinicMembership;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        /** @var ClinicContext $clinicContext */
        $clinicContext = app(ClinicContext::class);
        $user = $request->user();

        $currentClinic = $clinicContext->clinic();
        $currentMembership = $clinicContext->membership();

        $clinics = $user instanceof User
            ? $user->memberships()
                ->with('clinic.organization')
                ->where('is_active', true)
                ->whereHas('clinic', static fn ($query) => $query->where('is_active', true))
                ->orderBy('id')
                ->get()
                ->map(static fn (ClinicMembership $membership): array => [
                    'id' => $membership->clinic->id,
                    'name' => $membership->clinic->name,
                    'slug' => $membership->clinic->slug,
                    'facility_type' => $membership->clinic->facility_type,
                    'facility_type_label' => ClinicModule::facilityTypes()[$membership->clinic->facility_type] ?? 'Studio Dentistico',
                    'logo_url' => $membership->clinic->logoUrl(),
                    'city' => $membership->clinic->city,
                    'organization_name' => $membership->clinic->organization->name,
                    'role' => $membership->role->value,
                    'role_label' => $membership->role->label(),
                    'color_hex' => $membership->color_hex,
                    'default_workspace' => $membership->default_workspace,
                ])
                ->values()
                ->all()
            : [];

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
            ],
            'tenancy' => [
                'currentClinic' => $currentClinic !== null ? [
                    'id' => $currentClinic->id,
                    'name' => $currentClinic->name,
                    'slug' => $currentClinic->slug,
                    'facility_type' => $currentClinic->facility_type,
                    'facility_type_label' => ClinicModule::facilityTypes()[$currentClinic->facility_type] ?? 'Studio Dentistico',
                    'enabled_modules' => $currentClinic->resolvedModules(),
                    'logo_url' => $currentClinic->logoUrl(),
                    'city' => $currentClinic->city,
                    'organization_name' => $currentClinic->organization->name,
                    'ai_virtual_phone' => $currentClinic->ai_virtual_phone,
                ] : null,
                'currentMembership' => $currentMembership !== null ? [
                    'role' => $currentMembership->role->value,
                    'role_label' => $currentMembership->role->label(),
                    'permissions' => $currentMembership->resolvedPermissions(),
                    'default_workspace' => $currentMembership->default_workspace,
                    'color_hex' => $currentMembership->color_hex,
                ] : null,
                'clinics' => $clinics,
                'partnerNewsCount' => ($currentClinic !== null && $currentClinic->hasModule(ClinicModule::PartnerNews))
                    ? PartnerCampaign::query()
                        ->active()
                        ->forFacilityType($currentClinic->facility_type ?: 'dental_clinic')
                        ->count()
                    : 0,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
