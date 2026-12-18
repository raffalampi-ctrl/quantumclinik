<?php

namespace App\Domain\PartnerHub\Models;

use App\Domain\Tenancy\Models\Clinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerLead extends Model
{
    public const TYPE_SAMPLE = 'sample';

    public const TYPE_DEMO = 'demo';

    public const TYPE_QUOTE = 'quote';

    public const TYPE_PROMO = 'promo_code';

    protected $fillable = [
        'partner_campaign_id',
        'clinic_id',
        'user_id',
        'doctor_or_clinic_name',
        'contact_email',
        'contact_phone',
        'request_type',
        'notes',
        'status',
    ];

    /**
     * @return BelongsTo<PartnerCampaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(PartnerCampaign::class, 'partner_campaign_id');
    }

    /**
     * @return BelongsTo<Clinic, $this>
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
