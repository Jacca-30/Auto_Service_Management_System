<?php

namespace App\Services;

use App\Models\Estimate;
use App\Models\InventoryItem;
use App\Models\RepairOrder;
use App\Mail\EstimateSentMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EstimateService
{
    private function calculateLineTotal(array $item): float
    {
        return round(
            (float) $item['quantity'] * (float) $item['unit_price'],
            2
        );
    }

    private function calculateEstimateTotal(array $items): float
    {
        $total = 0;

        foreach ($items as $item) {
            $total += $this->calculateLineTotal($item);
        }

        return round($total, 2);
    }

    public function invalidatePreviousEstimate(
        RepairOrder $repairOrder
    ): void {
        $previousEstimate = $repairOrder->estimates()
            ->where('is_current', true)
            ->lockForUpdate()
            ->first();

        if (!$previousEstimate) {
            return;
        }

        $previousEstimate->is_current = false;

        if (in_array($previousEstimate->status, ['sent', 'approved'], true)) {
            $previousEstimate->status = 'expired';
        }

        $previousEstimate->approval_token_hash = null;
        $previousEstimate->save();
    }

    private function prepareEstimateItems(
        RepairOrder $repairOrder,
        array $items
    ): array {
        $tenant = $repairOrder->tenant()->firstOrFail();

        foreach ($items as $index => &$item) {
            if (empty($item['inventory_item_id'])) {
                $item['inventory_item_id'] = null;

                if ($item['type'] === 'labor') {
                    $item['unit_price'] = $tenant->hourly_rate;
                }

                continue;
            }

            $inventoryItem = InventoryItem::query()
                ->where('tenant_id', $repairOrder->tenant_id)
                ->find($item['inventory_item_id']);

            if (!$inventoryItem) {
                throw ValidationException::withMessages([
                    "items.$index.inventory_item_id" =>
                        'Pasirinkta inventoriaus prekė nerasta arba nepriklauso jūsų autoservisui.',
                ]);
            }

            $item['type'] = $inventoryItem->type;
            $item['description'] = $inventoryItem->name;
            $item['oem_number'] = $inventoryItem->oem_number;
            $item['ap_number'] = $inventoryItem->ap_number;

            $item['unit_price'] = round(
                (float) $inventoryItem->purchase_price *
                (1 + (float) $tenant->markup_percentage / 100),
                2
            );
        }

        unset($item);

        return $items;
    }

    private function createEstimateItems(
        Estimate $estimate,
        array $items
    ): void {
        foreach ($items as $item) {
            $estimateItem = $estimate->items()->make([
                'inventory_item_id' => $item['inventory_item_id'],
                'type' => $item['type'],
                'description' => $item['description'],
                'oem_number' => $item['oem_number'] ?? null,
                'ap_number' => $item['ap_number'] ?? null,
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
            ]);

            $estimateItem->total_price =
                $this->calculateLineTotal($item);

            $estimateItem->save();
        }
    }

    public function canCreateEstimate(RepairOrder $repairOrder): bool
    {
        return in_array($repairOrder->status, [
                'diagnosing',
                'awaiting_approval',
                'in_repair',
            ], true)
            && $repairOrder->diagnostics()->exists();
    }

    public function create(
        RepairOrder $repairOrder,
        array $items,
        int $userId
    ): Estimate {
        return DB::transaction(function () use (
            $repairOrder,
            $items,
            $userId
        ) {
            $repairOrder = RepairOrder::query()
                ->forTenant($repairOrder->tenant_id)
                ->lockForUpdate()
                ->findOrFail($repairOrder->id);

            if (!$this->canCreateEstimate($repairOrder)) {
                throw ValidationException::withMessages([
                    'repair_order' =>
                        'Netinkama remonto būsena sąmatai kurti.',
                ]);
            }

            $items = $this->prepareEstimateItems($repairOrder, $items);

            $version = $repairOrder->estimates()->max('version') + 1;

            $this->invalidatePreviousEstimate($repairOrder);

            $estimate = $repairOrder->estimates()->make();

            $estimate->created_by = $userId;
            $estimate->version = $version;
            $estimate->status = 'draft';
            $estimate->total_amount = $this->calculateEstimateTotal($items);
            $estimate->is_current = true;
            $estimate->save();

            $this->createEstimateItems($estimate, $items);

            $repairOrder->status = 'diagnosing';
            $repairOrder->save();

            return $estimate;
        });
    }

    public function send(Estimate $estimate): void
    {
        if (!$estimate->is_current || $estimate->status !== 'draft') {
            throw ValidationException::withMessages([
                'estimate' =>
                    'Galima siųsti tik aktualią nepatvirtintą sąmatą.',
            ]);
        }

        if ($estimate->repairOrder->status !== 'diagnosing') {
            throw ValidationException::withMessages([
                'repair_order' =>
                    'Sąmatą galima siųsti tik diagnostikos etape.',
            ]);
        }

        $customer = $estimate->repairOrder->customerVehicle->customer;

        $token = Str::random(64);

        $estimate->approval_token_hash = hash('sha256', $token);
        $estimate->expires_at = now()->addDays(1);
        $estimate->save();

        $approvalUrl = route('estimates.respond', [
            'token' => $token,
        ]);

        Mail::to($customer->email)->send(
            new EstimateSentMail($estimate, $approvalUrl)
        );

        $estimate->status = 'sent';
        $estimate->sent_at = now();
        $estimate->save();

        $repairOrder = $estimate->repairOrder;
        $repairOrder->status = 'awaiting_approval';
        $repairOrder->save();
    }

    public function processCustomerDecision(string $token, string $status): bool
    {
        if (!in_array($status, ['approved', 'rejected'], true)) {
            return false;
        }

        return DB::transaction(function () use ($token, $status) {
            $estimate = Estimate::query()
                ->where('approval_token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->first();

            if (
                !$estimate ||
                !$estimate->is_current ||
                $estimate->status !== 'sent' ||
                !$estimate->expires_at ||
                $estimate->expires_at->isPast()
            ) {
                return false;
            }

            $repairOrder = $estimate->repairOrder()
                ->lockForUpdate()
                ->first();

            if (!$repairOrder || $repairOrder->status !== 'awaiting_approval') {
                return false;
            }

            $estimate->status = $status;

            if ($status === 'approved') {
                $estimate->approved_at = now();
                $repairOrder->status = 'in_repair';
            } else {
                $estimate->rejected_at = now();
                $repairOrder->status = 'diagnosing';
            }

            $estimate->approval_token_hash = null;

            $estimate->save();
            $repairOrder->save();

            return true;
        });
    }
}
