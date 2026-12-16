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

    public const GROUP_PREFIXES = [
        'drop_off' => 'Full Service - ',
        'self_service' => 'Self Service - ',
        'add_on' => 'Add On - ',
        'self_extra' => 'Self Add On - ',
    ];

    protected function prepareForValidation(): void
    {
        if (is_string($this->item_name)) {
            $name = trim($this->item_name);
            $group = $this->input('service_group');

            if ($name !== '' && is_string($group) && isset(self::GROUP_PREFIXES[$group])) {
                $clean = preg_replace('/^(Full Service|Self Service|Self Add On|Add On)\s*-\s*/i', '', $name) ?? $name;
                $name = trim($clean) !== '' ? self::GROUP_PREFIXES[$group] . trim($clean) : '';
            }

            $this->merge([
                'item_name' => $name,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'service_group' => [
                'nullable',
                Rule::in(array_keys(self::GROUP_PREFIXES)),
            ],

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
