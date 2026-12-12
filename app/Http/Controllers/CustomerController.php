<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Models\Customer;
use App\Models\Vehicle;
use App\Services\CustomerVehicleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(): View
    {
        $customers = Customer::query()
            ->orderBy('name')
            ->paginate(15);

        return view('customers.index', compact('customers'));
    }

    public function create(): View
    {
        $vehicles = Vehicle::query()
            ->orderBy('make')
            ->orderBy('model')
            ->get();

        return view('customers.create', compact('vehicles'));
    }

    public function store(
        StoreCustomerRequest $request,
        CustomerVehicleService $customerVehicleService
    ): RedirectResponse {
        $customerVehicleService->createCustomerWithVehicle(
            $request->user()->tenant_id,
            $request->validated()
        );

        return redirect()
            ->route('customers.index')
            ->with('success', 'Klientas ir jo automobilis sėkmingai pridėti.');
    }
}
