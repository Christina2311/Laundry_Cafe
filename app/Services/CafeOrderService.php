<?php

namespace App\Services;

use App\Models\SellableItem;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Validation\ValidationException;

class CafeOrderService
{
    private const MAX_AMOUNT = '9999999999.99';

    public function __construct(
        private RecipeService $recipeService,
        private ModifierService $modifierService
    ) {}

    public function calculateOrderLine(
        int $itemId,
        string|int $quantity,
        array $selections = []
    ): array {
        // Calculate base recipe requirements.
        $recipe = $this->recipeService
            ->calculateConsumption(
                $itemId,
                $quantity
            );

        // Calculate modifier prices and requirements.
        $modifiers = $this->modifierService
            ->calculateModifiers(
                $itemId,
                $quantity,
                $selections
            );

        $product = SellableItem::findOrFail($itemId);

        // Combine base recipe and modifier requirements.
        $requirements = $this->recipeService
            ->aggregateRequirements([
                $recipe,
                $modifiers,
            ]);

        // Calculate pricing.
        $unitPrice = BigDecimal::of(
            $product->current_price
        );

        $orderQuantity = BigDecimal::of(
            $recipe['order_quantity']
        );

        $baseSubtotal = $unitPrice
            ->multipliedBy($orderQuantity);

        $modifierSubtotal = BigDecimal::of(
            $modifiers['total_additional_price']
        );

        $lineTotal = $baseSubtotal
            ->plus($modifierSubtotal);

        if (
            !$unitPrice->isPositive()
            || $lineTotal->isGreaterThan(self::MAX_AMOUNT)
        ) {
            throw ValidationException::withMessages([
                'price' => 'Invalid order line amount.',
            ]);
        }

        // Check combined inventory requirements.
        $availability = $this->recipeService
            ->checkAvailability($requirements);

        return [
            'item_id' => $product->item_id,

            'item_name' => $product->item_name,

            'quantity' => (string) $orderQuantity,

            'unit_price' =>
            (string) $unitPrice->toScale(
                2,
                RoundingMode::Unnecessary
            ),

            'base_subtotal' =>
            (string) $baseSubtotal->toScale(
                2,
                RoundingMode::Unnecessary
            ),

            'modifier_subtotal' =>
            (string) $modifierSubtotal->toScale(
                2,
                RoundingMode::Unnecessary
            ),

            'line_total' =>
            (string) $lineTotal->toScale(
                2,
                RoundingMode::Unnecessary
            ),

            'recipe_id' => $recipe['recipe_id'],

            'recipe_name' => $recipe['recipe_name'],

            'modifiers' => $modifiers['modifiers'],

            'recipe_requirements' =>
            $recipe['requirements'],

            'modifier_requirements' =>
            $modifiers['requirements'],

            'requirements' => $requirements,

            'availability' => $availability,
        ];
    }

    public function calculateOrder(
        array $lines
    ): array {
        if (empty($lines)) {
            throw ValidationException::withMessages([
                'items' => 'At least one product is required.',
            ]);
        }

        $calculatedLines = [];

        $subtotal = BigDecimal::of('0.00');

        foreach ($lines as $line) {
            if (
                !is_array($line)
                || !isset($line['item_id'], $line['quantity'])
                || !is_array($line['modifiers'] ?? [])
                || (
                    !is_int($line['quantity'])
                    && !is_string($line['quantity'])
                )
            ) {
                throw ValidationException::withMessages([
                    'items' => 'Invalid order line.',
                ]);
            }

            $rawId = $line['item_id'];

            $itemId = (
                is_int($rawId) || is_string($rawId)
            ) ? filter_var(
                $rawId,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            ) : false;

            if ($itemId === false) {
                throw ValidationException::withMessages([
                    'items' => 'Invalid product ID.',
                ]);
            }

            $calculation = $this->calculateOrderLine(
                $itemId,
                $line['quantity'],
                $line['modifiers'] ?? []
            );

            $calculatedLines[] = $calculation;

            $subtotal = $subtotal->plus(
                $calculation['line_total']
            );

            if ($subtotal->isGreaterThan(self::MAX_AMOUNT)) {
                throw ValidationException::withMessages([
                    'price' => 'Order subtotal exceeds the allowed limit.',
                ]);
            }
        }

        // Aggregate requirements across all order lines.
        $requirements = $this->recipeService
            ->aggregateRequirements($calculatedLines);

        $availability = $this->recipeService
            ->checkAvailability($requirements);

        return [
            'lines' => $calculatedLines,

            'subtotal' =>
            (string) $subtotal->toScale(
                2,
                RoundingMode::Unnecessary
            ),

            'requirements' => $requirements,

            'availability' => $availability,
        ];
    }

    public function ensureSufficientStock(
        array $requirements
    ): void {
        $this->recipeService
            ->ensureSufficientStock($requirements);
    }
}
