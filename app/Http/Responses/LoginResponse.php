<?php

namespace App\Http\Responses;

use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\ClinicMembership;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false], 200);
        }

        $destination = $this->resolveHomePath($request->user());

        return redirect()->intended($destination);
    }

    private function resolveHomePath(mixed $user): string
    {
        if (! $user instanceof User) {
            return route('dashboard');
        }

        $membership = null;

        if ($user->default_clinic_id !== null) {
            $membership = $user->memberships()
                ->where('clinic_id', $user->default_clinic_id)
                ->where('is_active', true)
                ->first();
        }

        if (! $membership instanceof ClinicMembership) {
            $membership = $user->memberships()
                ->where('is_active', true)
                ->orderBy('id')
                ->first();
        }

        if ($membership instanceof ClinicMembership && $membership->default_workspace === 'doctor') {
            return route('doctor.today');
        }

        if ($membership instanceof ClinicMembership && $membership->role === ClinicRole::Assistant) {
            return route('clinical.aso');
        }

        return route('dashboard');
    }
}
