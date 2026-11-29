<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreModifierGroupRequest extends FormRequest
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
        return [
            'item_id' => [
                'required',
                'integer',
                Rule::exists('sellable_items', 'item_id')
                    ->where('item_type', 'cafe'),
            ],

            'group_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique(
                    'modifier_groups',
                    'group_name'
                )->where('item_id', $this->input('item_id')),
            ],

            'is_required' => [
                'required',
                'boolean',
            ],
        ];
    }
}
