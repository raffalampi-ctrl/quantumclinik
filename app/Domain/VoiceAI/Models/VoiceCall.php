<?php

namespace App\Domain\VoiceAI\Models;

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
 * @property string $provider
 * @property string $external_call_id
 * @property string $caller_phone
 * @property int|null $patient_id
 * @property int|null $appointment_id
 * @property string $direction
 * @property string $outcome
 * @property string $triage_level
 * @property int $duration_seconds
 * @property string|null $summary_ai
 * @property string|null $transcript
 * @property string|null $recording_path
 * @property array<string, mixed>|null $metadata
 * @property CarbonInterface $started_at
 * @property CarbonInterface|null $ended_at
 * @property CarbonInterface|null $callback_resolved_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Patient|null $patient
 * @property-read Appointment|null $appointment
 */
#[Fillable([
    'clinic_id',
    'provider',
    'external_call_id',
    'caller_phone',
    'patient_id',
    'appointment_id',
    'direction',
    'outcome',
    'triage_level',
    'duration_seconds',
    'summary_ai',
    'transcript',
    'recording_path',
    'metadata',
    'started_at',
    'ended_at',
    'callback_resolved_at',
])]
class VoiceCall extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'transcript' => 'encrypted',
            'metadata' => 'array',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'callback_resolved_at' => 'datetime',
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
