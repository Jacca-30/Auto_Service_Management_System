<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerVehicleRequest;
use App\Models\Customer;
use App\Models\Vehicle;
use App\Services\CustomerVehicleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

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
        StoreCustomerVehicleRequest $request,
        int $customerId,
        CustomerVehicleService $customerVehicleService
    ): RedirectResponse {
        $customer = Customer::findOrFail($customerId);

        $customerVehicleService->attachVehicle(
            $customer,
            $request->validated()
        );

        return redirect()
            ->route('customers.index')
            ->with('success', 'Automobilis sėkmingai pridėtas klientui.');
    }
}
