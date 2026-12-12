<?php

use App\Models\User;
use App\Models\Tenant;
use App\Models\Customer;
use App\Models\Vehicle;
use App\Models\RepairOrder;
use App\Models\InventoryItem;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('tenant can only retrieve its own repair orders', function () {

    $tenantA = Tenant::create([
        'name' => 'Autoservisas A',
        'email' => 'a@example.test',
        'slug' => 'service-a',
    ]);

    $tenantB = Tenant::create([
        'name' => 'Autoservisas B',
        'email' => 'b@example.test',
        'slug' => 'service-b',
    ]);

    $customerA = $tenantA->customers()->create([
        'name' => 'Jonas',
        'email' => 'jonas@example.test',
        'phone' => '860000001',
    ]);

    $customerB = $tenantB->customers()->create([
        'name' => 'Petras',
        'email' => 'petras@example.test',
        'phone' => '860000002',
    ]);

    $vehicleA = Vehicle::create([
        'make' => 'BMW',
        'model' => '530',
    ]);

    $vehicleB = Vehicle::create([
        'make' => 'Audi',
        'model' => 'A4',
    ]);

    $customerVehicleA = $customerA->customerVehicles()->create([
        'vehicle_id' => $vehicleA->id,
    ]);

    $customerVehicleB = $customerB->customerVehicles()->create([
        'vehicle_id' => $vehicleB->id,
    ]);

    $orderA = new RepairOrder([
        'customer_complaint' => 'Variklio gedimas',
        'status' => 'pending',
    ]);

    $orderA->tenant()->associate($tenantA);
    $orderA->customerVehicle()->associate($customerVehicleA);
    $orderA->save();

    $orderB = new RepairOrder([
        'customer_complaint' => 'Stabdžių gedimas',
        'status' => 'pending',
    ]);

    $orderB->tenant()->associate($tenantB);
    $orderB->customerVehicle()->associate($customerVehicleB);
    $orderB->save();

    // Autoservisas A mato tik savo užsakymą.
    expect(
        RepairOrder::query()
            ->forTenant($tenantA->id)
            ->find($orderA->id)
    )->not->toBeNull();

    expect(
        RepairOrder::query()
            ->forTenant($tenantA->id)
            ->find($orderB->id)
    )->toBeNull();

    // Autoservisas B mato tik savo užsakymą.
    expect(
        RepairOrder::query()
            ->forTenant($tenantB->id)
            ->find($orderA->id)
    )->toBeNull();

    expect(
        RepairOrder::query()
            ->forTenant($tenantB->id)
            ->find($orderB->id)
    )->not->toBeNull();

    // Autoservisas A negali pakeisti B užsakymo.
    $updated = RepairOrder::query()
        ->forTenant($tenantA->id)
        ->whereKey($orderB->id)
        ->update(['status' => 'in_repair']);

    expect($updated)->toBe(0);

    $this->assertDatabaseHas('repair_orders', [
        'id' => $orderB->id,
        'status' => 'pending',
    ]);
});

test('tenant cannot access or update another tenant inventory items', function () {

    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $userA = User::factory()->create([
        'tenant_id' => $tenantA->id,
    ]);

    $userB = User::factory()->create([
        'tenant_id' => $tenantB->id,
    ]);

    $this->actingAs($userB);

    $itemB = new InventoryItem([
        'type' => 'part',
        'name' => 'B serviso filtras',
        'unit' => 'vnt.',
        'minimum_quantity' => 1,
        'purchase_price' => 10,
    ]);

    $itemB->tenant_id = $tenantB->id;
    $itemB->quantity = 5;
    $itemB->save();

    // Autoservisas B mato savo prekę.
    expect(InventoryItem::find($itemB->id))
        ->not->toBeNull();

    $this->actingAs($userA);

    // Autoservisas A nemato B prekės.
    expect(InventoryItem::find($itemB->id))
        ->toBeNull();

    // Autoservisas A negali pakeisti B prekės likučio.
    $updated = InventoryItem::whereKey($itemB->id)
        ->update(['quantity' => 100]);

    expect($updated)->toBe(0);

    $this->assertDatabaseHas('inventory_items', [
        'id' => $itemB->id,
        'quantity' => 5,
    ]);
});

test('tenant cannot access or update another tenant customers', function () {

    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $user = User::factory()->create([
        'tenant_id' => $tenantA->id,
    ]);

    $this->actingAs($user);

    $customerA = Customer::factory()->create([
        'tenant_id' => $tenantA->id,
    ]);

    $customerB = Customer::factory()->create([
        'tenant_id' => $tenantB->id,
    ]);

    // Autoservisas A mato savo klientą.
    expect(Customer::find($customerA->id))
        ->not->toBeNull();

    // Autoservisas A nemato B kliento.
    expect(Customer::find($customerB->id))
        ->toBeNull();

    // Autoservisas A negali pakeisti B kliento.
    $updated = Customer::whereKey($customerB->id)
        ->update(['name' => 'Pakeistas vardas']);

    expect($updated)->toBe(0);

    $this->assertDatabaseHas('customers', [
        'id' => $customerB->id,
        'name' => $customerB->name,
    ]);
});

//HTTP testai
test('tenant cannot accept another tenant repair order via HTTP', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $userA = User::factory()->create([
        'tenant_id' => $tenantA->id,
        'role' => 'employee',
    ]);

    $orderB = RepairOrder::factory()->create([
        'tenant_id' => $tenantB->id,
        'status' => 'pending',
    ]);

    $this->actingAs($userA);

    $this->patch('/repair-orders/' . $orderB->id . '/accept')
        ->assertNotFound();

    $this->assertDatabaseHas('repair_orders', [
        'id' => $orderB->id,
        'status' => 'pending',
    ]);
});

test('tenant can view its own repair order via HTTP', function () {
    $tenant = Tenant::factory()->create();

    $user = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => 'employee',
    ]);

    $this->actingAs($user);

    $customer = Customer::factory()->create([
        'tenant_id' => $tenant->id,
    ]);

    $customerVehicle = \App\Models\CustomerVehicle::factory()->create([
        'customer_id' => $customer->id,
    ]);

    $order = RepairOrder::factory()->create([
        'tenant_id' => $tenant->id,
        'customer_vehicle_id' => $customerVehicle->id,
        'status' => 'pending',
    ]);

    $this->get('/repair-orders/' . $order->id)
        ->assertOk()
        ->assertViewHas('repairOrder', function ($repairOrder) use ($order) {
            return $repairOrder->id === $order->id;
        });
});

test('tenant cannot view another tenant repair order via HTTP', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $userA = User::factory()->create([
        'tenant_id' => $tenantA->id,
        'role' => 'employee',
    ]);

    $orderB = RepairOrder::factory()->create([
        'tenant_id' => $tenantB->id,
        'status' => 'pending',
    ]);

    $this->actingAs($userA);

    $this->get('/repair-orders/' . $orderB->id)
        ->assertNotFound();
});

test('tenant can accept its own repair order via HTTP', function () {
    $tenant = Tenant::factory()->create();

    $user = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => 'employee',
    ]);

    $order = RepairOrder::factory()->create([
        'tenant_id' => $tenant->id,
        'status' => 'pending',
    ]);

    $this->actingAs($user);

    $this->patch('/repair-orders/' . $order->id . '/accept')
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseHas('repair_orders', [
        'id' => $order->id,
        'status' => 'accepted',
        'assigned_to' => $user->id,
    ]);
});
