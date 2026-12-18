<?php

namespace App\Domain\Tenancy\Models;

use App\Domain\Tenancy\Enums\ClinicPermission;
use App\Domain\Tenancy\Enums\ClinicRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int $user_id
 * @property ClinicRole $role
 * @property array<string, bool>|null $permissions
 * @property string $color_hex
 * @property string|null $commission_rate
 * @property string $default_workspace
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Clinic $clinic
 * @property-read User $user
 */
#[Fillable([
    'clinic_id',
    'user_id',
    'role',
    'permissions',
    'color_hex',
    'commission_rate',
    'default_workspace',
    'is_active',
])]
class ClinicMembership extends Pivot
{
    protected $table = 'clinic_user';

    public $incrementing = true;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => ClinicRole::class,
            'permissions' => 'array',
            'commission_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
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

    /**
     * @return array<string, bool>
     */
    public function resolvedPermissions(): array
    {
        $defaults = $this->role->defaultPermissions();
        $overrides = is_array($this->permissions) ? $this->permissions : [];

        return array_merge($defaults, array_map(
            static fn (mixed $value): bool => (bool) $value,
            $overrides,
        ));
    }

    public function hasPermission(ClinicPermission|string $permission): bool
    {
        $key = $permission instanceof ClinicPermission ? $permission->value : $permission;

        return $this->resolvedPermissions()[$key] ?? false;
    }
}
