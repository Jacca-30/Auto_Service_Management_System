<?php

namespace Database\Factories;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'make' => fake()->randomElement([
                'BMW',
                'Audi',
                'Volkswagen',
                'Toyota',
                'Volvo',
            ]),
            'model' => fake()->randomElement([
                '320d',
                'A4',
                'Passat',
                'Corolla',
                'V60',
            ]),
            'year' => fake()->numberBetween(2005, 2025),
            'fuel_type' => fake()->randomElement([
                'diesel',
                'petrol',
                'hybrid',
            ]),
            'engine_code' => fake()->bothify('??####'),
            'engine_displacement_cm3' => fake()->randomElement([
                1598,
                1798,
                1968,
                1995,
            ]),
            'engine_power_kw' => fake()->randomElement([
                85,
                110,
                140,
                150,
            ]),
            'transmission_type' => fake()->randomElement([
                'manual',
                'automatic',
            ]),
        ];
    }
}
