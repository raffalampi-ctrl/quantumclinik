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
 * @property string|null $template_key
 * @property string $title
 * @property array<int, array{drug: string, dosage: string, duration: string}> $medications
 * @property string|null $post_op_instructions
 * @property CarbonInterface $issued_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Patient $patient
 * @property-read User|null $doctor
 */
#[Fillable([
    'clinic_id',
    'patient_id',
    'doctor_id',
    'template_key',
    'title',
    'medications',
    'post_op_instructions',
    'issued_at',
])]
class Prescription extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'medications' => 'array',
            'issued_at' => 'datetime',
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
}
