<?php

namespace Database\Seeders;

use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $vehicles = [
            [
                'make' => 'BMW',
                'model' => '320d',
                'year' => 2018,
                'fuel_type' => 'diesel',
                'engine_code' => 'B47',
                'engine_displacement_cm3' => 1995,
                'engine_power_kw' => 140,
                'transmission_type' => 'automatic',
            ],
            [
                'make' => 'Volkswagen',
                'model' => 'Passat',
                'year' => 2019,
                'fuel_type' => 'diesel',
                'engine_code' => 'DFGA',
                'engine_displacement_cm3' => 1968,
                'engine_power_kw' => 110,
                'transmission_type' => 'manual',
            ],
            [
                'make' => 'Toyota',
                'model' => 'Corolla',
                'year' => 2020,
                'fuel_type' => 'petrol',
                'engine_code' => '2ZR-FE',
                'engine_displacement_cm3' => 1798,
                'engine_power_kw' => 103,
                'transmission_type' => 'automatic',
            ],
            [
                'make' => 'Audi',
                'model' => 'A4',
                'year' => 2017,
                'fuel_type' => 'diesel',
                'engine_code' => 'CNHA',
                'engine_displacement_cm3' => 1968,
                'engine_power_kw' => 140,
                'transmission_type' => 'automatic',
            ],
            [
                'make' => 'Škoda',
                'model' => 'Octavia',
                'year' => 2021,
                'fuel_type' => 'petrol',
                'engine_code' => 'DKRF',
                'engine_displacement_cm3' => 1498,
                'engine_power_kw' => 110,
                'transmission_type' => 'manual',
            ],
            [
                'make' => 'Volvo',
                'model' => 'V60',
                'year' => 2019,
                'fuel_type' => 'diesel',
                'engine_code' => 'D4204T',
                'engine_displacement_cm3' => 1969,
                'engine_power_kw' => 140,
                'transmission_type' => 'automatic',
            ],
            [
                'make' => 'Ford',
                'model' => 'Focus',
                'year' => 2018,
                'fuel_type' => 'petrol',
                'engine_code' => 'M1DA',
                'engine_displacement_cm3' => 999,
                'engine_power_kw' => 92,
                'transmission_type' => 'manual',
            ],
            [
                'make' => 'Mercedes-Benz',
                'model' => 'C220',
                'year' => 2020,
                'fuel_type' => 'diesel',
                'engine_code' => 'OM654',
                'engine_displacement_cm3' => 1950,
                'engine_power_kw' => 143,
                'transmission_type' => 'automatic',
            ],
        ];

        foreach ($vehicles as $data) {
            Vehicle::firstOrCreate(
                [
                    'make' => $data['make'],
                    'model' => $data['model'],
                    'year' => $data['year'],
                ],
                $data
            );
        }
    }
}
