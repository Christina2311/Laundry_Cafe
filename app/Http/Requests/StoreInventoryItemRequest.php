<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() === true
            && $this->user()->isActive();
    }

    protected function prepareForValidation(): void
    {
        $hasConversion = filter_var($this->input('has_conversion', false), FILTER_VALIDATE_BOOLEAN);

        $this->merge([
            'has_conversion' => $hasConversion,
            'buying_unit_id' => $hasConversion ? $this->input('buying_unit_id') : null,
            'conversion_factor' => $hasConversion ? $this->input('conversion_factor') : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'item_name' => [
                'required',
                'string',
                'max:150',
                'unique:inventory_items,item_name',
            ],

            'category_id' => [
                'required',
                'integer',
                Rule::exists('inventory_categories', 'category_id'),
            ],

            'base_unit_id' => [
                'required',
                'integer',
                Rule::exists('measurement_units', 'unit_id'),
            ],

            'reorder_level' => [
                'required',
                'numeric',
                'decimal:0,4',
                'min:0',
                'max:99999999999.9999',
            ],

            'has_conversion' => ['boolean'],

            'buying_unit_id' => [
                'nullable',
                'required_if:has_conversion,true',
                'integer',
                Rule::exists('measurement_units', 'unit_id'),
                'different:base_unit_id',
            ],

            'conversion_factor' => [
                'nullable',
                'required_if:has_conversion,true',
                'numeric',
                'regex:/^\d{1,10}(\.\d{1,8})?$/',
                'gt:0',
                'max:9999999999.99999999',
            ],

            'current_stock' => ['prohibited'],

            'is_active' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'buying_unit_id.required_if' => 'Select the buying / container unit.',
            'buying_unit_id.different' => 'Buying unit must be different from the base unit.',
            'conversion_factor.required_if' => 'Enter how many base units are inside 1 container.',
            'conversion_factor.gt' => 'Conversion amount must be greater than zero.',
            'conversion_factor.regex' => 'Conversion amount can have at most 10 digits and 8 decimal places.',
        ];
    }
}
