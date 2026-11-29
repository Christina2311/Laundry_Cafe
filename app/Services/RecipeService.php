<?php

namespace App\Services;

use App\Models\SellableItem;
use App\Models\Recipe;
use App\Models\InventoryItem;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Brick\Math\Exception\MathException;
use Illuminate\Validation\ValidationException;

class RecipeService
{
    private const MAX_QUANTITY = '99999999999.9999';

    public function __construct(
        private UnitConversionService $conversionService,
        private InventoryService $inventoryService
    ) {}

    /**
     * Calculate the inventory requirements of a cafe product.
     *
     * This method does not modify inventory stock.
     */
    public function calculateConsumption(
        int $itemId,
        string|int $orderQuantity
    ): array {
        $quantity = $this->validateOrderQuantity(
            $orderQuantity
        );

        $product = SellableItem::with('menuItem')
            ->findOrFail($itemId);

        // Validate the product type.
        if ($product->item_type !== 'cafe') {
            throw ValidationException::withMessages([
                'item_id' =>
                'Recipe calculation is only available for cafe products.',
            ]);
        }

        // Validate product availability.
        if (
            !$product->is_active ||
            !$product->menuItem ||
            !$product->menuItem->is_active
        ) {
            throw ValidationException::withMessages([
                'item_id' =>
                "{$product->item_name} is currently unavailable.",
            ]);
        }

        // Retrieve active recipes.
        $recipes = Recipe::where('item_id', $itemId)
            ->where('is_active', true)
            ->with([
                'ingredients.inventoryItem.baseUnit',
                'ingredients.unit',
            ])
            ->get();

        if ($recipes->isEmpty()) {
            throw ValidationException::withMessages([
                'recipe' =>
                "No active recipe exists for {$product->item_name}.",
            ]);
        }

        if ($recipes->count() !== 1) {
            throw ValidationException::withMessages([
                'recipe' =>
                "Multiple active recipes exist for {$product->item_name}.",
            ]);
        }

        $recipe = $recipes->first();

        // Prevent consumption calculation for empty recipes.
        if ($recipe->ingredients->isEmpty()) {
            throw ValidationException::withMessages([
                'recipe' =>
                'The active recipe has no configured ingredients.',
            ]);
        }

        $requirements = [];

        foreach ($recipe->ingredients as $ingredient) {
            $inventoryItem = $ingredient->inventoryItem;

            if (!$inventoryItem || !$inventoryItem->is_active) {
                throw ValidationException::withMessages([
                    'inventory_item_id' =>
                    'The recipe contains an unavailable inventory item.',
                ]);
            }

            // Convert one serving into the inventory base unit.
            $conversion = $this->conversionService->convertToBase(
                $inventoryItem,
                (int) $ingredient->unit_id,
                $ingredient->quantity_required
            );

            $baseQuantity = BigDecimal::of(
                $conversion['base_quantity']
            );

            // Multiply by the number of servings ordered.
            $requiredQuantity = $baseQuantity->multipliedBy(
                $quantity
            );

            if (
                $requiredQuantity->isGreaterThan(
                    self::MAX_QUANTITY
                )
            ) {
                throw ValidationException::withMessages([
                    'quantity' =>
                    "Required quantity exceeds the database limit for {$inventoryItem->item_name}.",
                ]);
            }

            $requiredQuantity = $requiredQuantity->toScale(
                4,
                RoundingMode::Unnecessary
            );

            $requirements[] = [
                'inventory_item_id' =>
                $inventoryItem->inventory_item_id,

                'inventory_item_name' =>
                $inventoryItem->item_name,

                'recipe_ingredient_id' =>
                $ingredient->recipe_ingredient_id,

                'quantity_per_serving' =>
                $ingredient->quantity_required,

                'recipe_unit' =>
                $ingredient->unit->abbreviation,

                'conversion_factor' =>
                $conversion['conversion_factor'],

                'base_quantity_per_serving' =>
                (string) $baseQuantity,

                'base_unit_id' =>
                $inventoryItem->base_unit_id,

                'base_unit' =>
                $inventoryItem->baseUnit->abbreviation,

                'required_quantity' =>
                (string) $requiredQuantity,
            ];
        }

        return [
            'item_id' => $product->item_id,
            'item_name' => $product->item_name,
            'recipe_id' => $recipe->recipe_id,
            'recipe_name' => $recipe->recipe_name,
            'order_quantity' => (string) $quantity,
            'requirements' => $requirements,
        ];
    }

