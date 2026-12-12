<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\RepairOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function receive(
        int $itemId,
        int $tenantId,
        int $userId,
        float $quantity,
        ?string $notes = null
    ): void {
        DB::transaction(function () use (
            $itemId,
            $tenantId,
            $userId,
            $quantity,
            $notes
        ) {
            $item = InventoryItem::query()
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->findOrFail($itemId);

            $item->quantity += $quantity;
            $item->save();

            $movement = new InventoryMovement();
            $movement->tenant_id = $tenantId;
            $movement->inventory_item_id = $item->id;
            $movement->performed_by = $userId;
            $movement->type = 'received';
            $movement->quantity = $quantity;
            $movement->notes = $notes;
            $movement->save();
        });
    }

    public function consumeFromInventory(
        int $itemId,
        int $repairOrderId,
        int $tenantId,
        int $userId,
        float $quantity,
        ?string $notes = null
    ): void {
        DB::transaction(function () use (
            $itemId,
            $repairOrderId,
            $tenantId,
            $userId,
            $quantity,
            $notes
        ) {
            $repairOrder = RepairOrder::query()
                ->forTenant($tenantId)
                ->lockForUpdate()
                ->findOrFail($repairOrderId);

            if ($repairOrder->status !== 'in_repair') {
                throw ValidationException::withMessages([
                    'repair_order_id' =>
                        'Dalys gali būti naudojamos tik vykdomam remontui.',
                ]);
            }

            $item = InventoryItem::query()
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->findOrFail($itemId);

            if ((float) $item->quantity < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => 'Nepakanka atsargų. Turimas kiekis: '
                        . $item->quantity . ' ' . $item->unit,
                ]);
            }

            $item->quantity -= $quantity;
            $item->save();

            $movement = new InventoryMovement();
            $movement->tenant_id = $tenantId;
            $movement->inventory_item_id = $item->id;
            $movement->repair_order_id = $repairOrder->id;
            $movement->performed_by = $userId;
            $movement->type = 'used';
            $movement->quantity = $quantity;
            $movement->notes = $notes;
            $movement->save();
        });
    }

    public function consumeForRepair(
        int $repairOrderId,
        int $tenantId,
        int $userId
    ): void {
        DB::transaction(function () use (
            $repairOrderId,
            $tenantId,
            $userId
        ) {
            $repairOrder = RepairOrder::query()
                ->forTenant($tenantId)
                ->lockForUpdate()
                ->findOrFail($repairOrderId);

            if ($repairOrder->status !== 'in_repair') {
                throw ValidationException::withMessages([
                    'repair_order' =>
                        'Galima užbaigti tik šiuo metu remontuojamą automobilį.',
                ]);
            }

            $estimate = $repairOrder->estimates()
                ->where('is_current', true)
                ->where('status', 'approved')
                ->with('items')
                ->first();

            if (!$estimate) {
                throw ValidationException::withMessages([
                    'estimate' =>
                        'Negalima užbaigti remonto be patvirtintos aktualios sąmatos.',
                ]);
            }

            $requiredQuantities = $estimate->items
                ->filter(fn ($item) =>
                    $item->inventory_item_id !== null &&
                    in_array($item->type, ['part', 'material'], true)
                )
                ->groupBy('inventory_item_id')
                ->map(fn ($items) => (float) $items->sum('quantity'));

            foreach ($requiredQuantities as $inventoryItemId => $requiredQuantity) {
                $item = InventoryItem::query()
                    ->where('tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->findOrFail($inventoryItemId);

                $usedQuantity = InventoryMovement::query()
                    ->where('tenant_id', $tenantId)
                    ->where('repair_order_id', $repairOrder->id)
                    ->where('inventory_item_id', $item->id)
                    ->where('type', 'used')
                    ->sum('quantity');

                $remainingQuantity = round(
                    $requiredQuantity - (float) $usedQuantity,
                    2
                );

                if ($remainingQuantity <= 0) {
                    continue;
                }

                if ((float) $item->quantity < $remainingQuantity) {
                    throw ValidationException::withMessages([
                        'inventory' => 'Nepakanka prekės „' . $item->name .
                            '“. Reikia: ' . $remainingQuantity . ' ' . $item->unit .
                            ', turima: ' . $item->quantity . ' ' . $item->unit . '.',
                    ]);
                }

                $item->quantity -= $remainingQuantity;
                $item->save();

                $movement = new InventoryMovement();
                $movement->tenant_id = $tenantId;
                $movement->inventory_item_id = $item->id;
                $movement->repair_order_id = $repairOrder->id;
                $movement->performed_by = $userId;
                $movement->type = 'used';
                $movement->quantity = $remainingQuantity;
                $movement->notes = 'Automatinis nurašymas užbaigus remontą.';
                $movement->save();
            }
        });
    }
}
