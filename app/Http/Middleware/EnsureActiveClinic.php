<?php

namespace App\Http\Middleware;

use App\Domain\Tenancy\ClinicContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureActiveClinic
{
    public function __construct(
        private readonly ClinicContext $clinicContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->clinicContext->hasClinic()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                abort(403, 'Nessuna sede attiva selezionata.');
            }

            return redirect()->route('onboarding.clinic.create');
        }

        return $next($request);
    }
}
