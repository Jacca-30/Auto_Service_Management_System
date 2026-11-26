<?php

namespace App\Http\Controllers;

use App\Services\EstimateService;
use App\Models\Estimate;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

class EstimateResponseController extends Controller
{
    public function show(string $token): View
    {
        $estimate = Estimate::query()
            ->where('approval_token_hash', hash('sha256', $token))
            ->where('is_current', true)
            ->where('status', 'sent')
            ->where('expires_at', '>', now())
            ->with([
                'items',
                'repairOrder.customerVehicle.customer',
                'repairOrder.customerVehicle.vehicle',
            ])
            ->firstOrFail();

        return view('estimates.response', compact('estimate', 'token'));
    }

    public function approve(
        EstimateService $estimateService,
        string $token
    ): RedirectResponse {
        return $this->respond($estimateService, $token, 'approved');
    }

    public function reject(
        EstimateService $estimateService,
        string $token
    ): RedirectResponse {
        return $this->respond($estimateService, $token, 'rejected');
    }

    private function respond(
        EstimateService $estimateService,
        string $token,
        string $status
    ): RedirectResponse {
        $result = $estimateService->respond($token, $status);

        if (!$result) {
            return redirect()->route('estimates.result', [
                'status' => 'invalid',
            ]);
        }

        return redirect()->route('estimates.result', [
            'status' => $status,
        ]);
    }

    public function result(string $status): View
    {
        abort_unless(
            in_array($status, ['approved', 'rejected', 'invalid'], true),
            404
        );

        return view('estimates.result', compact('status'));
    }
}
