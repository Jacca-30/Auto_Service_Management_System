<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\CustomerVehicle;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerVehicle>
 */
class CustomerVehicleFactory extends Factory
{
    protected $model = CustomerVehicle::class;

    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'vehicle_id' => Vehicle::factory(),
            'vin' => null,
            'license_plate' => fake()->bothify('???###'),
            'reg_cert_number' => null,
        ];
    }
}
