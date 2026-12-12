<?php

use App\Models\Tenant;
use App\Models\Customer;
use App\Models\CustomerVehicle;
use App\Models\RepairOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->tenant = Tenant::factory()->create();

    $this->payload = [
        'name' => 'Jonas Jonaitis',
        'email' => 'jonas@example.com',
        'phone' => '+37060012345',
        'make' => 'BMW',
        'model' => '530',
        'year' => 2015,
        'fuel_type' => 'diesel',
        'transmission_type' => 'automatic',
        'vin' => 'WBA12345678901234',
        'license_plate' => 'ABC123',
        'customer_complaint' => 'Neveikia stabdžiai.',
    ];

    $this->url = action(
        [\App\Http\Controllers\PublicRepairRequestController::class, 'store'],
        ['tenant' => $this->tenant]
    );
});

test('public repair request creates customer vehicle and repair order', function () {
    $this->post($this->url, $this->payload)
        ->assertRedirect()
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $customer = Customer::withoutGlobalScopes()
        ->where('tenant_id', $this->tenant->id)
        ->where('email', $this->payload['email'])
        ->firstOrFail();

    expect($customer->name)->toBe($this->payload['name']);

    $customerVehicle = $customer->customerVehicles()
        ->firstOrFail();

    expect($customerVehicle->license_plate)
        ->toBe($this->payload['license_plate']);

    $this->assertDatabaseHas('repair_orders', [
        'tenant_id' => $this->tenant->id,
        'customer_vehicle_id' => $customerVehicle->id,
        'status' => 'pending',
        'customer_complaint' => $this->payload['customer_complaint'],
    ]);
});

test('public repair request attaches new vehicle to existing customer', function () {
    $customer = Customer::factory()->create([
        'tenant_id' => $this->tenant->id,
        'email' => $this->payload['email'],
    ]);

    $this->post($this->url, $this->payload)
        ->assertRedirect()
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $this->assertDatabaseCount('customers', 1);
    $this->assertDatabaseCount('customer_vehicles', 1);

    $customerVehicle = $customer->customerVehicles()
        ->firstOrFail();

    expect($customerVehicle->license_plate)
        ->toBe($this->payload['license_plate']);

    $this->assertDatabaseHas('repair_orders', [
        'tenant_id' => $this->tenant->id,
        'customer_vehicle_id' => $customerVehicle->id,
        'status' => 'pending',
    ]);
});

test('public repair request reuses existing customer vehicle', function () {
    $customer = Customer::factory()->create([
        'tenant_id' => $this->tenant->id,
        'email' => $this->payload['email'],
    ]);

    $customerVehicle = CustomerVehicle::factory()->create([
        'customer_id' => $customer->id,
        'license_plate' => $this->payload['license_plate'],
        'vin' => $this->payload['vin'],
    ]);

    $this->post($this->url, $this->payload)
        ->assertRedirect()
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $this->assertDatabaseCount('customers', 1);
    $this->assertDatabaseCount('customer_vehicles', 1);
    $this->assertDatabaseCount('repair_orders', 1);

    $this->assertDatabaseHas('repair_orders', [
        'tenant_id' => $this->tenant->id,
        'customer_vehicle_id' => $customerVehicle->id,
        'status' => 'pending',
    ]);
});

test('public repair request cannot overwrite existing customer contact details', function () {
    $customer = Customer::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Originalus klientas',
        'email' => $this->payload['email'],
        'phone' => '+37061111111',
    ]);

    $this->post($this->url, $this->payload)
        ->assertRedirect()
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $this->assertDatabaseCount('customers', 1);

    $this->assertDatabaseHas('customers', [
        'id' => $customer->id,
        'tenant_id' => $this->tenant->id,
        'name' => 'Originalus klientas',
        'email' => $this->payload['email'],
        'phone' => '+37061111111',
    ]);

    $this->assertDatabaseCount('repair_orders', 1);
});

test('public repair request cannot reuse another tenant customer or vehicle', function () {
    $tenantB = Tenant::factory()->create();

    $customerB = Customer::factory()->create([
        'tenant_id' => $tenantB->id,
        'name' => 'Autoserviso B klientas',
        'email' => $this->payload['email'],
        'phone' => '+37061111111',
    ]);

    $customerVehicleB = CustomerVehicle::factory()->create([
        'customer_id' => $customerB->id,
        'license_plate' => $this->payload['license_plate'],
        'vin' => $this->payload['vin'],
    ]);

    $this->post($this->url, $this->payload)
        ->assertRedirect()
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $this->assertDatabaseCount('customers', 2);
    $this->assertDatabaseCount('customer_vehicles', 2);
    $this->assertDatabaseCount('repair_orders', 1);

    $customerA = Customer::withoutGlobalScopes()
        ->where('tenant_id', $this->tenant->id)
        ->where('email', $this->payload['email'])
        ->firstOrFail();

    $customerVehicleA = $customerA->customerVehicles()
        ->firstOrFail();

    expect($customerA->id)->not->toBe($customerB->id);

    expect($customerVehicleA->id)
        ->not->toBe($customerVehicleB->id);

    $this->assertDatabaseHas('repair_orders', [
        'tenant_id' => $this->tenant->id,
        'customer_vehicle_id' => $customerVehicleA->id,
        'status' => 'pending',
    ]);

    $this->assertDatabaseHas('customers', [
        'id' => $customerB->id,
        'tenant_id' => $tenantB->id,
        'name' => 'Autoserviso B klientas',
        'email' => $this->payload['email'],
        'phone' => '+37061111111',
    ]);

    $this->assertDatabaseHas('customer_vehicles', [
        'id' => $customerVehicleB->id,
        'customer_id' => $customerB->id,
        'license_plate' => $this->payload['license_plate'],
        'vin' => $this->payload['vin'],
    ]);

    $this->assertDatabaseMissing('repair_orders', [
        'customer_vehicle_id' => $customerVehicleB->id,
    ]);
});
