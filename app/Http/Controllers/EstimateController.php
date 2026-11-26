<?php

namespace App\Http\Controllers;

use App\Services\EstimateService;
use App\Models\RepairOrder;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use App\Mail\EstimateSentMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Models\Estimate;
use App\Models\InventoryItem;
use Illuminate\Validation\ValidationException;

class EstimateController extends Controller
{
    public function create(Request $request, int $repairOrderId): View
    {
        $repairOrder = RepairOrder::query()
            ->forTenant($request->user()->tenant_id)
            ->with(['customerVehicle.customer', 'customerVehicle.vehicle'])
            ->findOrFail($repairOrderId);

        if ($repairOrder->status !== 'diagnosing' ||
            $repairOrder->diagnostics()->doesntExist()) {
            abort(403, 'Sąmatą galima kurti tik atlikus diagnostiką.');
        }

        $inventoryItems = InventoryItem::query()
            ->orderBy('name')
            ->get();

        return view('estimates.create', compact('repairOrder', 'inventoryItems'));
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
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $repairOrder = RepairOrder::query()
            ->forTenant($request->user()->tenant_id)
            ->findOrFail($repairOrderId);

        if (
            $repairOrder->status !== 'diagnosing' ||
            $repairOrder->diagnostics()->doesntExist()
        ) {
            return back()->with(
                'error',
                'Sąmatą galima kurti tik atlikus diagnostiką.'
            );
        }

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

        if (!$estimate->is_current || $estimate->status !== 'draft') {
            return back()->with(
                'error',
                'Galima siųsti tik aktualią nepatvirtintą sąmatą.'
            );
        }

        if ($estimate->repairOrder->status !== 'diagnosing') {
            return back()->with(
                'error',
                'Sąmatą galima siųsti tik diagnostikos etape.'
            );
        }

        $estimateService->send($estimate);

        return back()->with(
            'success',
            'Sąmata sėkmingai išsiųsta klientui.'
        );
    }
}
