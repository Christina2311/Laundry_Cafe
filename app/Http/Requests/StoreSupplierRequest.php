<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner()
            && $this->user()?->isActive();
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->supplier_name)) {
            $this->merge([
                'supplier_name' => trim($this->supplier_name),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'supplier_name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('suppliers', 'supplier_name'),
            ],

            'contact_number' => [
                'nullable',
                'string',
                'max:30',
            ],

            'address' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }
}
