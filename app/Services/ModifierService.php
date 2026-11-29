<?php

namespace App\Services;

use App\Models\SellableItem;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Brick\Math\Exception\MathException;
use Illuminate\Validation\ValidationException;

class ModifierService
{
    private const MAX_QUANTITY = '99999999999.9999';

    private const MAX_PRICE = '9999999999.99';

    public function __construct(
        private UnitConversionService $conversionService
    ) {}

    public function calculateModifiers(
        int $itemId,
        string|int $orderQuantity,
        array $selections = []
    ): array {
        $quantity = $this->validateQuantity(
            $orderQuantity,
            'quantity'
        );

        $product = SellableItem::with([
            'menuItem',
            'modifierGroups.options.ingredients.inventoryItem.baseUnit',
            'modifierGroups.options.ingredients.unit',
        ])->findOrFail($itemId);

        if (
            $product->item_type !== 'cafe'
            || !$product->is_active
            || !$product->menuItem?->is_active
        ) {
            throw ValidationException::withMessages([
                'item_id' =>
                'The selected café product is unavailable.',
            ]);
        }

        $groups = $product->modifierGroups;

        $options = $groups
            ->flatMap(fn($group) => $group->options)
            ->keyBy('modifier_option_id');

        $selectedIds = [];

        $groupQuantities = [];

        $calculatedModifiers = [];

        $requirements = [];

        $totalAdditionalPrice = BigDecimal::of('0.00');

        foreach ($selections as $selection) {
            if (
                !is_array($selection)
                || !isset(
                    $selection['modifier_option_id'],
                    $selection['quantity']
                )
            ) {
                throw ValidationException::withMessages([
                    'modifiers' =>
                    'Invalid modifier selection.',
                ]);
            }

            $optionId = filter_var(
                $selection['modifier_option_id'],
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($optionId === false) {
                throw ValidationException::withMessages([
                    'modifiers' =>
                    'Invalid modifier option ID.',
                ]);
            }

            if (isset($selectedIds[$optionId])) {
                throw ValidationException::withMessages([
                    'modifiers' =>
                    'Duplicate modifier selection.',
                ]);
            }

            $selectedIds[$optionId] = true;

            $option = $options->get($optionId);

            if (!$option) {
                throw ValidationException::withMessages([
                    'modifiers' =>
                    'The selected modifier does not belong to this product.',
                ]);
            }

            $modifierQuantity = $this->validateQuantity(
                $selection['quantity'],
                'modifiers'
            );

            if ($modifierQuantity->isGreaterThan($quantity)) {
                throw ValidationException::withMessages([
                    'modifiers' =>
                    'Modifier quantity cannot exceed product quantity.',
                ]);
            }

            $groupId = $option->modifier_group_id;

            $group = $groups->firstWhere(
                'modifier_group_id',
                $groupId
            );

            $groupQuantities[$groupId] = (
                $groupQuantities[$groupId]
                ?? BigDecimal::of('0')
            )->plus($modifierQuantity);

            // One option per group for each product unit.
            if (
                $groupQuantities[$groupId]
                ->isGreaterThan($quantity)
            ) {
                throw ValidationException::withMessages([
                    'modifiers' =>
                    "Too many selections for {$group->group_name}.",
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Calculate additional price
            |--------------------------------------------------------------------------
            */

            $unitPrice = BigDecimal::of(
                $option->additional_price
            );

            if ($unitPrice->isLessThan('0')) {
                throw ValidationException::withMessages([
                    'modifiers' =>
                    'Invalid modifier price configuration.',
                ]);
            }

            $linePrice = $unitPrice
                ->multipliedBy($modifierQuantity)
                ->toScale(2);

            $totalAdditionalPrice = $totalAdditionalPrice
                ->plus($linePrice);

            if (
                $totalAdditionalPrice
                ->isGreaterThan(self::MAX_PRICE)
            ) {
                throw ValidationException::withMessages([
                    'modifiers' =>
                    'Total modifier price exceeds the allowed limit.',
                ]);
            }

            $calculatedModifiers[] = [
                'modifier_group_id' => $groupId,

                'group_name' => $group->group_name,

                'modifier_option_id' =>
                $option->modifier_option_id,

                'option_name' => $option->option_name,

                'quantity' => (string) $modifierQuantity,

                'additional_price' =>
                (string) $unitPrice->toScale(2),

                'line_total' => (string) $linePrice,
            ];

            /*
            |--------------------------------------------------------------------------
            | Calculate additional ingredient consumption
            |--------------------------------------------------------------------------
            */

            foreach ($option->ingredients as $ingredient) {
                $item = $ingredient->inventoryItem;

                if (!$item || !$item->is_active) {
                    throw ValidationException::withMessages([
                        'modifiers' =>
                        "An ingredient for {$option->option_name} is unavailable.",
                    ]);
                }

                $conversion = $this->conversionService
                    ->convertToBase(
                        $item,
                        (int) $ingredient->unit_id,
                        $ingredient->quantity_required
                    );

                $requiredQuantity = BigDecimal::of(
                    $conversion['base_quantity']
                )->multipliedBy($modifierQuantity);

                if (
                    $requiredQuantity
                    ->isGreaterThan(self::MAX_QUANTITY)
                ) {
                    throw ValidationException::withMessages([
                        'modifiers' =>
                        'Required ingredient quantity exceeds the allowed limit.',
                    ]);
                }

                $requirements[] = [
                    'modifier_option_id' =>
                    $option->modifier_option_id,

                    'modifier_ingredient_id' =>
                    $ingredient->modifier_ingredient_id,

                    'inventory_item_id' =>
                    $item->inventory_item_id,

                    'inventory_item_name' =>
                    $item->item_name,

                    'quantity_per_modifier' =>
                    $ingredient->quantity_required,

                    'modifier_unit' =>
                    $ingredient->unit->abbreviation,

                    'conversion_factor' =>
                    $conversion['conversion_factor'],

                    'base_quantity_per_modifier' =>
                    $conversion['base_quantity'],

                    'base_unit_id' =>
                    $item->base_unit_id,

                    'base_unit' =>
                    $item->baseUnit->abbreviation,

                    'required_quantity' =>
                    (string) $requiredQuantity->toScale(4),
                ];
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Validate required modifier groups
        |--------------------------------------------------------------------------
        */

        foreach ($groups as $group) {
            if (!$group->is_required) {
                continue;
            }

            $selectedQuantity =
                $groupQuantities[$group->modifier_group_id]
                ?? BigDecimal::of('0');

            if (!$selectedQuantity->isEqualTo($quantity)) {
                throw ValidationException::withMessages([
                    'modifiers' =>
                    "A selection is required for {$group->group_name} on every product unit.",
                ]);
            }
        }

        return [
            'item_id' => $product->item_id,

            'item_name' => $product->item_name,

            'order_quantity' => (string) $quantity,

            'modifiers' => $calculatedModifiers,

            'total_additional_price' =>
            (string) $totalAdditionalPrice->toScale(2),

            'requirements' => $requirements,
        ];
    }

    private function validateQuantity(
        mixed $quantity,
        string $field
    ): BigDecimal {
        if (!is_string($quantity) && !is_int($quantity)) {
            throw ValidationException::withMessages([
                $field => 'Quantity must be a positive whole number.',
            ]);
        }

        try {
            $value = BigDecimal::of($quantity)
                ->toScale(0, RoundingMode::Unnecessary);
        } catch (MathException $exception) {
            throw ValidationException::withMessages([
                $field => 'Quantity must be a positive whole number.',
            ]);
        }

        if (
            $value->isLessThanOrEqualTo('0')
            || $value->isGreaterThan(self::MAX_QUANTITY)
        ) {
            throw ValidationException::withMessages([
                $field => 'Quantity is outside the allowed range.',
            ]);
        }

        return $value;
    }
}
