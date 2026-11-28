<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateModifierGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner()
            && $this->user()->is_active;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'group_name' => trim(
                (string) $this->input('group_name')
            ),
        ]);
    }

    public function rules(): array
    {
        $group = $this->route('modifier_group');

        return [
            'group_name' => [
                'required',
                'string',
                'max:100',

                Rule::unique(
                    'modifier_groups',
                    'group_name'
                )
                    ->where('item_id', $group->item_id)
                    ->ignore(
                        $group->modifier_group_id,
                        'modifier_group_id'
                    ),
            ],

            'is_required' => [
                'required',
                'boolean',
            ],

            'item_id' => ['prohibited'],
        ];
    }
}
