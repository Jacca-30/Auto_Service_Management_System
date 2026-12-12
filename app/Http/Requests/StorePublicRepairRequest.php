<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePublicRepairRequest extends FormRequest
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
        ];
    }
}
