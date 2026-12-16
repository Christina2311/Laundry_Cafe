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
        $merge = [];

        if (is_string($this->supplier_name)) {
            $merge['supplier_name'] = trim($this->supplier_name);
        }

        if (is_string($this->contact_number)) {
            $trimmed = trim($this->contact_number);
            $merge['contact_number'] = $trimmed === '' ? null : $trimmed;
        }

        if ($merge !== []) {
            $this->merge($merge);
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
                'regex:/^(?=.*\d)[0-9+\-\s()]{7,30}$/',
            ],

            'address' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'contact_number.regex' => 'Contact number must be 7 to 30 characters and contain only digits or +, -, spaces, and parentheses.',
        ];
    }
}
