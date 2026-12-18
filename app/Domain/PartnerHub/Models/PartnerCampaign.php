<?php

namespace App\Domain\PartnerHub\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $company_name
 * @property string $contact_name
 * @property string $contact_email
 * @property string|null $contact_phone
 * @property string|null $vat_number
 * @property string $title
 * @property string $tagline
 * @property string $description
 * @property string $category
 * @property string $target_audience
 * @property string $placement_tier
 * @property string $status
 * @property string|null $badge_label
 * @property string|null $promo_code
 * @property string $cta_label
 * @property string|null $cta_url
 * @property string|null $product_sku
 * @property int|null $indicative_price_cents
 * @property string|null $banner_path
 * @property string $accent_color
 * @property CarbonInterface|null $starts_at
 * @property CarbonInterface|null $ends_at
 * @property int $monthly_fee_eur
 * @property string $payment_method
 * @property string $payment_status
 * @property int $paid_amount_cents
 * @property string|null $payment_reference
 * @property CarbonInterface|null $paid_at
 * @property int $impressions_count
 * @property int $clicks_count
 * @property int $leads_count
 * @property int|null $reviewed_by_user_id
 * @property CarbonInterface|null $reviewed_at
 * @property string|null $rejection_reason
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Collection<int, PartnerLead> $leads
 * @property-read User|null $reviewer
 */
class PartnerCampaign extends Model
{
    public const STATUS_PENDING_REVIEW = 'pending_review';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_REJECTED = 'rejected';

    public const TIER_STANDARD = 'standard';

    public const TIER_FEATURED = 'featured';

    public const TIER_HERO = 'hero';

    public const PAYMENT_METHOD_STRIPE = 'stripe';

    public const PAYMENT_METHOD_BANK_TRANSFER = 'bank_transfer';

    public const PAYMENT_STATUS_UNPAID = 'unpaid';

    public const PAYMENT_STATUS_AWAITING_BANK = 'awaiting_bank_transfer';

    public const PAYMENT_STATUS_PAID = 'paid';

    /**
     * @var array<string, string>
     */
    public const AUDIENCES = [
        'all' => 'Tutti (Studi Dentistici + Istituti/Laboratori Odontotecnici)',
        'dental_clinic' => 'Solo Studi Dentistici & Poliambulatori',
        'dental_lab' => 'Solo Istituti / Laboratori Odontotecnici',
    ];

    /**
     * @var array<string, int>
     */
    public const TIER_PRICES_EUR = [
        self::TIER_STANDARD => 99,
        self::TIER_FEATURED => 240,
        self::TIER_HERO => 490,
    ];

    /**
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'implantologia' => 'Implantologia & Chirurgia',
        'conservativa' => 'Conservativa & Compositi',
        'sterilizzazione' => 'Sterilizzazione & DPI',
        'digitale_cadcam' => 'Digitale, Scanner & CAD/CAM',
        'anestesia_farmaci' => 'Anestesia & Farmaci',
        'corsi_ecm' => 'Corsi ECM & Congressi',
    ];

    protected $fillable = [
        'company_name',
        'contact_name',
        'contact_email',
        'contact_phone',
        'vat_number',
        'title',
        'tagline',
        'description',
        'category',
        'target_audience',
        'placement_tier',
        'status',
        'badge_label',
        'promo_code',
        'cta_label',
        'cta_url',
        'product_sku',
        'indicative_price_cents',
        'banner_path',
        'accent_color',
        'starts_at',
        'ends_at',
        'monthly_fee_eur',
        'payment_method',
        'payment_status',
        'paid_amount_cents',
        'payment_reference',
        'paid_at',
        'impressions_count',
        'clicks_count',
        'leads_count',
        'reviewed_by_user_id',
        'reviewed_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'indicative_price_cents' => 'integer',
            'monthly_fee_eur' => 'integer',
            'paid_amount_cents' => 'integer',
            'impressions_count' => 'integer',
            'clicks_count' => 'integer',
            'leads_count' => 'integer',
            'starts_at' => 'date',
            'ends_at' => 'date',
            'paid_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query
            ->where('status', self::STATUS_APPROVED)
            ->where(function (Builder $q) use ($today): void {
                $q->whereNull('starts_at')->orWhereDate('starts_at', '<=', $today);
            })
            ->where(function (Builder $q) use ($today): void {
                $q->whereNull('ends_at')->orWhereDate('ends_at', '>=', $today);
            });
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForFacilityType(Builder $query, string $facilityType): Builder
    {
        $normalized = $facilityType === 'dental_lab' ? 'dental_lab' : 'dental_clinic';

        return $query->whereIn('target_audience', ['all', $normalized]);
    }

    public function isActive(): bool
    {
        if ($this->status !== self::STATUS_APPROVED) {
            return false;
        }

        $today = now()->startOfDay();

        if ($this->starts_at !== null && $this->starts_at->gt($today)) {
            return false;
        }

        if ($this->ends_at !== null && $this->ends_at->lt($today)) {
            return false;
        }

        return true;
    }

    public function bannerUrl(): ?string
    {
        if (! is_string($this->banner_path) || $this->banner_path === '') {
            return null;
        }

        return route('partner-hub.banner', ['campaign' => $this->id], false);
    }

    public static function tierPriceEur(string $tier): int
    {
        return self::TIER_PRICES_EUR[$tier] ?? 99;
    }

    /**
     * @return HasMany<PartnerLead, $this>
     */
    public function leads(): HasMany
    {
        return $this->hasMany(PartnerLead::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }
}
