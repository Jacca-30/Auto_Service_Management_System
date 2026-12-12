<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\PublicRepairRequestService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

class PublicRepairRequestController extends Controller
{
    public function store(
        Request $request,
        Tenant $tenant,
        PublicRepairRequestService $publicRepairRequestService
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],

            'make' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'year' => ['required', 'integer', 'min:1886', 'max:' . (date('Y') + 1)],
            'fuel_type' => ['required', 'string', 'max:50'],
            'engine_code' => ['nullable', 'string', 'max:50'],
            'engine_displacement_cm3' => ['nullable', 'integer', 'min:1'],
            'engine_power_kw' => ['nullable', 'integer', 'min:1'],
            'transmission_type' => ['required', 'string', 'max:50'],

            'vin' => ['nullable', 'string', 'max:17'],
            'license_plate' => ['required', 'string', 'max:20'],
            'reg_cert_number' => ['nullable', 'string', 'max:100'],

            'customer_complaint' => ['required', 'string', 'max:5000'],
        ]);

        $publicRepairRequestService->create($tenant, $validated);

        return back()->with(
            'success',
            'Remonto užklausa sėkmingai pateikta.'
        );
    }
}
