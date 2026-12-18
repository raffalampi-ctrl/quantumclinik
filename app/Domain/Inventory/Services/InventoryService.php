<?php

namespace App\Domain\Inventory\Services;

use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\PurchaseOrder;
use App\Domain\Inventory\Models\PurchaseOrderItem;
use App\Domain\Inventory\Models\StockMovement;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Services\AuditLogger;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class InventoryService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function adjustStock(
        InventoryItem $item,
        string $type,
        int $quantity,
        ?string $reason = null,
        ?User $actor = null,
        ?int $patientId = null,
        ?int $purchaseOrderId = null,
    ): StockMovement {
        /** @var StockMovement $movement */
        $movement = DB::transaction(function () use (
            $item,
            $type,
            $quantity,
            $reason,
            $actor,
            $patientId,
            $purchaseOrderId,
        ): StockMovement {
            /** @var InventoryItem $locked */
            $locked = InventoryItem::query()
                ->withoutGlobalScope('clinic')
                ->whereKey($item->id)
                ->lockForUpdate()
                ->firstOrFail();

            $delta = match ($type) {
                'in' => abs($quantity),
                'out' => -abs($quantity),
                default => $quantity,
            };

            $nextBalance = max(0, $locked->stock_quantity + $delta);
            $actualDelta = $nextBalance - $locked->stock_quantity;

            $locked->forceFill(['stock_quantity' => $nextBalance])->save();

            return StockMovement::query()->create([
                'clinic_id' => $locked->clinic_id,
                'inventory_item_id' => $locked->id,
                'purchase_order_id' => $purchaseOrderId,
                'patient_id' => $patientId,
                'type' => $type,
                'quantity_delta' => $actualDelta,
                'balance_after' => $nextBalance,
                'lot_number' => $locked->lot_number,
                'reason' => $reason,
                'recorded_by' => $actor?->id,
            ]);
        });

        return $movement;
    }

    /**
     * Genera automaticamente ordini di riordino raggruppati per fornitore per tutti gli articoli sotto scorta minima.
     *
     * @return Collection<int, PurchaseOrder>
     */
    public function createReorderOrdersFromLowStock(Clinic $clinic, User $actor): Collection
    {
        $lowStockItems = InventoryItem::query()
            ->forClinic($clinic)
            ->with('supplier')
            ->where('is_active', true)
            ->whereColumn('stock_quantity', '<=', 'reorder_level')
            ->get();

        if ($lowStockItems->isEmpty()) {
            return collect();
        }

        $grouped = $lowStockItems->groupBy(static fn (InventoryItem $item): string => (string) ($item->supplier_id ?? 'none'));
        $createdOrders = collect();

        DB::transaction(function () use ($clinic, $actor, $grouped, &$createdOrders): void {
            foreach ($grouped as $items) {
                /** @var InventoryItem $first */
                $first = $items->first();
                $supplier = $first->supplier;
                $leadDays = $supplier !== null ? max(1, $supplier->lead_time_days) : 3;

                $order = PurchaseOrder::query()->create([
                    'clinic_id' => $clinic->id,
                    'supplier_id' => $supplier?->id,
                    'order_number' => 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                    'status' => 'ordered',
                    'total_cents' => 0,
                    'ordered_at' => now(),
                    'expected_delivery_date' => now()->addDays($leadDays)->toDateString(),
                    'notes' => 'Riordino automatico generato dagli articoli sotto scorta minima.',
                    'created_by' => $actor->id,
                ]);

                $totalCents = 0;

                foreach ($items as $item) {
                    $qty = max(1, $item->reorder_quantity);
                    $lineTotal = $qty * $item->unit_cost_cents;
                    $totalCents += $lineTotal;

                    PurchaseOrderItem::query()->create([
                        'clinic_id' => $clinic->id,
                        'purchase_order_id' => $order->id,
                        'inventory_item_id' => $item->id,
                        'quantity_ordered' => $qty,
                        'quantity_received' => 0,
                        'unit_cost_cents' => $item->unit_cost_cents,
                    ]);
                }

                $order->forceFill(['total_cents' => $totalCents])->save();
                $createdOrders->push($order);
            }
        });

        $this->auditLogger->record(
            action: 'inventory_reorder_created',
            auditable: $clinic,
            metadata: ['orders_count' => $createdOrders->count()],
            user: $actor,
            clinicId: $clinic->id,
        );

        return $createdOrders;
    }

    /**
     * Segna l'ordine come ricevuto e ricarica automaticamente il magazzino per ogni riga.
     */
    public function receivePurchaseOrder(PurchaseOrder $order, User $actor): PurchaseOrder
    {
        if ($order->status === 'received') {
            return $order;
        }

        $order->load(['items.inventoryItem']);

        DB::transaction(function () use ($order, $actor): void {
            foreach ($order->items as $line) {
                $qty = $line->quantity_ordered;

                $this->adjustStock(
                    item: $line->inventoryItem,
                    type: 'in',
                    quantity: $qty,
                    reason: "Carico da ordine {$order->order_number}",
                    actor: $actor,
                    purchaseOrderId: $order->id,
                );

                $line->forceFill(['quantity_received' => $qty])->save();

                if ($line->lot_number !== null || $line->expires_at !== null) {
                    $line->inventoryItem->forceFill([
                        'lot_number' => $line->lot_number ?? $line->inventoryItem->lot_number,
                        'expires_at' => $line->expires_at ?? $line->inventoryItem->expires_at,
                    ])->save();
                }
            }

            $order->forceFill([
                'status' => 'received',
                'received_at' => now(),
                'received_by' => $actor->id,
            ])->save();
        });

        $this->auditLogger->record(
            action: 'purchase_order_received',
            auditable: $order,
            metadata: ['order_number' => $order->order_number, 'total_cents' => $order->total_cents],
            user: $actor,
            clinicId: $order->clinic_id,
        );

        return $order->refresh();
    }
}
