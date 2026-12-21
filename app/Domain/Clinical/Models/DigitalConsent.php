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
 * @property int|null $treatment_plan_id
 * @property string $consent_type
 * @property string $title
 * @property string $body_text
 * @property string $status
 * @property string|null $signature_data
 * @property string|null $signer_name
 * @property CarbonInterface|null $signed_at
 * @property string|null $signed_ip
 * @property string|null $document_hash
 * @property int|null $created_by
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Patient $patient
 * @property-read TreatmentPlan|null $treatmentPlan
 * @property-read User|null $creator
 */
#[Fillable([
    'clinic_id',
    'patient_id',
    'treatment_plan_id',
    'consent_type',
    'title',
    'body_text',
    'status',
    'signature_data',
    'signer_name',
    'signed_at',
    'signed_ip',
    'document_hash',
    'created_by',
])]
class DigitalConsent extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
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

    /**
     * @return BelongsTo<TreatmentPlan, $this>
     */
    public function treatmentPlan(): BelongsTo
    {
        return $this->belongsTo(TreatmentPlan::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
