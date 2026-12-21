<?php

namespace App\Domain\Clinical\Models;

use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Tenancy\Concerns\BelongsToClinic;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int $appointment_id
 * @property bool $chair_disinfected
 * @property bool $sterile_kit_verified
 * @property bool $consent_verified
 * @property bool $radiograph_ready
 * @property string|null $sterilization_barcode
 * @property int|null $prepared_by
 * @property CarbonInterface|null $completed_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Appointment $appointment
 * @property-read User|null $preparer
 */
#[Fillable([
    'clinic_id',
    'appointment_id',
    'chair_disinfected',
    'sterile_kit_verified',
    'consent_verified',
    'radiograph_ready',
    'sterilization_barcode',
    'prepared_by',
    'completed_at',
])]
class ChairPrepChecklist extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'chair_disinfected' => 'boolean',
            'sterile_kit_verified' => 'boolean',
            'consent_verified' => 'boolean',
            'radiograph_ready' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Appointment, $this>
     */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }
}
