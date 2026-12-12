<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerVehicle;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;

class CustomerVehicleService
{
    public function createCustomerWithVehicle(
        int $tenantId,
        array $data
    ): Customer {
        return DB::transaction(function () use ($tenantId, $data) {
            $customer = new Customer([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
            ]);

            $customer->tenant_id = $tenantId;
            $customer->save();

            $this->attachVehicle($customer, $data);

            return $customer;
        });
    }

    public function findExistingVehicle(
        Customer $customer,
        ?string $licensePlate
    ): ?CustomerVehicle {
        if (blank($licensePlate)) {
            return null;
        }

        return $customer->customerVehicles()
            ->where('license_plate', $licensePlate)
            ->first();
    }

    public function attachVehicle(
        Customer $customer,
        array $data
    ): CustomerVehicle {
        if ($data['vehicle_mode'] === 'existing') {
            $vehicle = Vehicle::findOrFail($data['vehicle_id']);
        } else {
            $vehicle = Vehicle::firstOrCreate([
                'make' => $data['make'],
                'model' => $data['model'],
                'year' => $data['year'] ?? null,
                'fuel_type' => $data['fuel_type'] ?? null,
                'engine_code' => $data['engine_code'] ?? null,
                'engine_displacement_cm3' => $data['engine_displacement_cm3'] ?? null,
                'engine_power_kw' => $data['engine_power_kw'] ?? null,
                'transmission_type' => $data['transmission_type'] ?? null,
            ]);
        }

        return $customer->customerVehicles()->create([
            'vehicle_id' => $vehicle->id,
            'vin' => $data['vin'] ?? null,
            'license_plate' => $data['license_plate'] ?? null,
            'reg_cert_number' => $data['reg_cert_number'] ?? null,
        ]);
    }

    public function attachVehicleWithTransaction(
        Customer $customer,
        array $data
    ): CustomerVehicle {
        return DB::transaction(function () use ($customer, $data) {
            return $this->attachVehicle($customer, $data);
        });
    }
}
