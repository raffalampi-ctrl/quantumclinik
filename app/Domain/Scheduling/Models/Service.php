<?php

namespace App\Domain\Scheduling\Models;

use App\Domain\Tenancy\Concerns\BelongsToClinic;
use App\Models\User;
use Carbon\CarbonInterface;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $clinic_id
 * @property string $name
 * @property string|null $code
 * @property string $category
 * @property int $duration_minutes
 * @property int $buffer_minutes
 * @property int $default_price_cents
 * @property bool $is_emergency_eligible
 * @property string $color_hex
 * @property bool $is_active
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Collection<int, User> $doctors
 * @property-read Collection<int, Chair> $chairs
 */
#[Fillable([
    'clinic_id',
    'name',
    'code',
    'category',
    'duration_minutes',
    'buffer_minutes',
    'default_price_cents',
    'is_emergency_eligible',
    'color_hex',
    'is_active',
])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use BelongsToClinic, HasFactory;

    protected static function newFactory(): ServiceFactory
    {
        return ServiceFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'buffer_minutes' => 'integer',
            'default_price_cents' => 'integer',
            'is_emergency_eligible' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function totalMinutes(): int
    {
        return $this->duration_minutes + $this->buffer_minutes;
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function doctors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'doctor_service', 'service_id', 'user_id')
            ->withPivot('clinic_id')
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<Chair, $this>
     */
    public function chairs(): BelongsToMany
    {
        return $this->belongsToMany(Chair::class, 'chair_service', 'service_id', 'chair_id')
            ->withPivot('clinic_id')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
