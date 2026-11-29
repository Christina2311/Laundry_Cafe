<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceConsumableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner()
            && $this->user()->is_active;
    }

    public function rules(): array
    {
        $service = $this->route('laundry_service');

        return [
            'inventory_item_id' => [
                'required',
                'integer',

                Rule::exists(
                    'inventory_items',
                    'inventory_item_id'
                )->where('is_active', true),

                Rule::unique(
                    'service_consumables',
                    'inventory_item_id'
                )->where('item_id', $service->item_id),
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

            'item_id' => ['prohibited'],
        ];
    }
}
