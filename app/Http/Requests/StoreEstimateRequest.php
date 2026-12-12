<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEstimateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.inventory_item_id' => ['nullable', 'integer'],
            'items.*.type' => ['required', 'in:labor,part,material'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.oem_number' => ['nullable', 'string', 'max:255'],
            'items.*.ap_number' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => [
                'required_if:items.*.type,part,material',
                'nullable',
                'numeric',
                'min:0',
                'decimal:0,2',
            ],
        ];
    }
}
