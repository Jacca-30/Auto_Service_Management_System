<?php

namespace Database\Seeders;

use App\Models\InventoryItem;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class InventoryItemSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'type' => 'part',
                'name' => 'Alyvos filtras',
                'oem_number' => '04152-YZZA6',
                'ap_number' => 'W 712/95',
                'unit' => 'vnt.',
                'quantity' => 20,
                'minimum_quantity' => 5,
                'purchase_price' => 8.50,
            ],
            [
                'type' => 'part',
                'name' => 'Oro filtras',
                'oem_number' => '13718511668',
                'ap_number' => 'C 30 005',
                'unit' => 'vnt.',
                'quantity' => 15,
                'minimum_quantity' => 4,
                'purchase_price' => 12.00,
            ],
            [
                'type' => 'part',
                'name' => 'Stabdžių kaladėlės',
                'oem_number' => '34116865460',
                'ap_number' => 'GDB1687',
                'unit' => 'kompl.',
                'quantity' => 8,
                'minimum_quantity' => 3,
                'purchase_price' => 32.00,
            ],
            [
                'type' => 'part',
                'name' => 'Salono filtras',
                'oem_number' => '64119321875',
                'ap_number' => 'CUK 25001',
                'unit' => 'vnt.',
                'quantity' => 12,
                'minimum_quantity' => 4,
                'purchase_price' => 10.00,
            ],
            [
                'type' => 'material',
                'name' => 'Variklio alyva 5W-30',
                'oem_number' => null,
                'ap_number' => null,
                'unit' => 'l',
                'quantity' => 60,
                'minimum_quantity' => 15,
                'purchase_price' => 6.50,
            ],
            [
                'type' => 'material',
                'name' => 'Aušinimo skystis',
                'oem_number' => null,
                'ap_number' => null,
                'unit' => 'l',
                'quantity' => 25,
                'minimum_quantity' => 5,
                'purchase_price' => 3.80,
            ],
        ];

        $tenants = Tenant::all();

        foreach ($tenants as $tenant) {
            foreach ($items as $item) {
                $inventoryItem = InventoryItem::withoutGlobalScopes()
                    ->firstOrNew([
                        'tenant_id' => $tenant->id,
                        'name' => $item['name'],
                    ]);

                $isNew = ! $inventoryItem->exists;

                $inventoryItem->tenant_id = $tenant->id;

                if ($isNew) {
                    $inventoryItem->quantity = $item['quantity'];
                }

                $inventoryItem->fill([
                    'type' => $item['type'],
                    'name' => $item['name'],
                    'oem_number' => $item['oem_number'],
                    'ap_number' => $item['ap_number'],
                    'unit' => $item['unit'],
                    'minimum_quantity' => $item['minimum_quantity'],
                    'purchase_price' => $item['purchase_price'],
                ]);

                $inventoryItem->save();
            }
        }
    }
}
