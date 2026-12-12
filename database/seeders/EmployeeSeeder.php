<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $tenant1 = Tenant::where(
                'slug', 'autoservisas-vilnius'
            )->firstOrFail();

            $employee1 = User::firstOrNew([
                'email' => 'employee1@example.com',
            ]);

            $employee1->name = 'Vilniaus darbuotojas';
            $employee1->tenant_id = $tenant1->id;
            $employee1->role = 'employee';
            $employee1->password = 'VilniusEmployee#2026';
            $employee1->save();

            $tenant2 = Tenant::where(
                'slug', 'autoservisas-kaunas'
            )->firstOrFail();

            $employee2 = User::firstOrNew([
                'email' => 'employee2@example.com',
            ]);

            $employee2->name = 'Kauno darbuotojas';
            $employee2->tenant_id = $tenant2->id;
            $employee2->role = 'employee';
            $employee2->password = 'KaunasEmployee#2026';
            $employee2->save();
        });
    }
}
