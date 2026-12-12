<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->tenant = Tenant::factory()->create([
        'hourly_rate' => 40,
        'markup_percentage' => 25,
    ]);
});

test('admin can access tenant settings', function () {
    $admin = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'role' => 'admin',
    ]);

    $this->actingAs($admin);

    $response = $this->get('/settings');

    $response->assertOk();
});

test('employee cannot access tenant settings', function () {
    $employee = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'role' => 'employee',
    ]);

    $this->actingAs($employee);

    $response = $this->get('/settings');

    $response->assertForbidden();
});

test('admin can update tenant pricing settings', function () {
    $admin = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'role' => 'admin',
    ]);

    $this->actingAs($admin);

    $response = $this->patch('/settings', [
        'hourly_rate' => 60,
        'markup_percentage' => 30,
    ]);

    $response->assertRedirect();
    $response->assertSessionHasNoErrors();

    $this->assertDatabaseHas('tenants', [
        'id' => $this->tenant->id,
        'hourly_rate' => 60,
        'markup_percentage' => 30,
    ]);
});

test('employee cannot update tenant pricing settings', function () {
    $employee = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'role' => 'employee',
    ]);

    $this->actingAs($employee);

    $response = $this->patch('/settings', [
        'hourly_rate' => 60,
        'markup_percentage' => 30,
    ]);

    $response->assertForbidden();

    $this->assertDatabaseHas('tenants', [
        'id' => $this->tenant->id,
        'hourly_rate' => 40,
        'markup_percentage' => 25,
    ]);
});
