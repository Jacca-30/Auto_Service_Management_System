<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePublicRepairRequest;
use App\Models\Tenant;
use App\Services\PublicRepairRequestService;
use Illuminate\Http\RedirectResponse;

class PublicRepairRequestController extends Controller
{
    public function store(
        StorePublicRepairRequest $request,
        Tenant $tenant,
        PublicRepairRequestService $publicRepairRequestService
    ): RedirectResponse {
        $publicRepairRequestService->create(
            $tenant,
            $request->validated()
        );

        return back()->with(
            'success',
            'Remonto užklausa sėkmingai pateikta.'
        );
    }
}
