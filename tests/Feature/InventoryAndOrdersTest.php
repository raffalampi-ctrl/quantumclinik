<?php

use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\PurchaseOrder;
use App\Domain\Inventory\Models\StockMovement;
use App\Domain\Inventory\Models\Supplier;
use App\Domain\Tenancy\Enums\ClinicRole;
use App\Domain\Tenancy\Models\AuditLog;
use App\Domain\Tenancy\Models\Clinic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('inventory tracks stock adjustments, generates grouped reorder orders, and auto-restocks on receipt', function (): void {
    $clinic = Clinic::factory()->create();
    $owner = User::factory()->create();
    $owner->attachToClinic($clinic, ClinicRole::Owner);

    $supplierA = Supplier::query()->create(['clinic_id' => $clinic->id, 'name' => 'Henry Schein', 'lead_time_days' => 2]);
    $supplierB = Supplier::query()->create(['clinic_id' => $clinic->id, 'name' => 'Dental Trey', 'lead_time_days' => 3]);

    $anesthetic = InventoryItem::query()->create([
        'clinic_id' => $clinic->id,
        'supplier_id' => $supplierA->id,
        'name' => 'Articaina 4%',
        'category' => 'anesthetics',
        'unit' => 'box',
        'stock_quantity' => 3,
        'reorder_level' => 3,
        'reorder_quantity' => 6,
        'unit_cost_cents' => 3500,
        'expires_at' => now()->addDays(15)->toDateString(),
    ]);

    $gloves = InventoryItem::query()->create([
        'clinic_id' => $clinic->id,
        'supplier_id' => $supplierB->id,
        'name' => 'Guanti Nitrile M',
        'category' => 'sterilization',
        'unit' => 'scatola',
        'stock_quantity' => 2,
        'reorder_level' => 5,
        'reorder_quantity' => 10,
        'unit_cost_cents' => 900,
    ]);

    expect($anesthetic->isLowStock())->toBeTrue();
    expect($anesthetic->isExpiringSoon())->toBeTrue();

    // Quick stock out (-1)
    $this->actingAs($owner)
        ->post(route('reception.inventory.items.adjust', $anesthetic), [
            'type' => 'out',
            'quantity' => 1,
            'reason' => 'Uso poltrona 1',
        ])
        ->assertRedirect();

    expect($anesthetic->fresh()->stock_quantity)->toBe(2);
    expect(StockMovement::query()->withoutGlobalScope('clinic')->where('inventory_item_id', $anesthetic->id)->count())->toBe(1);

    // 1-click reorder low stock -> creates 2 orders (1 per supplier)
    $this->actingAs($owner)
        ->post(route('reception.inventory.orders.reorder'))
        ->assertRedirect();

    $orders = PurchaseOrder::query()->withoutGlobalScope('clinic')->where('clinic_id', $clinic->id)->get();
    expect($orders)->toHaveCount(2);

    // Receive order for supplierA -> anesthetic stock goes from 2 -> 8 (+6)
    $orderA = $orders->firstWhere('supplier_id', $supplierA->id);
    expect($orderA)->not->toBeNull();

    $this->actingAs($owner)
        ->post(route('reception.inventory.orders.receive', $orderA))
        ->assertRedirect();

    expect($orderA->fresh()->status)->toBe('received');
    expect($anesthetic->fresh()->stock_quantity)->toBe(8);
    expect(AuditLog::query()->withoutGlobalScope('clinic')->where('action', 'purchase_order_received')->exists())->toBeTrue();
});

test('inventory enforces strict clinic tenant isolation', function (): void {
    $clinicA = Clinic::factory()->create();
    $clinicB = Clinic::factory()->create();

    $ownerA = User::factory()->create();
    $ownerA->attachToClinic($clinicA, ClinicRole::Owner);

    $itemB = InventoryItem::query()->create([
        'clinic_id' => $clinicB->id,
        'name' => 'Materiale Riservato Clinica B',
        'category' => 'consumables',
        'unit' => 'pz',
        'stock_quantity' => 10,
        'reorder_level' => 2,
        'reorder_quantity' => 5,
    ]);

    $this->actingAs($ownerA)
        ->get(route('reception.inventory'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('reception/inventory')
            ->has('items', 0));

    $this->actingAs($ownerA)
        ->post(route('reception.inventory.items.adjust', $itemB), [
            'type' => 'out',
            'quantity' => 1,
        ])
        ->assertNotFound();
});
