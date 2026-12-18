<?php

namespace App\Http\Controllers\Reception;

use App\Domain\Billing\Services\PlanQuotaService;
use App\Domain\Tenancy\ClinicContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    public function index(ClinicContext $clinicContext, PlanQuotaService $planQuotaService): Response
    {
        $clinic = $clinicContext->require();
        $clinic->load('organization');

        return Inertia::render('reception/billing', [
            'organization' => [
                'id' => $clinic->organization->id,
                'name' => $clinic->organization->name,
                'vat_number' => $clinic->organization->vat_number,
                'billing_email' => $clinic->organization->billing_email,
                'plan_tier' => $clinic->organization->plan_tier,
                'trial_ends_at' => $clinic->organization->trial_ends_at?->toIso8601String(),
            ],
            'usage' => $planQuotaService->clinicUsageSnapshot($clinic),
            'plans' => $planQuotaService->allPlans(),
        ]);
    }

    public function changePlan(
        Request $request,
        ClinicContext $clinicContext,
        PlanQuotaService $planQuotaService,
    ): RedirectResponse {
        $validated = $request->validate([
            'plan_tier' => ['required', 'in:starter,pro,clinic_group'],
        ]);

        $clinic = $clinicContext->require();
        $clinic->load('organization');

        /** @var User $actor */
        $actor = $request->user();

        $planQuotaService->changePlan(
            organization: $clinic->organization,
            newTier: (string) $validated['plan_tier'],
            actor: $actor,
            clinicId: $clinic->id,
        );

        return back();
    }
}
