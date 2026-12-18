<?php

namespace App\Domain\Scheduling\Models;

use App\Domain\Clinical\Models\Patient;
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
 * @property int $service_id
 * @property int|null $preferred_doctor_id
 * @property array<int, int>|null $preferred_days
 * @property string $preferred_time_window
 * @property string $status
 * @property bool $is_urgent
 * @property string|null $notes
 * @property CarbonInterface|null $contacted_at
 * @property CarbonInterface|null $expires_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Patient $patient
 * @property-read Service $service
 * @property-read User|null $preferredDoctor
 */
#[Fillable([
    'clinic_id',
    'patient_id',
    'service_id',
    'preferred_doctor_id',
    'preferred_days',
    'preferred_time_window',
    'status',
    'is_urgent',
    'notes',
    'contacted_at',
    'expires_at',
])]
class WaitlistEntry extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'preferred_days' => 'array',
            'is_urgent' => 'boolean',
            'contacted_at' => 'datetime',
            'expires_at' => 'datetime',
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
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function preferredDoctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'preferred_doctor_id');
    }
}
