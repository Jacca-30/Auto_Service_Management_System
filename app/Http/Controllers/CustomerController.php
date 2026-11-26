<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Vehicle;
use App\Services\CustomerVehicleService;
use Illuminate\Http\Request;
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
        Request $request,
        CustomerVehicleService $customerVehicleService
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],

            'vehicle_mode' => ['required', 'in:existing,new'],

            'vehicle_id' => [
                'required_if:vehicle_mode,existing',
                'nullable',
                'integer',
                'exists:vehicles,id',
            ],

            'make' => ['required_if:vehicle_mode,new', 'nullable', 'string', 'max:255'],
            'model' => ['required_if:vehicle_mode,new', 'nullable', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:' . (date('Y') + 1)],
            'fuel_type' => ['nullable', 'string', 'max:100'],
            'engine_code' => ['nullable', 'string', 'max:100'],
            'engine_displacement_cm3' => ['nullable', 'integer', 'min:1'],
            'engine_power_kw' => ['nullable', 'integer', 'min:1'],
            'transmission_type' => ['nullable', 'string', 'max:100'],

            'vin' => ['nullable', 'string', 'max:100'],
            'license_plate' => ['nullable', 'string', 'max:30'],
            'reg_cert_number' => ['nullable', 'string', 'max:100'],
        ]);

        $customerVehicleService->createCustomerWithVehicle(
            $request->user()->tenant_id,
            $validated
        );

        return redirect()
            ->route('customers.index')
            ->with('success', 'Klientas ir jo automobilis sėkmingai pridėti.');
    }
}
