<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLaundryServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner()
            && $this->user()->is_active;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->item_name)) {
            $this->merge([
                'item_name' => trim($this->item_name),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'item_name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('sellable_items', 'item_name')
                    ->where('item_type', 'laundry'),
            ],

            'current_price' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0.01',
                'max:9999999999.99',
            ],

            'counts_as_load' => [
                'required',
                'boolean',
            ],

            'counts_as_piece' => [
                'required',
                'boolean',
            ],

            'menu_item_id' => ['prohibited'],
            'item_type' => ['prohibited'],
            'is_active' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (
                $this->boolean('counts_as_load')
                && $this->boolean('counts_as_piece')
            ) {
                $validator->errors()->add(
                    'counts_as_load',
                    'A service cannot count as both a load and a piece.'
                );
            }
        });
    }
}
