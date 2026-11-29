<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreModifierIngredientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner()
            && $this->user()->is_active;
    }

    public function rules(): array
    {
        $option = $this->route('modifier_option');

        return [
            'inventory_item_id' => [
                'required',
                'integer',

                Rule::exists(
                    'inventory_items',
                    'inventory_item_id'
                )->where('is_active', true),

                Rule::unique(
                    'modifier_option_ingredients',
                    'inventory_item_id'
                )->where(
                    'modifier_option_id',
                    $option->modifier_option_id
                ),
            ],

            'quantity_required' => [
                'required',
                'numeric',
                'decimal:0,4',
                'min:0.0001',
                'max:99999999999.9999',
            ],

            'unit_id' => [
                'required',
                'integer',
                'exists:measurement_units,unit_id',
            ],

            'modifier_option_id' => ['prohibited'],
        ];
    }
}
