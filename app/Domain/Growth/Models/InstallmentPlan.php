<?php

namespace App\Domain\Growth\Models;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Clinical\Models\TreatmentPlan;
use App\Domain\Tenancy\Concerns\BelongsToClinic;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int $patient_id
 * @property int|null $treatment_plan_id
 * @property string $title
 * @property int $total_cents
 * @property int $deposit_cents
 * @property int $installments_count
 * @property string $provider
 * @property string $status
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Patient $patient
 * @property-read TreatmentPlan|null $treatmentPlan
 * @property-read Collection<int, Installment> $installments
 */
#[Fillable([
    'clinic_id',
    'patient_id',
    'treatment_plan_id',
    'title',
    'total_cents',
    'deposit_cents',
    'installments_count',
    'provider',
    'status',
])]
class InstallmentPlan extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_cents' => 'integer',
            'deposit_cents' => 'integer',
            'installments_count' => 'integer',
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
     * @return HasMany<Installment, $this>
     */
    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class)->orderBy('number');
    }
}
