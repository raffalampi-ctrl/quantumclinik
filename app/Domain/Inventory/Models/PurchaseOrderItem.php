<?php

namespace App\Domain\Inventory\Models;

use App\Domain\Tenancy\Concerns\BelongsToClinic;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int $purchase_order_id
 * @property int $inventory_item_id
 * @property int $quantity_ordered
 * @property int $quantity_received
 * @property int $unit_cost_cents
 * @property string|null $lot_number
 * @property CarbonInterface|null $expires_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read PurchaseOrder $purchaseOrder
 * @property-read InventoryItem $inventoryItem
 */
#[Fillable([
    'clinic_id',
    'purchase_order_id',
    'inventory_item_id',
    'quantity_ordered',
    'quantity_received',
    'unit_cost_cents',
    'lot_number',
    'expires_at',
])]
class PurchaseOrderItem extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity_ordered' => 'integer',
            'quantity_received' => 'integer',
            'unit_cost_cents' => 'integer',
            'expires_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<PurchaseOrder, $this>
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    /**
     * @return BelongsTo<InventoryItem, $this>
     */
    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
