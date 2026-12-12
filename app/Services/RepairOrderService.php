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

    public function cancel(int $repairOrderId, int $tenantId): bool
    {
        return DB::transaction(function () use ($repairOrderId, $tenantId) {
            $repairOrder = RepairOrder::query()
                ->forTenant($tenantId)
                ->lockForUpdate()
                ->findOrFail($repairOrderId);

            if (!in_array($repairOrder->status, [
                'accepted',
                'diagnosing',
                'awaiting_approval',
            ], true)) {
                return false;
            }

            $estimate = $repairOrder->estimates()
                ->where('is_current', true)
                ->lockForUpdate()
                ->first();

            if ($estimate) {
                $estimate->is_current = false;

                if ($estimate->status === 'sent') {
                    $estimate->status = 'expired';
                }

                $estimate->approval_token_hash = null;
                $estimate->save();
            }

            $repairOrder->status = 'cancelled';
            $repairOrder->save();

            return true;
        });
    }
}
