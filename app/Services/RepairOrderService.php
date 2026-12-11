<?php

namespace App\Services;

use App\Models\RepairOrder;
use Illuminate\Support\Facades\DB;

class RepairOrderService
{
    public function __construct(
        private InventoryService $inventoryService
    ) {}

    public function accept(
        RepairOrder $repairOrder,
        int $userId
    ): bool {
        if ($repairOrder->status !== 'pending') {
            return false;
        }

        $repairOrder->status = 'accepted';
        $repairOrder->assigned_to = $userId;
        $repairOrder->save();

        return true;
    }

    public function decline(
        RepairOrder $repairOrder
    ): bool {
        if ($repairOrder->status !== 'pending') {
            return false;
        }

        $repairOrder->status = 'declined';
        $repairOrder->save();

        return true;
    }

    public function complete(
        int $repairOrderId,
        int $tenantId,
        int $userId
    ): bool {
        return DB::transaction(function () use (
            $repairOrderId,
            $tenantId,
            $userId
        ) {
            $repairOrder = RepairOrder::query()
                ->forTenant($tenantId)
                ->lockForUpdate()
                ->findOrFail($repairOrderId);

            if ($repairOrder->status !== 'in_repair') {
                return false;
            }

            $this->inventoryService->consumeForRepair(
                $repairOrder->id,
                $tenantId,
                $userId
            );

            $repairOrder->status = 'completed';
            $repairOrder->save();

            return true;
        });
    }
}
