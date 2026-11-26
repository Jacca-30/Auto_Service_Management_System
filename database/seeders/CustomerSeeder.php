<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            'autoservisas-vilnius' => [
                [
                    'name' => 'Jonas Jonaitis',
                    'email' => 'jonas@example.test',
                    'phone' => '+37060010001',
                ],
                [
                    'name' => 'Petras Petraitis',
                    'email' => 'petras@example.test',
                    'phone' => '+37060010002',
                ],
                [
                    'name' => 'Ona Onaite',
                    'email' => 'ona@example.test',
                    'phone' => '+37060010003',
                ],
                [
                    'name' => 'Ieva Kazlauskiene',
                    'email' => 'ieva@example.test',
                    'phone' => '+37060010004',
                ],
            ],

            'autoservisas-kaunas' => [
                [
                    'name' => 'Mantas Mantas',
                    'email' => 'mantas@example.test',
                    'phone' => '+37060020001',
                ],
                [
                    'name' => 'Lukas Lukaitis',
                    'email' => 'lukas@example.test',
                    'phone' => '+37060020002',
                ],
                [
                    'name' => 'Rasa Rasiene',
                    'email' => 'rasa@example.test',
                    'phone' => '+37060020003',
                ],
                [
                    'name' => 'Tomas Tomaitis',
                    'email' => 'tomas@example.test',
                    'phone' => '+37060020004',
                ],
            ],
        ];

        foreach ($customers as $tenantSlug => $tenantCustomers) {
            $tenant = Tenant::where('slug', $tenantSlug)->firstOrFail();

            foreach ($tenantCustomers as $data) {
                $customer = Customer::withoutGlobalScopes()->firstOrNew([
                    'tenant_id' => $tenant->id,
                    'email' => $data['email'],
                ]);

                $customer->tenant_id = $tenant->id;
                $customer->name = $data['name'];
                $customer->email = $data['email'];
                $customer->phone = $data['phone'];

                $customer->save();
            }
        }
    }
}

