<?php

namespace App\Domain\Tenancy\Services;

use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

final class AuditLogger
{
    public function __construct(
        private readonly ClinicContext $clinicContext,
    ) {}

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        string $action,
        ?Model $auditable = null,
        array $metadata = [],
        ?User $user = null,
        ?int $clinicId = null,
        ?Request $request = null,
    ): AuditLog {
        $resolvedRequest = $request ?? (app()->bound('request') ? request() : null);
        $resolvedUser = $user ?? ($resolvedRequest?->user());
        $resolvedClinicId = $clinicId ?? $this->clinicContext->id();

        return AuditLog::query()->create([
            'clinic_id' => $resolvedClinicId,
            'user_id' => $resolvedUser instanceof User ? $resolvedUser->id : null,
            'action' => $action,
            'auditable_type' => $auditable !== null ? $auditable::class : null,
            'auditable_id' => $auditable !== null ? (int) $auditable->getKey() : null,
            'metadata' => $metadata !== [] ? $metadata : null,
            'ip_address' => $resolvedRequest?->ip(),
            'user_agent' => $resolvedRequest?->userAgent(),
        ]);
    }
}
