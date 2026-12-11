<?php

namespace App\Services;

use App\Models\RepairOrder;
use Illuminate\Support\Facades\DB;

class DiagnosticService
{
    public function create(
        RepairOrder $repairOrder,
        array $data,
        int $userId
    ): bool {
        return DB::transaction(function () use (
            $repairOrder,
            $data,
            $userId
        ) {
            $repairOrder = RepairOrder::query()
                ->forTenant($repairOrder->tenant_id)
                ->lockForUpdate()
                ->findOrFail($repairOrder->id);

            if (!in_array(
                $repairOrder->status,
                ['accepted', 'diagnosing'],
                true
            )) {
                return false;
            }

            $repairOrder->diagnostics()->create([
                'performed_by' => $userId,
                'findings' => $data['findings'],
                'recommendations' => $data['recommendations'] ?? null,
            ]);

            $repairOrder->status = 'diagnosing';
            $repairOrder->save();

            return true;
        });
    }
}
