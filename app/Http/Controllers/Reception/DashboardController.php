<?php

namespace App\Http\Controllers\Reception;

use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Enums\ClinicPermission;
use App\Domain\Tenancy\Models\AuditLog;
use App\Domain\Tenancy\Models\ClinicMembership;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(ClinicContext $clinicContext): Response
    {
        $clinic = $clinicContext->require();
        $clinic->load('organization');

        $membership = $clinicContext->membership();
        $canViewAuditLogs = $membership?->hasPermission(ClinicPermission::ViewAuditLogs) ?? false;

        $team = ClinicMembership::query()
            ->with('user:id,name,email,phone')
            ->where('clinic_id', $clinic->id)
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(static fn (ClinicMembership $member): array => [
                'id' => $member->id,
                'user_id' => $member->user_id,
                'name' => $member->user->name,
                'email' => $member->user->email,
                'role' => $member->role->value,
                'role_label' => $member->role->label(),
                'color_hex' => $member->color_hex,
                'default_workspace' => $member->default_workspace,
            ]);

        $recentAuditLogs = $canViewAuditLogs
            ? AuditLog::query()
                ->with('user:id,name')
                ->where('clinic_id', $clinic->id)
                ->latest('created_at')
                ->limit(8)
                ->get()
                ->map(static fn (AuditLog $log): array => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'user_name' => $log->user !== null ? $log->user->name : 'Sistema',
                    'metadata' => $log->metadata,
                    'created_at' => $log->created_at->toIso8601String(),
                ])
            : [];

        return Inertia::render('dashboard', [
            'clinicSummary' => [
                'id' => $clinic->id,
                'name' => $clinic->name,
                'city' => $clinic->city,
                'organization_name' => $clinic->organization->name,
                'plan_tier' => $clinic->organization->plan_tier,
                'phone_landline' => $clinic->phone_landline,
                'ai_virtual_phone' => $clinic->ai_virtual_phone,
                'ai_settings' => $clinic->ai_settings,
                'recording_retention_days' => $clinic->recording_retention_days,
                'team_count' => $team->count(),
            ],
            'team' => $team,
            'recentAuditLogs' => $recentAuditLogs,
        ]);
    }
}
