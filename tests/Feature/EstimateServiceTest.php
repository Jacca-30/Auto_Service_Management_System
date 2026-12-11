<?php

use App\Models\Tenant;
use App\Models\User;
use App\Models\Customer;
use App\Models\CustomerVehicle;
use App\Models\RepairOrder;
use App\Services\EstimateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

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

    expect((float) $estimate->total_amount)->toBe(60.0)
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

    $items[0]['unit_price'] = 40;

    $secondEstimate = $this->service->create(
        $this->repairOrder,
        $items,
        $this->user->id
    );

    $firstEstimate->refresh();

    expect((float) $firstEstimate->total_amount)->toBe(60.0)
        ->and($firstEstimate->status)->toBe('expired')
        ->and((bool) $firstEstimate->is_current)->toBeFalse()
        ->and((float) $secondEstimate->total_amount)->toBe(80.0)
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
