<?php

namespace App\Domain\Inventory\Models;

use App\Domain\Tenancy\Concerns\BelongsToClinic;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int|null $supplier_id
 * @property string $order_number
 * @property string $status
 * @property int $total_cents
 * @property CarbonInterface|null $ordered_at
 * @property CarbonInterface|null $expected_delivery_date
 * @property CarbonInterface|null $received_at
 * @property string|null $notes
 * @property int|null $created_by
 * @property int|null $received_by
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Supplier|null $supplier
 * @property-read Collection<int, PurchaseOrderItem> $items
 * @property-read User|null $creator
 */
#[Fillable([
    'clinic_id',
    'supplier_id',
    'order_number',
    'status',
    'total_cents',
    'ordered_at',
    'expected_delivery_date',
    'received_at',
    'notes',
    'created_by',
    'received_by',
])]
class PurchaseOrder extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_cents' => 'integer',
            'ordered_at' => 'datetime',
            'expected_delivery_date' => 'date',
            'received_at' => 'datetime',
        ];
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'draft' => 'Bozza',
            'ordered' => 'Inviato al Fornitore',
            'received' => 'Ricevuto in Magazzino',
            'cancelled' => 'Annullato',
            default => ucfirst($this->status),
        };
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return HasMany<PurchaseOrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
