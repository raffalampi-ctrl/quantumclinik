<?php

namespace App\Domain\Scheduling\Models;

use App\Domain\Tenancy\Concerns\BelongsToClinic;
use Carbon\CarbonInterface;
use Database\Factories\ChairFactory;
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
 * @property string $category
 * @property string $color_hex
 * @property int $sort_order
 * @property bool $is_active
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Collection<int, Service> $services
 * @property-read Collection<int, Appointment> $appointments
 */
#[Fillable([
    'clinic_id',
    'name',
    'category',
    'color_hex',
    'sort_order',
    'is_active',
])]
class Chair extends Model
{
    /** @use HasFactory<ChairFactory> */
    use BelongsToClinic, HasFactory;

    protected static function newFactory(): ChairFactory
    {
        return ChairFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Service, $this>
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'chair_service')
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
