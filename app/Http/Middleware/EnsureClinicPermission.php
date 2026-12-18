<?php

namespace App\Http\Middleware;

use App\Domain\Tenancy\ClinicContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureClinicPermission
{
    public function __construct(
        private readonly ClinicContext $clinicContext,
    ) {}

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $membership = $this->clinicContext->membership();

        if ($membership === null || ! $membership->hasPermission($permission)) {
            abort(403, 'Permesso insufficiente per questa operazione nella sede attiva.');
        }

        return $next($request);
    }
}
