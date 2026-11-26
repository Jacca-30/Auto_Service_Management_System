<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\CustomerVehicle;
use App\Models\Tenant;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class CustomerVehicleSeeder extends Seeder
{
    public function run(): void
    {
        $assignments = [
            'autoservisas-vilnius' => [
                ['email' => 'jonas@example.test', 'make' => 'BMW', 'model' => '320d', 'year' => 2018, 'plate' => 'ABC123'],
                ['email' => 'petras@example.test', 'make' => 'Volkswagen', 'model' => 'Passat', 'year' => 2019, 'plate' => 'DEF456'],
                ['email' => 'ona@example.test', 'make' => 'Toyota', 'model' => 'Corolla', 'year' => 2020, 'plate' => 'GHI789'],
                ['email' => 'ieva@example.test', 'make' => 'Audi', 'model' => 'A4', 'year' => 2017, 'plate' => 'JKL321'],
            ],

            'autoservisas-kaunas' => [
                ['email' => 'mantas@example.test', 'make' => 'Škoda', 'model' => 'Octavia', 'year' => 2021, 'plate' => 'MNO654'],
                ['email' => 'lukas@example.test', 'make' => 'Volvo', 'model' => 'V60', 'year' => 2019, 'plate' => 'PQR987'],
                ['email' => 'rasa@example.test', 'make' => 'Ford', 'model' => 'Focus', 'year' => 2018, 'plate' => 'STU147'],
                ['email' => 'tomas@example.test', 'make' => 'Mercedes-Benz', 'model' => 'C220', 'year' => 2020, 'plate' => 'VWX258'],
            ],
        ];

        foreach ($assignments as $tenantSlug => $vehicles) {
            $tenant = Tenant::where('slug', $tenantSlug)->firstOrFail();

            foreach ($vehicles as $data) {
                $customer = Customer::withoutGlobalScopes()
                    ->where('tenant_id', $tenant->id)
                    ->where('email', $data['email'])
                    ->firstOrFail();

                $vehicle = Vehicle::where('make', $data['make'])
                    ->where('model', $data['model'])
                    ->where('year', $data['year'])
                    ->firstOrFail();

                CustomerVehicle::firstOrCreate(
                    [
                        'customer_id' => $customer->id,
                        'vehicle_id' => $vehicle->id,
                    ],
                    [
                        'vin' => null,
                        'license_plate' => $data['plate'],
                        'reg_cert_number' => null,
                    ]
                );
            }
        }
    }
}
