<?php

namespace App\Domain\Inventory\Models;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Tenancy\Concerns\BelongsToClinic;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int $inventory_item_id
 * @property int|null $purchase_order_id
 * @property int|null $patient_id
 * @property string $type
 * @property int $quantity_delta
 * @property int $balance_after
 * @property string|null $lot_number
 * @property string|null $reason
 * @property int|null $recorded_by
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read InventoryItem $inventoryItem
 * @property-read User|null $recorder
 * @property-read Patient|null $patient
 */
#[Fillable([
    'clinic_id',
    'inventory_item_id',
    'purchase_order_id',
    'patient_id',
    'type',
    'quantity_delta',
    'balance_after',
    'lot_number',
    'reason',
    'recorded_by',
])]
class StockMovement extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity_delta' => 'integer',
            'balance_after' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<InventoryItem, $this>
     */
    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
