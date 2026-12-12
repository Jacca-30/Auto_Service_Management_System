<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInventoryItemRequest;
use App\Http\Requests\ReceiveInventoryRequest;
use App\Http\Requests\ConsumeInventoryRequest;
use App\Models\InventoryItem;
use App\Services\InventoryService;
use App\Models\RepairOrder;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $inventoryItems = InventoryItem::query()
            ->orderBy('name')
            ->paginate(15);

        $repairOrders = RepairOrder::query()
            ->forTenant($request->user()->tenant_id)
            ->where('status', 'in_repair')
            ->with([
                'customerVehicle.customer',
                'customerVehicle.vehicle',
            ])
            ->latest()
            ->get();

        return view('inventory.index', compact(
            'inventoryItems',
            'repairOrders'
        ));
    }

    public function create(): View
    {
        return view('inventory.create');
    }

    public function store(
        StoreInventoryItemRequest $request
    ): RedirectResponse {
        $item = new InventoryItem($request->validated());
        $item->tenant_id = $request->user()->tenant_id;
        $item->quantity = 0;
        $item->save();

        return redirect()
            ->route('inventory.index')
            ->with('success', 'Inventoriaus prekė sėkmingai pridėta.');
    }

    public function receive(
        ReceiveInventoryRequest $request,
        InventoryService $inventoryService,
        int $id
    ): RedirectResponse {
        $validated = $request->validated();

        $inventoryService->receive(
            $id,
            $request->user()->tenant_id,
            $request->user()->id,
            (float) $validated['quantity'],
            $validated['notes'] ?? null
        );

        return back()->with(
            'success',
            'Atsargos sėkmingai papildytos.'
        );
    }

    public function consume(
        ConsumeInventoryRequest $request,
        InventoryService $inventoryService,
        int $id
    ): RedirectResponse {
        $validated = $request->validated();

        $inventoryService->consumeFromInventory(
            $id,
            (int) $validated['repair_order_id'],
            $request->user()->tenant_id,
            $request->user()->id,
            (float) $validated['quantity'],
            $validated['notes'] ?? null
        );

        return back()->with(
            'success',
            'Prekės panaudojimas sėkmingai užregistruotas.'
        );
    }

    public function show(int $id): View
    {
        $item = InventoryItem::query()
            ->findOrFail($id);

        $movements = $item->movements()
            ->with(['repairOrder', 'performedBy'])
            ->latest()
            ->paginate(20);

        return view('inventory.show', compact(
            'item',
            'movements'
        ));
    }
}
