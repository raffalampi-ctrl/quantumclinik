<?php

namespace App\Domain\Clinical\Models;

use App\Domain\Tenancy\Concerns\BelongsToClinic;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int $patient_id
 * @property int|null $doctor_id
 * @property int|null $sterilization_cycle_id
 * @property string $brand
 * @property string $model
 * @property string $lot_number
 * @property string|null $udi_code
 * @property string|null $tooth_fdi
 * @property CarbonInterface|null $expiry_date
 * @property CarbonInterface $implanted_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Patient $patient
 * @property-read User|null $doctor
 * @property-read SterilizationCycle|null $sterilizationCycle
 */
#[Fillable([
    'clinic_id',
    'patient_id',
    'doctor_id',
    'sterilization_cycle_id',
    'brand',
    'model',
    'lot_number',
    'udi_code',
    'tooth_fdi',
    'expiry_date',
    'implanted_at',
])]
class ImplantLotRecord extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'implanted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    /**
     * @return BelongsTo<SterilizationCycle, $this>
     */
    public function sterilizationCycle(): BelongsTo
    {
        return $this->belongsTo(SterilizationCycle::class);
    }
}
