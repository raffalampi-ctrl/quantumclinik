<?php

namespace App\Domain\Billing\Services;

use App\Domain\Scheduling\Models\Chair;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\ClinicMembership;
use App\Domain\Tenancy\Models\Organization;
use App\Domain\Tenancy\Services\AuditLogger;
use App\Domain\VoiceAI\Models\VoiceUsageRecord;
use App\Models\User;
use InvalidArgumentException;

final class PlanQuotaService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @return array{
     *     key: string,
     *     name: string,
     *     description: string,
     *     monthly_price_eur: int,
     *     max_clinics: int,
     *     max_chairs_per_clinic: int,
     *     max_doctors_per_clinic: int,
     *     included_voice_minutes: int,
     *     overage_cents_per_minute: int
     * }
     */
    public function planConfig(string $tier): array
    {
        /** @var array<string, array<string, mixed>> $plans */
        $plans = config('billing.plans', []);
        $plan = $plans[$tier] ?? $plans['starter'] ?? [];

        return [
            'key' => isset($plans[$tier]) ? $tier : 'starter',
            'name' => (string) ($plan['name'] ?? 'Starter Studio'),
            'description' => (string) ($plan['description'] ?? ''),
            'monthly_price_eur' => (int) ($plan['monthly_price_eur'] ?? 149),
            'max_clinics' => (int) ($plan['max_clinics'] ?? 1),
            'max_chairs_per_clinic' => (int) ($plan['max_chairs_per_clinic'] ?? 2),
            'max_doctors_per_clinic' => (int) ($plan['max_doctors_per_clinic'] ?? 3),
            'included_voice_minutes' => (int) ($plan['included_voice_minutes'] ?? 300),
            'overage_cents_per_minute' => (int) ($plan['overage_cents_per_minute'] ?? 25),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allPlans(): array
    {
        /** @var array<string, array<string, mixed>> $plans */
        $plans = config('billing.plans', []);
        $result = [];

        foreach (array_keys($plans) as $tier) {
            $result[] = $this->planConfig($tier);
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function clinicUsageSnapshot(Clinic $clinic, ?string $period = null): array
    {
        $clinic->loadMissing('organization');
        $organization = $clinic->organization;
        $plan = $this->planConfig($organization->plan_tier);
        $billingPeriod = $period ?? now($clinic->timezone)->format('Y-m');

        $clinicsCount = $organization->clinics()->where('is_active', true)->count();
        $chairsCount = Chair::query()->forClinic($clinic)->where('is_active', true)->count();
        $doctorsCount = ClinicMembership::query()
            ->where('clinic_id', $clinic->id)
            ->where('is_active', true)
            ->whereIn('role', ['owner', 'doctor', 'hygienist'])
            ->count();

        $orgVoiceSeconds = (int) VoiceUsageRecord::query()
            ->withoutGlobalScope('clinic')
            ->where('organization_id', $organization->id)
            ->where('billing_period', $billingPeriod)
            ->sum('billable_seconds');

        $voiceMinutesUsed = (int) ceil($orgVoiceSeconds / 60);
        $includedMinutes = max(1, $plan['included_voice_minutes']);
        $usagePercent = (int) round(($voiceMinutesUsed / $includedMinutes) * 100);
        $overageMinutes = max(0, $voiceMinutesUsed - $includedMinutes);
        $overageCostCents = $overageMinutes * $plan['overage_cents_per_minute'];

        $thresholdAlert = null;
        if ($usagePercent >= 100) {
            $thresholdAlert = 'limit_100';
        } elseif ($usagePercent >= 80) {
            $thresholdAlert = 'warning_80';
        }

        return [
            'billing_period' => $billingPeriod,
            'plan' => $plan,
            'clinics_used' => $clinicsCount,
            'clinics_max' => $plan['max_clinics'],
            'chairs_used' => $chairsCount,
            'chairs_max' => $plan['max_chairs_per_clinic'],
            'doctors_used' => $doctorsCount,
            'doctors_max' => $plan['max_doctors_per_clinic'],
            'voice_seconds_used' => $orgVoiceSeconds,
            'voice_minutes_used' => $voiceMinutesUsed,
            'voice_minutes_included' => $plan['included_voice_minutes'],
            'voice_usage_percent' => $usagePercent,
            'overage_minutes' => $overageMinutes,
            'overage_cost_cents' => $overageCostCents,
            'threshold_alert' => $thresholdAlert,
            'stripe_configured' => ! empty(config('billing.stripe.secret')),
        ];
    }

    public function canAddChair(Clinic $clinic): bool
    {
        $snapshot = $this->clinicUsageSnapshot($clinic);

        return (int) $snapshot['chairs_used'] < (int) $snapshot['chairs_max'];
    }

    public function changePlan(Organization $organization, string $newTier, User $actor, ?int $clinicId = null): void
    {
        /** @var array<string, mixed> $plans */
        $plans = config('billing.plans', []);

        if (! array_key_exists($newTier, $plans)) {
            throw new InvalidArgumentException("Piano SaaS non valido: {$newTier}");
        }

        $previous = $organization->plan_tier;
        $organization->forceFill(['plan_tier' => $newTier])->save();

        $this->auditLogger->record(
            action: 'organization_plan_changed',
            auditable: $organization,
            metadata: ['from' => $previous, 'to' => $newTier],
            user: $actor,
            clinicId: $clinicId,
        );
    }
}
