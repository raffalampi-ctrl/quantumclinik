<?php

namespace App\Domain\Growth\Models;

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
 * @property int $patient_id
 * @property int|null $appointment_id
 * @property string $status
 * @property int|null $rating
 * @property string|null $feedback_comment
 * @property bool $redirected_to_google
 * @property CarbonInterface|null $sent_at
 * @property CarbonInterface|null $responded_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Patient $patient
 * @property-read Appointment|null $appointment
 */
#[Fillable([
    'clinic_id',
    'patient_id',
    'appointment_id',
    'status',
    'rating',
    'feedback_comment',
    'redirected_to_google',
    'sent_at',
    'responded_at',
])]
class ReviewRequest extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'redirected_to_google' => 'boolean',
            'sent_at' => 'datetime',
            'responded_at' => 'datetime',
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