    /**
     * Combine inventory requirements from multiple order lines.
     */
    public function aggregateRequirements(
        array $calculations
    ): array {
        $aggregated = [];

        foreach ($calculations as $calculation) {
            foreach ($calculation['requirements'] as $requirement) {
                $id = $requirement['inventory_item_id'];

                $quantity = BigDecimal::of(
                    $requirement['required_quantity']
                );

                if (!isset($aggregated[$id])) {
                    $aggregated[$id] = [
                        'inventory_item_id' => $id,

                        'inventory_item_name' =>
                        $requirement['inventory_item_name'],

                        'base_unit_id' =>
                        $requirement['base_unit_id'],

                        'base_unit' =>
                        $requirement['base_unit'],

                        'required_quantity' => '0.0000',
                    ];
                }

                if (
                    (int) $aggregated[$id]['base_unit_id'] !==
                    (int) $requirement['base_unit_id']
                ) {
                    throw ValidationException::withMessages([
                        'unit_id' =>
                        'Inventory requirements have inconsistent base units.',
                    ]);
                }

                $total = BigDecimal::of(
                    $aggregated[$id]['required_quantity']
                )->plus($quantity);

                if ($total->isGreaterThan(self::MAX_QUANTITY)) {
                    throw ValidationException::withMessages([
                        'quantity' =>
                        'Combined inventory requirements exceed the database limit.',
                    ]);
                }

                $aggregated[$id]['required_quantity'] =
                    (string) $total->toScale(
                        4,
                        RoundingMode::Unnecessary
                    );
            }
        }

        // Consistent ordering by inventory item ID.
        ksort($aggregated);

        return array_values($aggregated);
    }

    /**
     * Check inventory availability without modifying stock.
     */
    public function checkAvailability(
        array $requirements
    ): array {
        $items = [];
        $shortages = [];

        foreach ($requirements as $requirement) {
            $inventoryItem = InventoryItem::findOrFail(
                $requirement['inventory_item_id']
            );

            $required = BigDecimal::of(
                $requirement['required_quantity']
            );

            $available = BigDecimal::of(
                $inventoryItem->current_stock
            );

            $sufficient = $this->inventoryService
                ->hasSufficientStock(
                    $inventoryItem->inventory_item_id,
                    (string) $required
                );

            $remaining = $available->minus($required);

            $shortage = $remaining->isLessThan('0')
                ? $remaining->negated()
                : BigDecimal::of('0');

            $result = [
                'inventory_item_id' =>
                $inventoryItem->inventory_item_id,

                'inventory_item_name' =>
                $inventoryItem->item_name,

                'base_unit' =>
                $requirement['base_unit'],

                'available_quantity' =>
                (string) $available->toScale(4),

                'required_quantity' =>
                (string) $required->toScale(4),

                'remaining_quantity' =>
                (string) $remaining->toScale(4),

                'shortage_quantity' =>
                (string) $shortage->toScale(4),

                'is_active' =>
                $inventoryItem->is_active,

                'is_sufficient' =>
                $sufficient,
            ];

            $items[] = $result;

            if (!$sufficient) {
                $shortages[] = $result;
            }
        }

        return [
            'is_sufficient' => empty($shortages),
            'items' => $items,
            'shortages' => $shortages,
        ];
    }

    /**
     * Reject an order with insufficient inventory.
     */
    public function ensureSufficientStock(
        array $requirements
    ): void {
        $availability = $this->checkAvailability(
            $requirements
        );

        if (!$availability['is_sufficient']) {
            $messages = [];

            foreach ($availability['shortages'] as $item) {
                if (!$item['is_active']) {
                    $messages[] =
                        "{$item['inventory_item_name']} is inactive.";

                    continue;
                }

                $messages[] =
                    "Insufficient {$item['inventory_item_name']}. "
                    . "Available: {$item['available_quantity']} "
                    . "{$item['base_unit']}. "
                    . "Required: {$item['required_quantity']} "
                    . "{$item['base_unit']}.";
            }

            throw ValidationException::withMessages([
                'inventory' => $messages,
            ]);
        }
    }

    /**
     * Validate positive whole-number cafe order quantities.
     */
    private function validateOrderQuantity(
        string|int $quantity
    ): BigDecimal {
        try {
            $decimal = BigDecimal::of($quantity);

            if ($decimal->isLessThanOrEqualTo('0')) {
                throw ValidationException::withMessages([
                    'quantity' =>
                    'Order quantity must be greater than zero.',
                ]);
            }

            if ($decimal->isGreaterThan(self::MAX_QUANTITY)) {
                throw ValidationException::withMessages([
                    'quantity' =>
                    'Order quantity exceeds the database limit.',
                ]);
            }

            return $decimal->toScale(
                0,
                RoundingMode::Unnecessary
            );
        } catch (MathException $exception) {
            throw ValidationException::withMessages([
                'quantity' =>
                'Cafe order quantity must be a valid whole number.',
            ]);
        }
    }
}
