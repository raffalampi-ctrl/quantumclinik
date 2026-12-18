<?php

namespace App\Domain\VoiceAI\Models;

use App\Domain\Tenancy\Concerns\BelongsToClinic;
use App\Domain\Tenancy\Models\Organization;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $organization_id
 * @property int $clinic_id
 * @property int|null $voice_call_id
 * @property int $billable_seconds
 * @property string $billing_period
 * @property CarbonInterface|null $reported_to_stripe_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Organization $organization
 * @property-read VoiceCall|null $voiceCall
 */
#[Fillable([
    'organization_id',
    'clinic_id',
    'voice_call_id',
    'billable_seconds',
    'billing_period',
    'reported_to_stripe_at',
])]
class VoiceUsageRecord extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'billable_seconds' => 'integer',
            'reported_to_stripe_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsTo<VoiceCall, $this>
     */
    public function voiceCall(): BelongsTo
    {
        return $this->belongsTo(VoiceCall::class);
    }
}
