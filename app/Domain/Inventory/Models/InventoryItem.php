<?php

namespace App\Domain\Inventory\Models;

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
 * @property int|null $supplier_id
 * @property string|null $sku
 * @property string $name
 * @property string $category
 * @property string $unit
 * @property int $stock_quantity
 * @property int $reorder_level
 * @property int $reorder_quantity
 * @property int $unit_cost_cents
 * @property string|null $lot_number
 * @property CarbonInterface|null $expires_at
 * @property string|null $storage_location
 * @property bool $is_active
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Supplier|null $supplier
 * @property-read Collection<int, StockMovement> $movements
 */
#[Fillable([
    'clinic_id',
    'supplier_id',
    'sku',
    'name',
    'category',
    'unit',
    'stock_quantity',
    'reorder_level',
    'reorder_quantity',
    'unit_cost_cents',
    'lot_number',
    'expires_at',
    'storage_location',
    'is_active',
])]
class InventoryItem extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stock_quantity' => 'integer',
            'reorder_level' => 'integer',
            'reorder_quantity' => 'integer',
            'unit_cost_cents' => 'integer',
            'expires_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function isOutOfStock(): bool
    {
        return $this->stock_quantity <= 0;
    }

    public function isLowStock(): bool
    {
        return $this->stock_quantity <= $this->reorder_level;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isExpiringSoon(int $days = 30): bool
    {
        if ($this->expires_at === null || $this->isExpired()) {
            return false;
        }

        return $this->expires_at->lessThanOrEqualTo(now()->addDays($days));
    }

    public function categoryLabel(): string
    {
        return match ($this->category) {
            'anesthetics' => 'Anestetici & Farmaci',
            'composites' => 'Compositi & Conservativa',
            'implants' => 'Implantologia & Chirurgia',
            'sterilization' => 'Sterilizzazione & DPI',
            'instruments' => 'Strumentario',
            default => 'Consumabili Generali',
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
     * @return HasMany<StockMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
