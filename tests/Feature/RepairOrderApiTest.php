<?php

use App\Models\RepairOrder;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->tenantA = Tenant::factory()->create();
    $this->tenantB = Tenant::factory()->create();

    $this->user = User::factory()->create([
        'tenant_id' => $this->tenantA->id,
        'role' => 'employee',
    ]);

    $this->orderA = RepairOrder::factory()->create([
        'tenant_id' => $this->tenantA->id,
        'status' => 'pending',
    ]);

    $this->orderB = RepairOrder::factory()->create([
        'tenant_id' => $this->tenantB->id,
        'status' => 'pending',
    ]);

    $this->token = $this->user
        ->createToken('test-api')
        ->plainTextToken;
});

test('api rejects requests without token', function () {
    $this->getJson('/api/repair-orders')
        ->assertUnauthorized();
});

test('api rejects invalid token', function () {
    $this->withToken('invalid-token')
        ->getJson('/api/repair-orders')
        ->assertUnauthorized();
});

test('api returns only authenticated tenant orders', function () {
    $this->withToken($this->token)
        ->getJson('/api/repair-orders')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $this->orderA->id);
});

test('api allows access to own tenant order', function () {
    $this->withToken($this->token)
        ->getJson("/api/repair-orders/{$this->orderA->id}")
        ->assertOk()
        ->assertJsonPath('id', $this->orderA->id);
});

test('api denies access to another tenant order', function () {
    $this->withToken($this->token)
        ->getJson("/api/repair-orders/{$this->orderB->id}")
        ->assertNotFound();
});
