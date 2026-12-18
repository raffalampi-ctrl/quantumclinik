<?php

namespace App\Http\Controllers\Patient;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Tenancy\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticatePatientPortal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class PatientPortalAuthController extends Controller
{
    public function showLogin(Request $request): Response|RedirectResponse
    {
        if ($request->session()->has(AuthenticatePatientPortal::SESSION_KEY)) {
            return redirect()->route('patient.portal.home');
        }

        return Inertia::render('patient/portal-login');
    }

    public function login(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'], // email o telefono
            'password' => ['required', 'string', 'min:4'],
        ]);

        $identifier = trim((string) $validated['identifier']);

        /** @var Patient|null $patient */
        $patient = Patient::query()
            ->withoutGlobalScope('clinic')
            ->where('portal_enabled', true)
            ->where(static function ($query) use ($identifier): void {
                $query->where('email', $identifier)
                    ->orWhere('phone', $identifier);
            })
            ->first();

        if ($patient === null || $patient->portal_password === null || ! Hash::check((string) $validated['password'], $patient->portal_password)) {
            return back()->withErrors([
                'identifier' => 'Credenziali non valide o accesso al Portale Paziente non ancora attivato dalla clinica.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put(AuthenticatePatientPortal::SESSION_KEY, $patient->id);
        $patient->forceFill(['portal_last_login_at' => now()])->save();

        $auditLogger->record(
            action: 'patient_portal_login',
            auditable: $patient,
            metadata: ['patient_id' => $patient->id],
            user: null,
            clinicId: $patient->clinic_id,
            request: $request,
        );

        return redirect()->route('patient.portal.home');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(AuthenticatePatientPortal::SESSION_KEY);

        return redirect()->route('patient.portal.login');
    }
}
