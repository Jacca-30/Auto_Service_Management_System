<?php

namespace App\Http\Controllers;

use App\Models\RepairOrder;
use App\Services\DiagnosticService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

class DiagnosticController extends Controller
{
    public function store(
        Request $request,
        DiagnosticService $diagnosticService,
        int $repairOrderId
    ): RedirectResponse {
        $validated = $request->validate([
            'findings' => ['required', 'string', 'max:5000'],
            'recommendations' => ['nullable', 'string', 'max:5000'],
        ]);

        $repairOrder = RepairOrder::query()
            ->forTenant($request->user()->tenant_id)
            ->findOrFail($repairOrderId);

        $this->authorize('update', $repairOrder);

        $created = $diagnosticService->create(
            $repairOrder,
            $validated,
            $request->user()->id
        );

        if (!$created) {
            return back()->with(
                'error',
                'Diagnostiką galima atlikti tik priimtam arba diagnozuojamam užsakymui.'
            );
        }

        return back()->with(
            'success',
            'Diagnostika sėkmingai išsaugota. Užsakymas laukia sąmatos sudarymo.'
        );
    }
}
