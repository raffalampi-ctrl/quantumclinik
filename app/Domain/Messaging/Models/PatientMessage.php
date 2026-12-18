<?php

namespace App\Domain\Messaging\Models;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Tenancy\Concerns\BelongsToClinic;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int|null $patient_id
 * @property int|null $appointment_id
 * @property string $channel
 * @property string $driver
 * @property string $template
 * @property string $recipient
 * @property string $body
 * @property string $status
 * @property string|null $external_id
 * @property CarbonInterface|null $sent_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Patient|null $patient
 * @property-read Appointment|null $appointment
 */
#[Fillable([
    'clinic_id',
    'patient_id',
    'appointment_id',
    'channel',
    'driver',
    'template',
    'recipient',
    'body',
    'status',
    'external_id',
    'sent_at',
])]
class PatientMessage extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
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
     * @return BelongsTo<Appointment, $this>
     */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}
