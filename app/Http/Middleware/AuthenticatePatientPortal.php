<?php

namespace App\Http\Middleware;

use App\Domain\Clinical\Models\Patient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticatePatientPortal
{
    public const SESSION_KEY = 'patient_portal_patient_id';

    public function handle(Request $request, Closure $next): Response
    {
        $patientId = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;

        if (! is_numeric($patientId)) {
            return redirect()->route('patient.portal.login');
        }

        /** @var Patient|null $patient */
        $patient = Patient::query()
            ->withoutGlobalScope('clinic')
            ->with('clinic.organization')
            ->where('portal_enabled', true)
            ->find((int) $patientId);

        if ($patient === null) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('patient.portal.login');
        }

        $request->attributes->set('portal_patient', $patient);

        return $next($request);
    }
}
