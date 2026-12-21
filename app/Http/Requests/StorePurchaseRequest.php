<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner()
            && $this->user()?->isActive();
    }

    public function rules(): array
    {
        return [
            'source_type' => [
                'required',
                Rule::in(['supplier', 'store', 'other']),
            ],

            'supplier_id' => [
                'exclude_unless:source_type,supplier',
                'required',
                'integer',
                Rule::exists('suppliers', 'supplier_id')->where(function ($query) {
                    $existingSupplierId = $this->route('purchase')?->supplier_id;

                    if ($existingSupplierId) {
                        $query->where(function ($q) use ($existingSupplierId) {
                            $q->where('is_active', true)
                                ->orWhere('supplier_id', $existingSupplierId);
                        });
                    } else {
                        $query->where('is_active', true);
                    }
                }),
            ],

            'source_name' => [
                'exclude_if:source_type,supplier',
                'required',
                'string',
                'max:150',
            ],

            'receipt_number' => [
                'nullable',
                'string',
                'max:50',
            ],

            'purchase_date' => [
                'required',
                'date',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
                'max:100',
            ],

            'items.*' => [
                'required',
                'array:inventory_item_id,quantity_purchased,purchase_unit_id,unit_cost',
            ],

            'items.*.inventory_item_id' => [
                'required',
                'integer',
                Rule::exists(
                    'inventory_items',
                    'inventory_item_id'
                )->where('is_active', true),
            ],

            'items.*.quantity_purchased' => [
                'required',
                'numeric',
                'decimal:0,4',
                'min:0.0001',
                'max:99999999999.9999',
            ],

            'items.*.purchase_unit_id' => [
                'required',
                'integer',
                'exists:measurement_units,unit_id',
            ],

            'items.*.unit_cost' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999.99',
            ],

            'purchase_status' => ['prohibited'],

            'total_amount' => ['prohibited'],

            'recorded_by' => ['prohibited'],
        ];
    }
}
