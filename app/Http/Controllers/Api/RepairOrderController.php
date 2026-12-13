<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RepairOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RepairOrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        abort_if($tenantId === null, 403);

        $repairOrders = RepairOrder::forTenant($tenantId)
            ->latest()
            ->get(['id', 'status', 'customer_complaint', 'created_at']);

        return response()->json($repairOrders);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        abort_if($tenantId === null, 403);

        $repairOrder = RepairOrder::forTenant($tenantId)
            ->select(['id', 'status', 'customer_complaint'])
            ->findOrFail($id);

        return response()->json($repairOrder);
    }
}
