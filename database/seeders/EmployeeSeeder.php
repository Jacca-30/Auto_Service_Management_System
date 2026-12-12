<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Tenant::all() as $tenant) {
            User::factory()->create([
                'tenant_id' => $tenant->id,
                'name' => 'Autoserviso darbuotojas',
                'email' => "employee@{$tenant->slug}.test",
                'password' => 'password',
                'role' => 'employee',
            ]);
        }
    }
}
