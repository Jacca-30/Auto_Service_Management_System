<?php

use App\Models\Tenant;
use App\Models\User;
use App\Models\Customer;
use App\Models\CustomerVehicle;
use App\Models\RepairOrder;
use App\Models\InventoryItem;
use App\Services\EstimateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->tenant = Tenant::factory()->create([
        'hourly_rate' => 40.00,
        'markup_percentage' => 25.00,
    ]);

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
        'status' => 'diagnosing',
    ]);

    $this->repairOrder->diagnostics()->create([
        'performed_by' => $this->user->id,
        'findings' => 'Reikia pakeisti stabdžių kaladėles.',
        'recommendations' => 'Pakeisti stabdžių kaladėles.',
    ]);

    $this->service = app(EstimateService::class);
});

test('estimate total is calculated correctly', function () {
    $items = [
        [
            'type' => 'labor',
            'description' => 'Remonto darbai',
            'quantity' => 2,
            'unit_price' => 20,
        ],
        [
            'type' => 'part',
            'description' => 'Stabdžių kaladėlės',
            'quantity' => 1,
            'unit_price' => 20,
        ],
    ];

    $estimate = $this->service->create(
        $this->repairOrder,
        $items,
        $this->user->id
    );

    expect((float) $estimate->total_amount)->toBe(100.0)
        ->and($estimate->version)->toBe(1)
        ->and($estimate->status)->toBe('draft')
        ->and((bool) $estimate->is_current)->toBeTrue()
        ->and($estimate->items()->count())->toBe(2);
});

test('new estimate invalidates previous approved estimate', function () {
    $items = [
        [
            'type' => 'labor',
            'description' => 'Remonto darbai',
            'quantity' => 2,
            'unit_price' => 30,
        ],
    ];

    $firstEstimate = $this->service->create(
        $this->repairOrder,
        $items,
        $this->user->id
    );

    $firstEstimate->status = 'approved';
    $firstEstimate->approved_at = now();
    $firstEstimate->save();

    $this->repairOrder->status = 'in_repair';
    $this->repairOrder->save();

    $items[0]['quantity'] = 3;

    $secondEstimate = $this->service->create(
        $this->repairOrder,
        $items,
        $this->user->id
    );

    $firstEstimate->refresh();

    expect((float) $firstEstimate->total_amount)->toBe(80.0)
        ->and($firstEstimate->status)->toBe('expired')
        ->and((bool) $firstEstimate->is_current)->toBeFalse()
        ->and((float) $secondEstimate->total_amount)->toBe(120.0)
        ->and($secondEstimate->version)->toBe(2)
        ->and($secondEstimate->status)->toBe('draft')
        ->and((bool) $secondEstimate->is_current)->toBeTrue()
        ->and($this->repairOrder->refresh()->status)
        ->toBe('diagnosing');
});

test('estimate cannot be created without diagnostics', function () {
    $this->repairOrder->diagnostics()->delete();

    $items = [
        [
            'type' => 'labor',
            'description' => 'Remonto darbai',
            'quantity' => 1,
            'unit_price' => 30,
        ],
    ];

    expect(fn () => $this->service->create(
        $this->repairOrder,
        $items,
        $this->user->id
    ))->toThrow(ValidationException::class);

    expect($this->repairOrder->estimates()->count())
        ->toBe(0);
});

test('different tenants apply their own pricing settings', function () {
    // Autoservisas A
    $inventoryA = new InventoryItem([
        'type' => 'part',
        'name' => 'Stabdžių kaladėlės',
        'unit' => 'vnt.',
        'minimum_quantity' => 1,
        'purchase_price' => 40,
    ]);

    $inventoryA->tenant_id = $this->tenant->id;
    $inventoryA->quantity = 10;
    $inventoryA->save();

    $items = [
        [
            'type' => 'labor',
            'description' => 'Remonto darbai',
            'quantity' => 2,
            'unit_price' => 1,
        ],
        [
            'inventory_item_id' => $inventoryA->id,
            'type' => 'part',
            'description' => 'Stabdžių kaladėlės',
            'quantity' => 1,
            'unit_price' => 1,
        ],
    ];

    $estimateA = $this->service->create(
        $this->repairOrder,
        $items,
        $this->user->id
    );

    // Autoservisas B
    $tenantB = Tenant::factory()->create([
        'hourly_rate' => 60,
        'markup_percentage' => 50,
    ]);

    $userB = User::factory()->create([
        'tenant_id' => $tenantB->id,
        'role' => 'employee',
    ]);

    $this->actingAs($userB);

    $customerB = Customer::factory()->create([
        'tenant_id' => $tenantB->id,
    ]);

    $customerVehicleB = CustomerVehicle::factory()->create([
        'customer_id' => $customerB->id,
    ]);

    $repairOrderB = RepairOrder::factory()->create([
        'tenant_id' => $tenantB->id,
        'customer_vehicle_id' => $customerVehicleB->id,
        'status' => 'diagnosing',
    ]);

    $repairOrderB->diagnostics()->create([
        'performed_by' => $userB->id,
        'findings' => 'Reikia pakeisti stabdžių kaladėles.',
        'recommendations' => 'Pakeisti stabdžių kaladėles.',
    ]);

    $inventoryB = new InventoryItem([
        'type' => 'part',
        'name' => 'Stabdžių kaladėlės',
        'unit' => 'vnt.',
        'minimum_quantity' => 1,
        'purchase_price' => 40,
    ]);

    $inventoryB->tenant_id = $tenantB->id;
    $inventoryB->quantity = 10;
    $inventoryB->save();

    $items[1]['inventory_item_id'] = $inventoryB->id;

    $estimateB = $this->service->create(
        $repairOrderB,
        $items,
        $userB->id
    );

    // Rezultatų tikrinimas
    expect((float) $estimateA->total_amount)->toBe(130.0)
        ->and((float) $estimateB->total_amount)->toBe(180.0);

    expect((float) $estimateA->items()
        ->where('type', 'labor')->firstOrFail()->unit_price)
        ->toBe(40.0)
        ->and((float) $estimateA->items()
            ->where('type', 'part')->firstOrFail()->unit_price)
        ->toBe(50.0);

    expect((float) $estimateB->items()
        ->where('type', 'labor')->firstOrFail()->unit_price)
        ->toBe(60.0)
        ->and((float) $estimateB->items()
            ->where('type', 'part')->firstOrFail()->unit_price)
        ->toBe(60.0);
});

test('existing estimate retains prices after tenant pricing changes', function () {
    $items = [
        [
            'type' => 'labor',
            'description' => 'Remonto darbai',
            'quantity' => 2,
            'unit_price' => 1,
        ],
    ];

    $firstEstimate = $this->service->create(
        $this->repairOrder,
        $items,
        $this->user->id
    );

    $this->tenant->update([
        'hourly_rate' => 70,
    ]);

    $secondEstimate = $this->service->create(
        $this->repairOrder,
        $items,
        $this->user->id
    );

    expect((float) $firstEstimate->refresh()->total_amount)
        ->toBe(80.0)
        ->and((float) $firstEstimate->items()->firstOrFail()->unit_price)
        ->toBe(40.0)
        ->and((float) $secondEstimate->total_amount)
        ->toBe(140.0)
        ->and((float) $secondEstimate->items()->firstOrFail()->unit_price)
        ->toBe(70.0);
});
