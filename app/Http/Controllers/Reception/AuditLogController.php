<?php

namespace App\Http\Controllers\Reception;

use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Models\AuditLog;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function __invoke(ClinicContext $clinicContext): Response
    {
        $clinic = $clinicContext->require();

        $logs = AuditLog::query()
            ->with('user:id,name,email')
            ->where('clinic_id', $clinic->id)
            ->latest('created_at')
            ->limit(50)
            ->get()
            ->map(static fn (AuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'auditable_type' => $log->auditable_type,
                'auditable_id' => $log->auditable_id,
                'user_name' => $log->user !== null ? $log->user->name : 'Sistema',
                'user_email' => $log->user?->email,
                'ip_address' => $log->ip_address,
                'metadata' => $log->metadata,
                'created_at' => $log->created_at->toIso8601String(),
            ]);

        return Inertia::render('reception/audit-logs', [
            'logs' => $logs,
        ]);
    }
}
