<?php

namespace App\Http\Controllers\Reception;

use App\Domain\Growth\Services\ClinicCopilotAnalyticsService;
use App\Domain\Tenancy\ClinicContext;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class CopilotController extends Controller
{
    public function __invoke(
        ClinicContext $clinicContext,
        ClinicCopilotAnalyticsService $analytics,
    ): Response {
        $clinic = $clinicContext->require();

        return Inertia::render('reception/copilot', [
            'clinicName' => $clinic->name,
            'report' => $analytics->buildReport($clinic),
        ]);
    }
}
