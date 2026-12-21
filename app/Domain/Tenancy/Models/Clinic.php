<?php

namespace App\Domain\Tenancy\Models;

use App\Domain\Tenancy\Enums\ClinicModule;
use App\Models\User;
use Database\Factories\ClinicFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property string $slug
 * @property string $facility_type
 * @property string|null $logo_path
 * @property string|null $email
 * @property string|null $phone_landline
 * @property string|null $iban
 * @property string|null $stripe_connect_account_id
 * @property bool $stripe_connect_enabled
 * @property string $bank_feed_provider
 * @property bool $fq_enabled
 * @property string $fq_driver
 * @property string $fq_web_url
 * @property string $fq_api_url
 * @property string|null $fq_api_key
 * @property string|null $fq_webhook_secret
 * @property string|null $google_review_url
 * @property string|null $ai_virtual_phone
 * @property string|null $address
 * @property string|null $city
 * @property string|null $postal_code
 * @property string $timezone
 * @property array<string, mixed>|null $opening_hours
 * @property array<string, mixed>|null $ai_settings
 * @property array<string, bool>|null $enabled_modules
 * @property int $recording_retention_days
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Organization $organization
 * @property-read Collection<int, User> $users
 * @property-read Collection<int, ClinicMembership> $memberships
 */
#[Fillable([
    'organization_id',
    'name',
    'slug',
    'facility_type',
    'logo_path',
    'email',
    'phone_landline',
    'iban',
    'stripe_connect_account_id',
    'stripe_connect_enabled',
    'bank_feed_provider',
    'fq_enabled',
    'fq_driver',
    'fq_web_url',
    'fq_api_url',
    'fq_api_key',
    'fq_webhook_secret',
    'google_review_url',
    'ai_virtual_phone',
    'address',
    'city',
    'postal_code',
    'timezone',
    'opening_hours',
    'ai_settings',
    'enabled_modules',
    'recording_retention_days',
    'is_active',
])]
class Clinic extends Model
{
    /** @use HasFactory<ClinicFactory> */
    use HasFactory, SoftDeletes;

    protected static function newFactory(): ClinicFactory
    {
        return ClinicFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opening_hours' => 'array',
            'ai_settings' => 'array',
            'enabled_modules' => 'array',
            'recording_retention_days' => 'integer',
            'stripe_connect_enabled' => 'boolean',
            'fq_enabled' => 'boolean',
            'fq_api_key' => 'encrypted',
            'fq_webhook_secret' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return array<string, bool>
     */
    public function resolvedModules(): array
    {
        $defaults = ClinicModule::defaultsForFacilityType($this->facility_type ?: 'dental_clinic');
        $overrides = is_array($this->enabled_modules) ? $this->enabled_modules : [];

        $resolved = [];
        foreach ($defaults as $key => $defaultValue) {
            $resolved[$key] = array_key_exists($key, $overrides)
                ? (bool) $overrides[$key]
                : $defaultValue;
        }

        return $resolved;
    }

    public function hasModule(ClinicModule|string $module): bool
    {
        $key = $module instanceof ClinicModule ? $module->value : $module;

        return $this->resolvedModules()[$key] ?? true;
    }

    public function logoUrl(): ?string
    {
        if ($this->logo_path === null || $this->logo_path === '') {
            return null;
        }

        return route('clinics.logo', ['clinic' => $this->id, 'v' => $this->updated_at?->getTimestamp() ?? 1]);
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsToMany<User, $this, ClinicMembership>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'clinic_user')
            ->using(ClinicMembership::class)
            ->withPivot([
                'id',
                'role',
                'permissions',
                'color_hex',
                'commission_rate',
                'default_workspace',
                'is_active',
            ])
            ->withTimestamps();
    }

    /**
     * @return HasMany<ClinicMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(ClinicMembership::class);
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
