<?php

namespace App\Domain\Clinical\Models;

use App\Domain\Scheduling\Models\Service;
use App\Domain\Tenancy\Concerns\BelongsToClinic;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int $treatment_plan_id
 * @property int|null $service_id
 * @property int|null $performed_by
 * @property string|null $tooth_fdi
 * @property string $title
 * @property int $price_cents
 * @property string $status
 * @property CarbonInterface|null $completed_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read TreatmentPlan $treatmentPlan
 * @property-read Service|null $service
 * @property-read User|null $performer
 */
#[Fillable([
    'clinic_id',
    'treatment_plan_id',
    'service_id',
    'performed_by',
    'tooth_fdi',
    'title',
    'price_cents',
    'status',
    'completed_at',
])]
class TreatmentPlanItem extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<TreatmentPlan, $this>
     */
    public function treatmentPlan(): BelongsTo
    {
        return $this->belongsTo(TreatmentPlan::class);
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
    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
