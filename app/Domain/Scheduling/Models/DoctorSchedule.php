<?php

namespace App\Domain\Scheduling\Models;

use App\Domain\Tenancy\Concerns\BelongsToClinic;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int $user_id
 * @property int|null $default_chair_id
 * @property int $day_of_week
 * @property string $start_time
 * @property string $end_time
 * @property bool $is_active
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read User $doctor
 * @property-read Chair|null $defaultChair
 */
#[Fillable([
    'clinic_id',
    'user_id',
    'default_chair_id',
    'day_of_week',
    'start_time',
    'end_time',
    'is_active',
])]
class DoctorSchedule extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Chair, $this>
     */
    public function defaultChair(): BelongsTo
    {
        return $this->belongsTo(Chair::class, 'default_chair_id');
    }
}
