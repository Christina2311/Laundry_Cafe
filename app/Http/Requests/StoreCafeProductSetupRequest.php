<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCafeProductSetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() === true
            && $this->user()->isActive();
    }

    protected function prepareForValidation(): void
    {
        $variants = collect($this->input('variants', []))
            ->map(function ($variant) {
                if (!is_array($variant)) {
                    return $variant;
                }

                $includeRecipe = filter_var($variant['include_recipe'] ?? false, FILTER_VALIDATE_BOOLEAN);

                return [
                    ...$variant,
                    'item_name' => is_string($variant['item_name'] ?? null)
                        ? trim($variant['item_name'])
                        : ($variant['item_name'] ?? null),
                    'recipe_name' => is_string($variant['recipe_name'] ?? null) && trim($variant['recipe_name']) !== ''
                        ? trim($variant['recipe_name'])
                        : 'Standard Recipe',
                    'include_recipe' => $includeRecipe,
                    'ingredients' => $includeRecipe ? ($variant['ingredients'] ?? []) : [],
                ];
            })
            ->values()
            ->all();

        $this->merge([
            'menu_item_name' => is_string($this->menu_item_name)
                ? trim($this->menu_item_name)
                : $this->menu_item_name,
            'category' => is_string($this->category)
                ? trim($this->category)
                : $this->category,
            'variants' => $variants,
        ]);
    }

    public function rules(): array
    {
        $isExistingMenu = $this->input('menu_mode') === 'existing';

        return [
            'menu_mode' => ['required', Rule::in(['new', 'existing'])],

            'menu_item_id' => [
                Rule::requiredIf($isExistingMenu),
                'nullable',
                'integer',
                Rule::exists('menu_items', 'menu_item_id')->where('is_active', true),
            ],

            'menu_item_name' => [
                Rule::requiredIf(!$isExistingMenu),
                'nullable',
                'string',
                'max:150',
                ...(!$isExistingMenu ? [Rule::unique('menu_items', 'menu_item_name')] : []),
            ],

            'category' => [
                Rule::requiredIf(!$isExistingMenu),
                'nullable',
                'string',
                'max:100',
            ],

            'description' => ['nullable', 'string', 'max:2000'],

            'variants' => ['required', 'array', 'min:1', 'max:20'],

            'variants.*.item_name' => [
                'required',
                'string',
                'max:150',
                'distinct',
                Rule::unique('sellable_items', 'item_name')->where('item_type', 'cafe'),
            ],

            'variants.*.current_price' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0.01',
                'max:9999999999.99',
            ],

            'variants.*.include_recipe' => ['nullable', 'boolean'],

            'variants.*.recipe_name' => ['required', 'string', 'max:150'],

            'variants.*.ingredients' => ['nullable', 'array', 'max:100'],

            'variants.*.ingredients.*.inventory_item_id' => [
                'required',
                'integer',
                Rule::exists('inventory_items', 'inventory_item_id')->where('is_active', true),
            ],

            'variants.*.ingredients.*.quantity_required' => [
                'required',
                'numeric',
                'decimal:0,4',
                'min:0.0001',
                'max:99999999999.9999',
            ],

            'variants.*.ingredients.*.unit_id' => [
                'required',
                'integer',
                'exists:measurement_units,unit_id',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'variants.*.item_name.distinct' => 'Each product variant must have a distinct name.',
            'variants.*.item_name.unique' => 'A café product with this name already exists.',
        ];
    }
}
