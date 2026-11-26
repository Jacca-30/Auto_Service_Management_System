<?php

namespace Database\Factories;

use App\Models\CustomerVehicle;
use App\Models\RepairOrder;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RepairOrder>
 */
class RepairOrderFactory extends Factory
{
    protected $model = RepairOrder::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'customer_vehicle_id' => CustomerVehicle::factory(),
            'status' => 'pending',
            'customer_complaint' => fake()->sentence(),
            'internal_notes' => null,
        ];
    }
}
