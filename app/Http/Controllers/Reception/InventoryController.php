<?php

namespace App\Http\Controllers\Reception;

use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\PurchaseOrder;
use App\Domain\Inventory\Models\PurchaseOrderItem;
use App\Domain\Inventory\Models\StockMovement;
use App\Domain\Inventory\Models\Supplier;
use App\Domain\Inventory\Services\InventoryService;
use App\Domain\Tenancy\ClinicContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function index(Request $request, ClinicContext $clinicContext): Response
    {
        $clinicContext->require();
        $filter = $request->string('filter', 'all')->toString();
        $search = trim($request->string('q')->toString());

        $allItems = InventoryItem::query()
            ->with('supplier:id,name')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $lowStockCount = $allItems->filter(static fn (InventoryItem $i): bool => $i->isLowStock())->count();
        $expiringCount = $allItems->filter(static fn (InventoryItem $i): bool => $i->isExpired() || $i->isExpiringSoon())->count();
        $totalValueCents = (int) $allItems->sum(static fn (InventoryItem $i): int => $i->stock_quantity * $i->unit_cost_cents);

        $filteredItems = $allItems
            ->filter(static function (InventoryItem $item) use ($filter, $search): bool {
                if ($filter === 'low_stock' && ! $item->isLowStock()) {
                    return false;
                }
                if ($filter === 'expiring' && ! ($item->isExpired() || $item->isExpiringSoon())) {
                    return false;
                }
                if ($search !== '') {
                    $needle = mb_strtolower($search);
                    $haystack = mb_strtolower($item->name.' '.($item->sku ?? '').' '.($item->lot_number ?? ''));

                    return str_contains($haystack, $needle);
                }

                return true;
            })
            ->map(static fn (InventoryItem $item): array => [
                'id' => $item->id,
                'sku' => $item->sku,
                'name' => $item->name,
                'category' => $item->category,
                'category_label' => $item->categoryLabel(),
                'unit' => $item->unit,
                'stock_quantity' => $item->stock_quantity,
                'reorder_level' => $item->reorder_level,
                'reorder_quantity' => $item->reorder_quantity,
                'unit_cost_cents' => $item->unit_cost_cents,
                'lot_number' => $item->lot_number,
                'expires_at' => $item->expires_at?->format('Y-m-d'),
                'storage_location' => $item->storage_location,
                'supplier_id' => $item->supplier_id,
                'supplier_name' => $item->supplier !== null ? $item->supplier->name : null,
                'is_out_of_stock' => $item->isOutOfStock(),
                'is_low_stock' => $item->isLowStock(),
                'is_expired' => $item->isExpired(),
                'is_expiring_soon' => $item->isExpiringSoon(),
            ])
            ->values();

        $suppliers = Supplier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(static fn (Supplier $s): array => [
                'id' => $s->id,
                'name' => $s->name,
                'email' => $s->email,
                'phone' => $s->phone,
                'lead_time_days' => $s->lead_time_days,
            ])
            ->values();

        $orders = PurchaseOrder::query()
            ->with(['supplier:id,name', 'items.inventoryItem:id,name,unit'])
            ->latest('created_at')
            ->limit(25)
            ->get()
            ->map(static fn (PurchaseOrder $order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'supplier_name' => $order->supplier !== null ? $order->supplier->name : 'Fornitore generico',
                'status' => $order->status,
                'status_label' => $order->statusLabel(),
                'total_cents' => $order->total_cents,
                'expected_delivery_date' => $order->expected_delivery_date?->format('Y-m-d'),
                'ordered_at' => $order->ordered_at?->toIso8601String(),
                'received_at' => $order->received_at?->toIso8601String(),
                'notes' => $order->notes,
                'items' => $order->items->map(static fn (PurchaseOrderItem $line): array => [
                    'id' => $line->id,
                    'item_name' => $line->inventoryItem->name,
                    'unit' => $line->inventoryItem->unit,
                    'quantity_ordered' => $line->quantity_ordered,
                    'quantity_received' => $line->quantity_received,
                    'unit_cost_cents' => $line->unit_cost_cents,
                ])->values()->all(),
            ])
            ->values();

        $recentMovements = StockMovement::query()
            ->with(['inventoryItem:id,name,unit', 'recorder:id,name'])
            ->latest('created_at')
            ->limit(20)
            ->get()
            ->map(static fn (StockMovement $m): array => [
                'id' => $m->id,
                'item_name' => $m->inventoryItem->name,
                'unit' => $m->inventoryItem->unit,
                'type' => $m->type,
                'quantity_delta' => $m->quantity_delta,
                'balance_after' => $m->balance_after,
                'reason' => $m->reason,
                'recorder_name' => $m->recorder !== null ? $m->recorder->name : 'Sistema',
                'created_at' => $m->created_at?->toIso8601String(),
            ])
            ->values();

        return Inertia::render('reception/inventory', [
            'filter' => $filter,
            'search' => $search,
            'stats' => [
                'total_skus' => $allItems->count(),
                'low_stock_count' => $lowStockCount,
                'expiring_count' => $expiringCount,
                'open_orders_count' => $orders->whereIn('status', ['draft', 'ordered'])->count(),
                'total_value_cents' => $totalValueCents,
            ],
            'items' => $filteredItems,
            'suppliers' => $suppliers,
            'orders' => $orders,
            'recentMovements' => $recentMovements,
        ]);
    }

    public function storeSupplier(Request $request, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'lead_time_days' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        Supplier::query()->create([
            'clinic_id' => $clinic->id,
            'name' => (string) $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'lead_time_days' => (int) ($validated['lead_time_days'] ?? 2),
            'is_active' => true,
        ]);

        return back();
    }

    public function storeItem(Request $request, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'supplier_id' => ['nullable', 'integer'],
            'sku' => ['nullable', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', 'in:consumables,anesthetics,composites,implants,sterilization,instruments'],
            'unit' => ['required', 'string', 'max:32'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'reorder_level' => ['required', 'integer', 'min:0', 'max:100000'],
            'reorder_quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_cost_eur' => ['required', 'numeric', 'min:0', 'max:50000'],
            'lot_number' => ['nullable', 'string', 'max:64'],
            'expires_at' => ['nullable', 'date'],
            'storage_location' => ['nullable', 'string', 'max:120'],
        ]);

        InventoryItem::query()->create([
            'clinic_id' => $clinic->id,
            'supplier_id' => isset($validated['supplier_id']) ? (int) $validated['supplier_id'] : null,
            'sku' => $validated['sku'] ?? null,
            'name' => (string) $validated['name'],
            'category' => (string) $validated['category'],
            'unit' => (string) $validated['unit'],
            'stock_quantity' => (int) $validated['stock_quantity'],
            'reorder_level' => (int) $validated['reorder_level'],
            'reorder_quantity' => (int) $validated['reorder_quantity'],
            'unit_cost_cents' => (int) round(((float) $validated['unit_cost_eur']) * 100),
            'lot_number' => $validated['lot_number'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'storage_location' => $validated['storage_location'] ?? null,
            'is_active' => true,
        ]);

        return back();
    }

    public function adjustStock(
        Request $request,
        InventoryItem $inventoryItem,
        InventoryService $inventoryService,
    ): RedirectResponse {
        $validated = $request->validate([
            'type' => ['required', 'in:in,out,adjustment'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $inventoryService->adjustStock(
            item: $inventoryItem,
            type: (string) $validated['type'],
            quantity: (int) $validated['quantity'],
            reason: $validated['reason'] ?? ($validated['type'] === 'out' ? 'Scarico uso poltrona' : 'Carico manuale magazzino'),
            actor: $actor,
        );

        return back();
    }

    public function reorderLowStock(
        Request $request,
        ClinicContext $clinicContext,
        InventoryService $inventoryService,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        $inventoryService->createReorderOrdersFromLowStock($clinicContext->require(), $actor);

        return back();
    }

    public function storePurchaseOrder(Request $request, ClinicContext $clinicContext): RedirectResponse
    {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'inventory_item_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var InventoryItem $item */
        $item = InventoryItem::query()->with('supplier')->whereKey((int) $validated['inventory_item_id'])->firstOrFail();
        /** @var User $actor */
        $actor = $request->user();

        $qty = (int) $validated['quantity'];
        $totalCents = $qty * $item->unit_cost_cents;
        $leadDays = $item->supplier !== null ? max(1, $item->supplier->lead_time_days) : 2;

        $order = PurchaseOrder::query()->create([
            'clinic_id' => $clinic->id,
            'supplier_id' => $item->supplier_id,
            'order_number' => 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
            'status' => 'ordered',
            'total_cents' => $totalCents,
            'ordered_at' => now(),
            'expected_delivery_date' => now()->addDays($leadDays)->toDateString(),
            'notes' => $validated['notes'] ?? null,
            'created_by' => $actor->id,
        ]);

        PurchaseOrderItem::query()->create([
            'clinic_id' => $clinic->id,
            'purchase_order_id' => $order->id,
            'inventory_item_id' => $item->id,
            'quantity_ordered' => $qty,
            'quantity_received' => 0,
            'unit_cost_cents' => $item->unit_cost_cents,
        ]);

        return back();
    }

    public function receivePurchaseOrder(
        Request $request,
        PurchaseOrder $purchaseOrder,
        InventoryService $inventoryService,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        $inventoryService->receivePurchaseOrder($purchaseOrder, $actor);

        return back();
    }
}
