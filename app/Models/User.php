<?php

namespace App\Models;

use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\ClinicMembership;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property CarbonInterface|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonInterface|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property bool $is_super_admin
 * @property int|null $default_clinic_id
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Collection<int, Clinic> $clinics
 * @property-read Collection<int, ClinicMembership> $memberships
 */
#[Fillable(['name', 'email', 'phone', 'password', 'is_super_admin', 'default_clinic_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_super_admin' => 'boolean',
            'default_clinic_id' => 'integer',
        ];
    }

    /**
     * @return BelongsToMany<Clinic, $this, ClinicMembership>
     */
    public function clinics(): BelongsToMany
    {
        return $this->belongsToMany(Clinic::class, 'clinic_user')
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

    public function belongsToClinic(Clinic|int $clinic): bool
    {
        $clinicId = $clinic instanceof Clinic ? $clinic->id : $clinic;

        return $this->memberships()
            ->where('clinic_id', $clinicId)
            ->where('is_active', true)
            ->exists();
    }

    public function membershipFor(Clinic|int $clinic): ?ClinicMembership
    {
        $clinicId = $clinic instanceof Clinic ? $clinic->id : $clinic;

        return $this->memberships()
            ->where('clinic_id', $clinicId)
            ->where('is_active', true)
            ->first();
    }

    /**
     * @param  array<string, bool>|null  $permissions
     */
    public function attachToClinic(
        Clinic $clinic,
        ClinicRole $role,
        ?array $permissions = null,
        string $colorHex = '#0d9488',
        ?float $commissionRate = null,
        ?string $defaultWorkspace = null,
    ): ClinicMembership {
        /** @var ClinicMembership $membership */
        $membership = ClinicMembership::query()->updateOrCreate(
            [
                'clinic_id' => $clinic->id,
                'user_id' => $this->id,
            ],
            [
                'role' => $role,
                'permissions' => $permissions,
                'color_hex' => $colorHex,
                'commission_rate' => $commissionRate,
                'default_workspace' => $defaultWorkspace ?? $role->defaultWorkspace(),
                'is_active' => true,
            ],
        );

        if ($this->default_clinic_id === null) {
            $this->forceFill(['default_clinic_id' => $clinic->id])->save();
        }

        return $membership;
    }
}
