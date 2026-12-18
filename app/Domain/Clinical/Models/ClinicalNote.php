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
 * @property int $patient_id
 * @property int|null $appointment_id
 * @property int|null $doctor_id
 * @property string $body
 * @property string|null $raw_audio_path
 * @property string|null $ai_transcript
 * @property string|null $handover_task_text
 * @property CarbonInterface|null $handover_completed_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Patient $patient
 * @property-read User|null $doctor
 * @property-read Appointment|null $appointment
 */
#[Fillable([
    'clinic_id',
    'patient_id',
    'appointment_id',
    'doctor_id',
    'body',
    'raw_audio_path',
    'ai_transcript',
    'handover_task_text',
    'handover_completed_at',
])]
class ClinicalNote extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'body' => 'encrypted',
            'ai_transcript' => 'encrypted',
            'handover_completed_at' => 'datetime',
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
     * @return BelongsTo<Appointment, $this>
     */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}
