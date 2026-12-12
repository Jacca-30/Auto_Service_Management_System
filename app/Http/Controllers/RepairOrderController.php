<?php

namespace App\Http\Controllers;

use App\Services\RepairOrderService;
use App\Models\RepairOrder;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RepairOrderController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', RepairOrder::class);

        $repairOrders = RepairOrder::query()
            ->forTenant($request->user()->tenant_id)
            ->with([
                'customerVehicle.customer',
                'customerVehicle.vehicle',
                'assignedEmployee',
            ])
            ->latest()
            ->paginate(15);

        return view('repair-orders.index', compact('repairOrders'));
    }

    public function show(Request $request, int $id): View
    {
        $repairOrder = RepairOrder::query()
            ->forTenant($request->user()->tenant_id)
            ->with([
                'customerVehicle.customer',
                'customerVehicle.vehicle',
                'assignedEmployee',
                'diagnostics',
                'estimates',
            ])
            ->findOrFail($id);

        $this->authorize('view', $repairOrder);

        return view('repair-orders.show', compact('repairOrder'));
    }

    public function accept(
        Request $request,
        RepairOrderService $repairOrderService,
        int $id
    ): RedirectResponse {

        $repairOrder = RepairOrder::query()
            ->forTenant($request->user()->tenant_id)
            ->findOrFail($id);

        $this->authorize('update', $repairOrder);

        $accepted = $repairOrderService->accept(
            $repairOrder,
            $request->user()->id
        );

        if (!$accepted) {
            return back()->with(
                'error',
                'Galima priimti tik laukiančią užklausą.'
            );
        }

        return back()->with(
            'success',
            'Remonto užklausa sėkmingai priimta.'
        );
    }

    public function decline(
        Request $request,
        RepairOrderService $repairOrderService,
        int $id
    ): RedirectResponse {

        $repairOrder = RepairOrder::query()
            ->forTenant($request->user()->tenant_id)
            ->findOrFail($id);

        $this->authorize('update', $repairOrder);

        $declined = $repairOrderService->decline($repairOrder);

        if (!$declined) {
            return back()->with(
                'error',
                'Galima atmesti tik laukiančią užklausą.'
            );
        }

        return back()->with(
            'success',
            'Remonto užklausa sėkmingai atmesta.'
        );
    }

    public function complete(
        Request $request,
        RepairOrderService $repairOrderService,
        int $id
    ): RedirectResponse {

        $repairOrder = RepairOrder::query()
            ->forTenant($request->user()->tenant_id)
            ->findOrFail($id);

        $this->authorize('update', $repairOrder);

        $completed = $repairOrderService->complete(
            $id,
            $request->user()->tenant_id,
            $request->user()->id
        );

        if (!$completed) {
            return back()->with(
                'error',
                'Užbaigti galima tik šiuo metu remontuojamą automobilį.'
            );
        }

        return back()->with(
            'success',
            'Remontas užbaigtas, inventoriaus prekės nurašytos.'
        );
    }

    public function cancel(
        Request $request,
        RepairOrderService $repairOrderService,
        int $repairOrderId
    ): RedirectResponse {
        $repairOrder = RepairOrder::query()
            ->forTenant($request->user()->tenant_id)
            ->findOrFail($repairOrderId);

        $this->authorize('update', $repairOrder);

        if (!$repairOrderService->cancel(
            $repairOrder->id,
            $request->user()->tenant_id
        )) {
            return back()->withErrors([
                'status' => 'Šio remonto užsakymo atšaukti negalima.',
            ]);
        }

        return back()->with(
            'success',
            'Remonto užsakymas atšauktas.'
        );
    }
}
