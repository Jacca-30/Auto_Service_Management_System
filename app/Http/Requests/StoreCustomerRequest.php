<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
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

            'make' => ['required_if:vehicle_mode,new', 'nullable', 'string', 'max:40'],
            'model' => ['required_if:vehicle_mode,new', 'nullable', 'string', 'max:40'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:' . (date('Y') + 1)],
            'fuel_type' => ['nullable', 'string', 'max:40'],
            'engine_code' => ['nullable', 'string', 'max:40'],
            'engine_displacement_cm3' => ['nullable', 'integer', 'min:1'],
            'engine_power_kw' => ['nullable', 'integer', 'min:1'],
            'transmission_type' => ['nullable', 'string', 'max:50'],

            'vin' => ['nullable', 'string', 'max:17'],
            'license_plate' => ['nullable', 'string', 'max:6'],
            'reg_cert_number' => ['nullable', 'string', 'max:9'],
        ];
    }
}
