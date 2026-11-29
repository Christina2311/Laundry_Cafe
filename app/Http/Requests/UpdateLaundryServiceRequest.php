<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateLaundryServiceRequest extends StoreLaundryServiceRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        $service = $this->route('laundry_service');

        $rules['item_name'] = [
            'required',
            'string',
            'max:150',
            Rule::unique('sellable_items', 'item_name')
                ->where('item_type', 'laundry')
                ->ignore($service->item_id, 'item_id'),
        ];

        return $rules;
    }
}
