<?php

namespace App\Http\Controllers\Doctor;

use App\Domain\Clinical\Models\TreatmentPlanItem;
use App\Domain\Tenancy\ClinicContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CommissionsController extends Controller
{
    public function __invoke(Request $request, ClinicContext $clinicContext): Response
    {
        $clinic = $clinicContext->require();
        $membership = $clinicContext->membership();

        /** @var User $user */
        $user = $request->user();

        $commissionRate = $membership !== null && $membership->commission_rate !== null
            ? (float) $membership->commission_rate
            : 0.0;

        $completedItems = TreatmentPlanItem::query()
            ->with(['treatmentPlan.patient:id,first_name,last_name'])
            ->where('performed_by', $user->id)
            ->where('status', 'completed')
            ->latest('completed_at')
            ->limit(50)
            ->get()
            ->map(static fn (TreatmentPlanItem $item): array => [
                'id' => $item->id,
                'title' => $item->title,
                'tooth_fdi' => $item->tooth_fdi,
                'patient_name' => $item->treatmentPlan->patient->full_name,
                'price_cents' => $item->price_cents,
                'commission_cents' => (int) round($item->price_cents * ($commissionRate / 100)),
                'completed_at' => $item->completed_at?->toIso8601String(),
            ])
            ->values();

        $totalRevenueCents = (int) $completedItems->sum('price_cents');
        $totalCommissionCents = (int) $completedItems->sum('commission_cents');

        return Inertia::render('doctor/commissions', [
            'clinicName' => $clinic->name,
            'commissionRate' => $commissionRate,
            'totalRevenueCents' => $totalRevenueCents,
            'totalCommissionCents' => $totalCommissionCents,
            'items' => $completedItems,
        ]);
    }
}
