<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\RepairOrder;
use App\Models\Tenant;
use App\Scopes\TenantScope;
use Illuminate\Support\Facades\DB;

class PublicRepairRequestService
{
    public function __construct(
        private CustomerVehicleService $customerVehicleService
    ) {}

    public function create(Tenant $tenant, array $data): RepairOrder
    {
        return DB::transaction(function () use ($tenant, $data) {
            $customer = Customer::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenant->id)
                ->where('email', $data['email'])
                ->first();

            $data['vehicle_mode'] = 'new';

            if (!$customer) {
                $customer = $this->customerVehicleService
                    ->createCustomerWithVehicle($tenant->id, $data);

                $customerVehicle = $customer->customerVehicles()
                    ->latest('id')
                    ->firstOrFail();
            } else {
                $customerVehicle = $this->customerVehicleService
                    ->findExistingVehicle($customer, $data['license_plate']);

                if (!$customerVehicle) {
                    $customerVehicle = $this->customerVehicleService
                        ->attachVehicle($customer, $data);
                }
            }

            $repairOrder = new RepairOrder();
            $repairOrder->tenant_id = $tenant->id;
            $repairOrder->customer_vehicle_id = $customerVehicle->id;
            $repairOrder->status = 'pending';
            $repairOrder->customer_complaint = $data['customer_complaint'];
            $repairOrder->save();

            return $repairOrder;
        });
    }
}
