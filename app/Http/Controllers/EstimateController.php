<?php

namespace App\Http\Controllers;

use App\Services\EstimateService;
use App\Models\RepairOrder;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Models\Estimate;
use App\Models\InventoryItem;

class EstimateController extends Controller
{
    public function create(
        Request $request,
        EstimateService $estimateService,
        int $repairOrderId
    ): View {
        $repairOrder = RepairOrder::query()
            ->forTenant($request->user()->tenant_id)
            ->with(['customerVehicle.customer', 'customerVehicle.vehicle'])
            ->findOrFail($repairOrderId);

        $this->authorize('update', $repairOrder);

        abort_unless(
            $estimateService->canCreateEstimate($repairOrder),
            403,
            'Netinkama remonto būsena sąmatai kurti.'
        );

        $inventoryItems = InventoryItem::query()
            ->where('tenant_id', $request->user()->tenant_id)
            ->orderBy('name')
            ->get();

        $tenant = $repairOrder->tenant()->firstOrFail();

        return view('estimates.create', compact('repairOrder', 'inventoryItems', 'tenant'));
    }

    public function store(
        Request $request,
        EstimateService $estimateService,
        int $repairOrderId
    ): RedirectResponse {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.inventory_item_id' => ['nullable', 'integer'],
            'items.*.type' => ['required', 'in:labor,part,material'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.oem_number' => ['nullable', 'string', 'max:255'],
            'items.*.ap_number' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required_if:items.*.type,part,material', 'nullable', 'numeric', 'min:0', 'decimal:0,2',],
        ]);

        $repairOrder = RepairOrder::query()
            ->forTenant($request->user()->tenant_id)
            ->findOrFail($repairOrderId);

        $this->authorize('update', $repairOrder);

        $estimateService->create(
            $repairOrder,
            $validated['items'],
            $request->user()->id
        );

        return redirect()
            ->route('repair-orders.show', $repairOrderId)
            ->with('success', 'Sąmata sėkmingai sukurta.');
    }



    public function send(
        Request $request,
        EstimateService $estimateService,
        int $estimateId
    ): RedirectResponse {
        $estimate = Estimate::query()
            ->whereHas('repairOrder', function ($query) use ($request) {
                $query->forTenant($request->user()->tenant_id);
            })
            ->with([
                'items',
                'repairOrder.customerVehicle.customer',
                'repairOrder.customerVehicle.vehicle',
            ])
            ->findOrFail($estimateId);

        $this->authorize('update', $estimate->repairOrder);

        $estimateService->send($estimate);

        return back()->with(
            'success',
            'Sąmata sėkmingai išsiųsta klientui.'
        );
    }
}
