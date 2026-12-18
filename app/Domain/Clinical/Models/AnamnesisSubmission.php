<?php

namespace App\Domain\Clinical\Models;

use App\Domain\Tenancy\Concerns\BelongsToClinic;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int $patient_id
 * @property array<string, mixed> $answers
 * @property string $signature_name
 * @property string|null $signature_data
 * @property bool $privacy_accepted
 * @property CarbonInterface $signed_at
 * @property string|null $signed_ip
 * @property string $source
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Patient $patient
 */
#[Fillable([
    'clinic_id',
    'patient_id',
    'answers',
    'signature_name',
    'signature_data',
    'privacy_accepted',
    'signed_at',
    'signed_ip',
    'source',
])]
class AnamnesisSubmission extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'answers' => 'encrypted:array',
            'privacy_accepted' => 'boolean',
            'signed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
