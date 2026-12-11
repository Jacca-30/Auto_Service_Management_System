<?php

use App\Models\Tenant;
use App\Models\User;
use App\Models\Customer;
use App\Models\CustomerVehicle;
use App\Models\RepairOrder;
use App\Models\Estimate;
use App\Models\EstimateItem;
use App\Models\InventoryItem;
use App\Services\RepairOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->tenant = Tenant::factory()->create();

    $this->user = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'role' => 'employee',
    ]);

    $this->actingAs($this->user);

    $customer = Customer::factory()->create([
        'tenant_id' => $this->tenant->id,
    ]);

    $customerVehicle = CustomerVehicle::factory()->create([
        'customer_id' => $customer->id,
    ]);

    $this->repairOrder = RepairOrder::factory()->create([
        'tenant_id' => $this->tenant->id,
        'customer_vehicle_id' => $customerVehicle->id,
        'status' => 'pending',
    ]);

    $this->service = app(RepairOrderService::class);
});

//uzsakymo priemimas
test('pending repair order can be accepted', function () {
    $result = $this->service->accept(
        $this->repairOrder,
        $this->user->id
    );

    expect($result)->toBeTrue();

    $this->assertDatabaseHas('repair_orders', [
        'id' => $this->repairOrder->id,
        'status' => 'accepted',
        'assigned_to' => $this->user->id,
    ]);
});

test('non pending repair order cannot be accepted', function () {
    $this->repairOrder->status = 'declined';
    $this->repairOrder->save();

    $result = $this->service->accept(
        $this->repairOrder,
        $this->user->id
    );

    expect($result)->toBeFalse();

    $this->assertDatabaseHas('repair_orders', [
        'id' => $this->repairOrder->id,
        'status' => 'declined',
        'assigned_to' => null,
    ]);
});

//uzsakymo atmetimas
test('pending repair order can be declined', function () {
    $result = $this->service->decline(
        $this->repairOrder
    );

    expect($result)->toBeTrue();

    $this->assertDatabaseHas('repair_orders', [
        'id' => $this->repairOrder->id,
        'status' => 'declined',
    ]);
});

test('non pending repair order cannot be declined', function () {
    $this->repairOrder->status = 'accepted';
    $this->repairOrder->save();

    $result = $this->service->decline(
        $this->repairOrder
    );

    expect($result)->toBeFalse();

    $this->assertDatabaseHas('repair_orders', [
        'id' => $this->repairOrder->id,
        'status' => 'accepted',
    ]);
});

//neleistino remonto uzbaigitmo testas
test('pending repair order cannot be completed', function () {
    $result = $this->service->complete(
        $this->repairOrder->id,
        $this->tenant->id,
        $this->user->id
    );

    expect($result)->toBeFalse();

    $this->assertDatabaseHas('repair_orders', [
        'id' => $this->repairOrder->id,
        'status' => 'pending',
    ]);
});

//InventoryService integracinis testas
test('repair order can be completed and inventory is consumed', function () {
    $this->repairOrder->status = 'in_repair';
    $this->repairOrder->save();

    $item = new InventoryItem([
        'type' => 'part',
        'name' => 'Alyvos filtras',
        'unit' => 'vnt.',
        'minimum_quantity' => 1,
        'purchase_price' => 10,
    ]);

    $item->tenant_id = $this->tenant->id;
    $item->quantity = 5;
    $item->save();

    $estimate = new Estimate([
        'repair_order_id' => $this->repairOrder->id,
        'approved_at' => now(),
    ]);

    $estimate->created_by = $this->user->id;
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

    $result = $this->service->complete(
        $this->repairOrder->id,
        $this->tenant->id,
        $this->user->id
    );

    expect($result)->toBeTrue()
        ->and($this->repairOrder->refresh()->status)
        ->toBe('completed')
        ->and((float)$item->refresh()->quantity)
        ->toBe(3.0);

    $this->assertDatabaseHas('inventory_movements', [
        'tenant_id' => $this->tenant->id,
        'inventory_item_id' => $item->id,
        'repair_order_id' => $this->repairOrder->id,
        'performed_by' => $this->user->id,
        'type' => 'used',
        'quantity' => '2.00',
    ]);
});
