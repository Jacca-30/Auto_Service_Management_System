<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            TenantAdminSeeder::class,
            CustomerSeeder::class,
            VehicleSeeder::class,
            CustomerVehicleSeeder::class,
            InventoryItemSeeder::class,
            EmployeeSeeder::class
        ]);
    }
}
