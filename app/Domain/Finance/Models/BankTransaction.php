<?php

namespace App\Domain\Finance\Models;

use App\Domain\Clinical\Models\Payment;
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
 * @property string $provider
 * @property string|null $external_id
 * @property CarbonInterface $booking_date
 * @property int $amount_cents
 * @property int $fee_cents
 * @property string $channel
 * @property string|null $counterparty_name
 * @property string|null $counterparty_iban
 * @property string|null $description
 * @property string $status
 * @property int|null $reconciled_by
 * @property CarbonInterface|null $reconciled_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Collection<int, Payment> $payments
 * @property-read User|null $reconciler
 */
#[Fillable([
    'clinic_id',
    'provider',
    'external_id',
    'booking_date',
    'amount_cents',
    'fee_cents',
    'channel',
    'counterparty_name',
    'counterparty_iban',
    'description',
    'status',
    'reconciled_by',
    'reconciled_at',
])]
class BankTransaction extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'amount_cents' => 'integer',
            'fee_cents' => 'integer',
            'reconciled_at' => 'datetime',
        ];
    }

    public function channelLabel(): string
    {
        return match ($this->channel) {
            'bank_transfer' => 'Bonifico SEPA',
            'pos_batch' => 'Lotto POS',
            'stripe' => 'Stripe Connect',
            default => 'Altro Movimento',
        };
    }

    /**
     * @return BelongsToMany<Payment, $this>
     */
    public function payments(): BelongsToMany
    {
        return $this->belongsToMany(Payment::class, 'bank_transaction_payment')
            ->withPivot(['clinic_id', 'matched_amount_cents'])
            ->withTimestamps();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reconciler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reconciled_by');
    }
}
