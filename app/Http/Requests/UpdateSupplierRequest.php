<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateSupplierRequest extends StoreSupplierRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        $rules['supplier_name'] = [
            'required',
            'string',
            'max:150',
            Rule::unique('suppliers', 'supplier_name')
                ->ignore(
                    $this->route('supplier')->supplier_id,
                    'supplier_id'
                ),
        ];

        return $rules;
    }
}
