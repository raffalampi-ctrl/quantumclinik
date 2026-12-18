<?php

namespace App\Http\Middleware;

use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Models\Clinic;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class VerifyVoiceToolRequest
{
    public function __construct(
        private readonly ClinicContext $clinicContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $configuredSecret = (string) config('quantumclinik.voice.tool_secret', '');
        $providedSecret = (string) ($request->header('X-Voice-Secret') ?? '');

        if ($configuredSecret === '' || ! hash_equals($configuredSecret, $providedSecret)) {
            abort(401, 'Firma o segreto Voice AI non valido.');
        }

        $clinic = null;
        $clinicIdHeader = $request->header('X-Clinic-Id');

        if ($clinicIdHeader !== null && is_numeric($clinicIdHeader)) {
            $clinic = Clinic::query()->where('is_active', true)->find((int) $clinicIdHeader);
        } elseif ($request->filled('clinic_virtual_phone')) {
            $virtualPhone = $request->string('clinic_virtual_phone')->toString();
            $clinic = Clinic::query()
                ->where('is_active', true)
                ->where('ai_virtual_phone', $virtualPhone)
                ->first();
        }

        if (! $clinic instanceof Clinic) {
            abort(404, 'Sede non trovata o disattivata per il tool Voice AI.');
        }

        $this->clinicContext->set($clinic);

        return $next($request);
    }
}
