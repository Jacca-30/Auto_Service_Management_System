<?php

use App\Models\Customer;
use App\Models\CustomerVehicle;
use App\Models\Tenant;
use App\Models\Vehicle;
use App\Services\CustomerVehicleService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('creates client and assigns him an existing vehicle from catalog', function () {
    $tenant = Tenant::factory()->create();

    $vehicle = Vehicle::factory()->create([
        'make' => 'BMW',
        'model' => '320d',
        'year' => 2018,
    ]);

    $data = [
        'name' => 'Jonas Jonaitis',
        'email' => 'jonas@example.com',
        'phone' => '+37060000000',
        'vehicle_mode' => 'existing',
        'vehicle_id' => $vehicle->id,
        'vin' => 'WBA12345678901234',
        'license_plate' => 'ABC123',
        'reg_cert_number' => 'REG123',
    ];

    $customer = app(CustomerVehicleService::class)
        ->createCustomerWithVehicle($tenant->id, $data);

    expect($customer)->toBeInstanceOf(Customer::class)
        ->and($customer->tenant_id)->toBe($tenant->id)
        ->and($customer->customerVehicles)->toHaveCount(1);

    $customerVehicle = $customer->customerVehicles->first();

    expect($customerVehicle)->toBeInstanceOf(CustomerVehicle::class)
        ->and($customerVehicle->vehicle_id)->toBe($vehicle->id)
        ->and($customerVehicle->license_plate)->toBe('ABC123');
});


test('creates client and new vehicle', function () {
    $tenant = Tenant::factory()->create();

    $data = [
        'name' => 'Petras Petraitis',
        'email' => 'petras@example.com',
        'phone' => '+37061111111',

        'vehicle_mode' => 'new',
        'make' => 'Toyota',
        'model' => 'Corolla',
        'year' => 2020,
        'fuel_type' => 'petrol',
        'engine_code' => '2ZR-FE',
        'engine_displacement_cm3' => 1798,
        'engine_power_kw' => 103,
        'transmission_type' => 'automatic',

        'vin' => 'JTDBR32E123456789',
        'license_plate' => 'DEF456',
        'reg_cert_number' => 'REG456',
    ];

    $customer = app(CustomerVehicleService::class)
        ->createCustomerWithVehicle($tenant->id, $data);

    $customerVehicle = $customer->customerVehicles()->first();

    expect($customer->tenant_id)->toBe($tenant->id)
        ->and($customerVehicle)->not->toBeNull()
        ->and($customerVehicle->vehicle->make)->toBe('Toyota')
        ->and($customerVehicle->vehicle->model)->toBe('Corolla')
        ->and($customerVehicle->license_plate)->toBe('DEF456');

    $this->assertDatabaseHas('vehicles', [
        'make' => 'Toyota',
        'model' => 'Corolla',
        'year' => 2020,
    ]);
});


test('does not leave client data in DB if vehicle was not created', function () {
    $tenant = Tenant::factory()->create();

    $data = [
        'name' => 'Jonas Jonaitis',
        'email' => 'jonas@example.com',
        'phone' => '+37060000000',
        'vehicle_mode' => 'existing',
        'vehicle_id' => 999999,
    ];

    try {
        app(CustomerVehicleService::class)
            ->createCustomerWithVehicle($tenant->id, $data);
    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $exception) {
        // Tikimasi, kad neegzistuojančio automobilio paieška nepavyks.
    }

    $this->assertDatabaseMissing('customers', [
        'email' => 'jonas@example.com',
    ]);
});

test('client is not visible to other tenant', function () {
    $tenantOne = Tenant::factory()->create();
    $tenantTwo = Tenant::factory()->create();

    $vehicle = Vehicle::factory()->create();

    $data = [
        'name' => 'Jonas Jonaitis',
        'email' => 'jonas@example.com',
        'phone' => '+37060000000',
        'vehicle_mode' => 'existing',
        'vehicle_id' => $vehicle->id,
    ];

    $customer = app(CustomerVehicleService::class)
        ->createCustomerWithVehicle($tenantOne->id, $data);

    $this->assertDatabaseHas('customers', [
        'id' => $customer->id,
        'tenant_id' => $tenantOne->id,
    ]);

    $this->actingAs(
        \App\Models\User::factory()->create([
            'tenant_id' => $tenantTwo->id,
        ])
    );

    expect(Customer::find($customer->id))->toBeNull();
});

test('attaches an existing vehicle to an existing client using a transaction', function () {
    $tenant = Tenant::factory()->create();

    $vehicle = Vehicle::factory()->create([
        'make' => 'Audi',
        'model' => 'A4',
    ]);

    $customer = new Customer([
        'name' => 'Jonas Jonaitis',
        'email' => 'jonas@example.com',
        'phone' => '+37060000000',
    ]);

    $customer->tenant_id = $tenant->id;
    $customer->save();

    $data = [
        'vehicle_mode' => 'existing',
        'vehicle_id' => $vehicle->id,
        'license_plate' => 'ABC123',
    ];

    $customerVehicle = app(CustomerVehicleService::class)
        ->attachVehicleWithTransaction($customer, $data);

    expect($customerVehicle)
        ->toBeInstanceOf(CustomerVehicle::class)
        ->and($customerVehicle->customer_id)->toBe($customer->id)
        ->and($customerVehicle->vehicle_id)->toBe($vehicle->id)
        ->and($customerVehicle->license_plate)->toBe('ABC123');

    $this->assertDatabaseHas('customer_vehicles', [
        'customer_id' => $customer->id,
        'vehicle_id' => $vehicle->id,
        'license_plate' => 'ABC123',
    ]);
});

