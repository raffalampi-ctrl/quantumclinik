<?php

namespace App\Domain\Growth\Models;

use App\Domain\Clinical\Models\Payment;
use App\Domain\Tenancy\Concerns\BelongsToClinic;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int $installment_plan_id
 * @property int $number
 * @property int $amount_cents
 * @property CarbonInterface $due_date
 * @property string $status
 * @property CarbonInterface|null $paid_at
 * @property int|null $payment_id
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read InstallmentPlan $plan
 * @property-read Payment|null $payment
 */
#[Fillable([
    'clinic_id',
    'installment_plan_id',
    'number',
    'amount_cents',
    'due_date',
    'status',
    'paid_at',
    'payment_id',
])]
class Installment extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'amount_cents' => 'integer',
            'due_date' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<InstallmentPlan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(InstallmentPlan::class, 'installment_plan_id');
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
