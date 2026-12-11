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
    public function create(
        RepairOrder $repairOrder,
        array $items,
        int $userId
    ): Estimate {
        foreach ($items as $index => &$item) {
            if (!empty($item['inventory_item_id'])) {
                $inventoryItem = InventoryItem::query()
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
            } else {
                $item['inventory_item_id'] = null;
            }
        }

        unset($item);

        return DB::transaction(function () use (
            $repairOrder,
            $items,
            $userId
        ) {
            $previousEstimate = $repairOrder->estimates()
                ->where('is_current', true)
                ->lockForUpdate()
                ->first();

            $version = $repairOrder->estimates()->max('version') + 1;

            if ($previousEstimate) {
                $previousEstimate->is_current = false;

                if (in_array($previousEstimate->status, ['sent', 'approved'])) {
                    $previousEstimate->status = 'expired';
                }

                $previousEstimate->save();
            }

            $totalAmount = 0;

            foreach ($items as $item) {
                $totalAmount += round(
                    (float) $item['quantity'] * (float) $item['unit_price'],
                    2
                );
            }

            $estimate = $repairOrder->estimates()->make();

            $estimate->created_by = $userId;
            $estimate->version = $version;
            $estimate->status = 'draft';
            $estimate->total_amount = $totalAmount;
            $estimate->is_current = true;
            $estimate->save();

            foreach ($items as $item) {
                $lineTotal = round(
                    (float) $item['quantity'] * (float) $item['unit_price'],
                    2
                );

                $estimateItem = $estimate->items()->make([
                    'inventory_item_id' => $item['inventory_item_id'],
                    'type' => $item['type'],
                    'description' => $item['description'],
                    'oem_number' => $item['oem_number'] ?? null,
                    'ap_number' => $item['ap_number'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                ]);

                $estimateItem->total_price = $lineTotal;
                $estimateItem->save();
            }

            return $estimate;
        });
    }

    public function send(Estimate $estimate): void
    {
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

    public function respond(string $token, string $status): bool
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
