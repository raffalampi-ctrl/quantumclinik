<?php

namespace App\Http\Middleware;

use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Models\ClinicMembership;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ResolveClinicTenant
{
    public const SESSION_KEY = 'active_clinic_id';

    public function __construct(
        private readonly ClinicContext $clinicContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->clinicContext->clear();

        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        $requestedHeaderClinicId = $request->header('X-Clinic-Id');

        if ($requestedHeaderClinicId !== null && $requestedHeaderClinicId !== '') {
            $membership = $this->findActiveMembership($user, (int) $requestedHeaderClinicId);

            if ($membership === null) {
                abort(403, 'Non sei autorizzato ad accedere alla sede richiesta.');
            }

            $this->clinicContext->set($membership->clinic, $membership);

            return $next($request);
        }

        $candidateIds = array_values(array_filter([
            $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null,
            $user->default_clinic_id,
        ], static fn (mixed $id): bool => is_numeric($id)));

        foreach ($candidateIds as $candidateId) {
            $membership = $this->findActiveMembership($user, (int) $candidateId);

            if ($membership !== null) {
                $this->clinicContext->set($membership->clinic, $membership);

                if ($request->hasSession()) {
                    $request->session()->put(self::SESSION_KEY, $membership->clinic_id);
                }

                return $next($request);
            }
        }

        /** @var ClinicMembership|null $fallbackMembership */
        $fallbackMembership = $user->memberships()
            ->with('clinic.organization')
            ->where('is_active', true)
            ->whereHas('clinic', static fn ($query) => $query->where('is_active', true))
            ->orderBy('id')
            ->first();

        if ($fallbackMembership !== null) {
            $this->clinicContext->set($fallbackMembership->clinic, $fallbackMembership);

            if ($request->hasSession()) {
                $request->session()->put(self::SESSION_KEY, $fallbackMembership->clinic_id);
            }
        }

        return $next($request);
    }

    private function findActiveMembership(User $user, int $clinicId): ?ClinicMembership
    {
        /** @var ClinicMembership|null $membership */
        $membership = $user->memberships()
            ->with('clinic.organization')
            ->where('clinic_id', $clinicId)
            ->where('is_active', true)
            ->whereHas('clinic', static fn ($query) => $query->where('is_active', true))
            ->first();

        return $membership;
    }
}
