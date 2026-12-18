<?php

namespace App\Domain\Clinical\Models;

use App\Domain\Finance\Models\BankTransaction;
use App\Domain\Tenancy\Concerns\BelongsToClinic;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int $patient_id
 * @property int|null $treatment_plan_id
 * @property int $amount_cents
 * @property string $method
 * @property bool $is_traceable
 * @property string $sts_status
 * @property string $reconciliation_status
 * @property CarbonInterface|null $reconciled_at
 * @property CarbonInterface $paid_at
 * @property string|null $receipt_reference
 * @property string|null $external_payment_id
 * @property string|null $notes
 * @property int|null $recorded_by
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Patient $patient
 * @property-read TreatmentPlan|null $treatmentPlan
 * @property-read User|null $recorder
 * @property-read Collection<int, BankTransaction> $bankTransactions
 */
#[Fillable([
    'clinic_id',
    'patient_id',
    'treatment_plan_id',
    'amount_cents',
    'method',
    'is_traceable',
    'sts_status',
    'reconciliation_status',
    'reconciled_at',
    'paid_at',
    'receipt_reference',
    'external_payment_id',
    'notes',
    'recorded_by',
])]
class Payment extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'is_traceable' => 'boolean',
            'reconciled_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public static function isMethodTraceable(string $method): bool
    {
        return $method !== 'cash';
    }

    public function methodLabel(): string
    {
        return match ($this->method) {
            'card' => 'POS / Carta',
            'bank_transfer' => 'Bonifico Bancario',
            'stripe' => 'Stripe Connect (Online)',
            'financing' => 'Finanziamento',
            'cash' => 'Contanti (Non detraibile)',
            default => ucfirst($this->method),
        };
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
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return BelongsToMany<BankTransaction, $this>
     */
    public function bankTransactions(): BelongsToMany
    {
        return $this->belongsToMany(BankTransaction::class, 'bank_transaction_payment')
            ->withPivot(['clinic_id', 'matched_amount_cents'])
            ->withTimestamps();
    }
}
