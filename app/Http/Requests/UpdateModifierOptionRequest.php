<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateModifierOptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner()
            && $this->user()->is_active;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('option_name'))) {
            $this->merge([
                'option_name' => trim(
                    $this->input('option_name')
                ),
            ]);
        }
    }

    public function rules(): array
    {
        $group = $this->route('modifier_group');
        $option = $this->route('modifier_option');

        return [
            'option_name' => [
                'required',
                'string',
                'max:100',

                Rule::unique(
                    'modifier_options',
                    'option_name'
                )
                    ->where(
                        'modifier_group_id',
                        $group->modifier_group_id
                    )
                    ->ignore(
                        $option->modifier_option_id,
                        'modifier_option_id'
                    ),
            ],

            'additional_price' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999.99',
            ],

            'modifier_group_id' => ['prohibited'],
        ];
    }
}
