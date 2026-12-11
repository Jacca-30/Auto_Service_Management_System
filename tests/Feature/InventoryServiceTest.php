<?php

use App\Models\Estimate;
use App\Models\EstimateItem;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Tenant;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('successfully receives inventory and creates movement', function () {
    $tenant = Tenant::factory()->create();

    $user = User::factory()->create([
        'tenant_id' => $tenant->id,
    ]);

    $this->actingAs($user);

    $item = new InventoryItem([
        'type' => 'part',
        'name' => 'Alyvos filtras',
        'unit' => 'vnt.',
        'minimum_quantity' => 2,
        'purchase_price' => 10,
    ]);

    $item->tenant_id = $tenant->id;
    $item->quantity = 3;
    $item->save();

    app(InventoryService::class)->receive(
        $item->id,
        $tenant->id,
        $user->id,
        5,
        'Testinis atsargų papildymas'
    );

    $item->refresh();

    expect((float) $item->quantity)->toBe(8.0);

    $this->assertDatabaseHas('inventory_movements', [
        'tenant_id' => $tenant->id,
        'inventory_item_id' => $item->id,
        'performed_by' => $user->id,
        'type' => 'received',
        'quantity' => '5.00',
        'notes' => 'Testinis atsargų papildymas',
    ]);
});

test('does not consume more inventory than available', function () {
    $tenant = Tenant::factory()->create();

    $user = User::factory()->create([
        'tenant_id' => $tenant->id,
    ]);

    $this->actingAs($user);

    $item = new InventoryItem([
        'type' => 'part',
        'name' => 'Oro filtras',
        'unit' => 'vnt.',
        'minimum_quantity' => 1,
        'purchase_price' => 8,
    ]);

    $item->tenant_id = $tenant->id;
    $item->quantity = 2;
    $item->save();

    $customer = \App\Models\Customer::factory()->create([
        'tenant_id' => $tenant->id,
    ]);

    $customerVehicle = \App\Models\CustomerVehicle::factory()->create([
        'customer_id' => $customer->id,
    ]);

    $repairOrder = \App\Models\RepairOrder::factory()->create([
        'tenant_id' => $tenant->id,
        'customer_vehicle_id' => $customerVehicle->id,
        'status' => 'in_repair',
    ]);

    expect(fn () => app(InventoryService::class)->consumeFromInventory(
        $item->id,
        $repairOrder->id,
        $tenant->id,
        $user->id,
        5,
        'Testinis nurašymas'
    ))->toThrow(\Illuminate\Validation\ValidationException::class);

    $item->refresh();

    expect((float) $item->quantity)->toBe(2.0);

    $this->assertDatabaseMissing('inventory_movements', [
        'inventory_item_id' => $item->id,
        'type' => 'used',
    ]);
});

test('automatically consumes inventory for an approved estimate', function () {
    $tenant = Tenant::factory()->create();

    $user = User::factory()->create([
        'tenant_id' => $tenant->id,
    ]);

    $this->actingAs($user);

    $customer = \App\Models\Customer::factory()->create([
        'tenant_id' => $tenant->id,
    ]);

    $customerVehicle = \App\Models\CustomerVehicle::factory()->create([
        'customer_id' => $customer->id,
    ]);

    $repairOrder = \App\Models\RepairOrder::factory()->create([
        'tenant_id' => $tenant->id,
        'customer_vehicle_id' => $customerVehicle->id,
        'status' => 'in_repair',
    ]);

    $item = new InventoryItem([
        'type' => 'part',
        'name' => 'Alyvos filtras',
        'unit' => 'vnt.',
        'minimum_quantity' => 1,
        'purchase_price' => 10,
    ]);

    $item->tenant_id = $tenant->id;
    $item->quantity = 5;
    $item->save();

    $estimate = new Estimate([
        'repair_order_id' => $repairOrder->id,
        'approved_at' => now(),
    ]);

    $estimate->created_by = $user->id;
    $estimate->status = 'approved';
    $estimate->is_current = true;
    $estimate->save();

    $estimateItem = new EstimateItem([
        'type' => 'part',
        'description' => 'Alyvos filtras',
        'quantity' => 2,
        'unit_price' => 10,
    ]);

    $estimateItem->inventory_item_id = $item->id;
    $estimateItem->total_price = 20;

    $estimate->items()->save($estimateItem);

    app(InventoryService::class)->consumeForRepair(
        $repairOrder->id,
        $tenant->id,
        $user->id
    );

    $item->refresh();

    expect((float) $item->quantity)->toBe(3.0);

    $this->assertDatabaseHas('inventory_movements', [
        'tenant_id' => $tenant->id,
        'inventory_item_id' => $item->id,
        'repair_order_id' => $repairOrder->id,
        'performed_by' => $user->id,
        'type' => 'used',
        'quantity' => '2.00',
    ]);
});

test('does not consume inventory without an approved current estimate', function () {
    $tenant = Tenant::factory()->create();

    $user = User::factory()->create([
        'tenant_id' => $tenant->id,
    ]);

    $this->actingAs($user);

    $customer = \App\Models\Customer::factory()->create([
        'tenant_id' => $tenant->id,
    ]);

    $customerVehicle = \App\Models\CustomerVehicle::factory()->create([
        'customer_id' => $customer->id,
    ]);

    $repairOrder = \App\Models\RepairOrder::factory()->create([
        'tenant_id' => $tenant->id,
        'customer_vehicle_id' => $customerVehicle->id,
        'status' => 'in_repair',
    ]);

    $item = new InventoryItem([
        'type' => 'part',
        'name' => 'Oro filtras',
        'unit' => 'vnt.',
        'minimum_quantity' => 1,
        'purchase_price' => 8,
    ]);

    $item->tenant_id = $tenant->id;
    $item->quantity = 5;
    $item->save();

    expect(fn () => app(InventoryService::class)->consumeForRepair(
        $repairOrder->id,
        $tenant->id,
        $user->id
    ))->toThrow(\Illuminate\Validation\ValidationException::class);

    $item->refresh();

    expect((float) $item->quantity)->toBe(5.0);

    $this->assertDatabaseMissing('inventory_movements', [
        'inventory_item_id' => $item->id,
        'type' => 'used',
    ]);
});
