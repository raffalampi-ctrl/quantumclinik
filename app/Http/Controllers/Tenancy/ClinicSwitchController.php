<?php

namespace App\Http\Controllers\Tenancy;

use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Middleware\ResolveClinicTenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClinicSwitchController extends Controller
{
    public function __invoke(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validate([
            'clinic_id' => ['required', 'integer'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $clinicId = (int) $validated['clinic_id'];

        $membership = $user->membershipFor($clinicId);

        if ($membership === null) {
            abort(403, 'Non appartieni alla sede selezionata.');
        }

        /** @var Clinic $clinic */
        $clinic = $membership->clinic()->where('is_active', true)->firstOrFail();

        $request->session()->put(ResolveClinicTenant::SESSION_KEY, $clinic->id);
        $user->forceFill(['default_clinic_id' => $clinic->id])->save();

        $auditLogger->record(
            action: 'switched_clinic',
            auditable: $clinic,
            metadata: ['clinic_name' => $clinic->name, 'role' => $membership->role->value],
            user: $user,
            clinicId: $clinic->id,
            request: $request,
        );

        return back();
    }
}
