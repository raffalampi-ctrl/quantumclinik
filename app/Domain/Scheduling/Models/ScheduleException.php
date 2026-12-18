<?php

namespace App\Domain\Scheduling\Models;

use App\Domain\Scheduling\Enums\ScheduleExceptionType;
use App\Domain\Tenancy\Concerns\BelongsToClinic;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int|null $user_id
 * @property int|null $chair_id
 * @property ScheduleExceptionType $type
 * @property CarbonInterface $starts_at
 * @property CarbonInterface $ends_at
 * @property int|null $auto_release_hours_before
 * @property string|null $reason
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read User|null $doctor
 * @property-read Chair|null $chair
 */
#[Fillable([
    'clinic_id',
    'user_id',
    'chair_id',
    'type',
    'starts_at',
    'ends_at',
    'auto_release_hours_before',
    'reason',
])]
class ScheduleException extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ScheduleExceptionType::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'auto_release_hours_before' => 'integer',
        ];
    }

    public function isReleasedForRoutine(CarbonInterface $referenceTime): bool
    {
        if ($this->type !== ScheduleExceptionType::EmergencyBuffer) {
            return false;
        }

        if ($this->auto_release_hours_before === null) {
            return false;
        }

        return $referenceTime->greaterThanOrEqualTo(
            $this->starts_at->subHours($this->auto_release_hours_before),
        );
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
    public function chair(): BelongsTo
    {
        return $this->belongsTo(Chair::class);
    }
}
