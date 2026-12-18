<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->is_super_admin) {
            abort(403, 'Accesso riservato agli amministratori di piattaforma QuantumClinik.');
        }

        return $next($request);
    }
}
