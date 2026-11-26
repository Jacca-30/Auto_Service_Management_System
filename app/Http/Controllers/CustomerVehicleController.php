<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Vehicle;
use App\Services\CustomerVehicleService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

class CustomerVehicleController extends Controller
{
    public function show(int $customerId): View
    {
        $customer = Customer::with('customerVehicles.vehicle')
            ->findOrFail($customerId);

        return view('customers.show', compact('customer'));
    }

    public function create(int $customerId): View
    {
        $customer = Customer::findOrFail($customerId);

        $vehicles = Vehicle::query()
            ->orderBy('make')
            ->orderBy('model')
            ->get();

        return view('customer-vehicles.create', compact('customer', 'vehicles'));
    }

    public function store(
        Request $request,
        int $customerId,
        CustomerVehicleService $customerVehicleService
    ): RedirectResponse {
        $customer = Customer::findOrFail($customerId);

        $validated = $request->validate([
            'vehicle_mode' => ['required', 'in:existing,new'],

            'vehicle_id' => [
                'required_if:vehicle_mode,existing',
                'nullable',
                'integer',
                'exists:vehicles,id',
            ],

            'make' => ['required_if:vehicle_mode,new', 'nullable', 'string', 'max:100'],
            'model' => ['required_if:vehicle_mode,new', 'nullable', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'min:1886', 'max:' . (date('Y') + 1)],
            'fuel_type' => ['nullable', 'string', 'max:50'],
            'engine_code' => ['nullable', 'string', 'max:50'],
            'engine_displacement_cm3' => ['nullable', 'integer', 'min:1'],
            'engine_power_kw' => ['nullable', 'integer', 'min:1'],
            'transmission_type' => ['nullable', 'string', 'max:50'],

            'vin' => ['nullable', 'string', 'max:17'],
            'license_plate' => ['nullable', 'string', 'max:20'],
            'reg_cert_number' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use (
            $customer,
            $validated,
            $customerVehicleService
        ) {
            $customerVehicleService->attachVehicle($customer, $validated);
        });

        return redirect()
            ->route('customers.index')
            ->with('success', 'Automobilis sėkmingai pridėtas klientui.');
    }
}
