<?php

namespace App\Domain\Growth\Models;

use App\Domain\Clinical\Models\DigitalConsent;
use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Models\TreatmentPlan;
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
 * @property string $title
 * @property string|null $teeth_fdi
 * @property string $status
 * @property string|null $selected_tier
 * @property int $selected_installments
 * @property array<int, array{
 *     tier: string,
 *     name: string,
 *     badge: string,
 *     description: string,
 *     warranty_years: int,
 *     duration_weeks: int,
 *     total_cents: int,
 *     items: array<int, array{title: string, price_cents: int}>
 * }> $options
 * @property string|null $accepted_signature_data
 * @property CarbonInterface|null $accepted_at
 * @property int|null $treatment_plan_id
 * @property int|null $installment_plan_id
 * @property int|null $digital_consent_id
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Patient $patient
 * @property-read User|null $doctor
 * @property-read TreatmentPlan|null $treatmentPlan
 * @property-read InstallmentPlan|null $installmentPlan
 * @property-read DigitalConsent|null $digitalConsent
 */
#[Fillable([
    'clinic_id',
    'patient_id',
    'doctor_id',
    'title',
    'teeth_fdi',
    'status',
    'selected_tier',
    'selected_installments',
    'options',
    'accepted_signature_data',
    'accepted_at',
    'treatment_plan_id',
    'installment_plan_id',
    'digital_consent_id',
])]
class MultiOptionQuote extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'selected_installments' => 'integer',
            'options' => 'array',
            'accepted_at' => 'datetime',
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
     * @return BelongsTo<TreatmentPlan, $this>
     */
    public function treatmentPlan(): BelongsTo
    {
        return $this->belongsTo(TreatmentPlan::class);
    }

    /**
     * @return BelongsTo<InstallmentPlan, $this>
     */
    public function installmentPlan(): BelongsTo
    {
        return $this->belongsTo(InstallmentPlan::class);
    }

    /**
     * @return BelongsTo<DigitalConsent, $this>
     */
    public function digitalConsent(): BelongsTo
    {
        return $this->belongsTo(DigitalConsent::class);
    }
}
