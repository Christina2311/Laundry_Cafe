<?php

namespace App\Services;

use App\Models\SellableItem;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Validation\ValidationException;

class OrderCalculationService
{
    private const MAX_AMOUNT = '9999999999.99';

    private const MAX_COUNT = '4294967295';

    public function __construct(
        private CafeOrderService $cafeOrderService,
        private LaundryConsumptionService $laundryService,
        private RecipeService $recipeService
    ) {}

    public function calculateOrder(array $lines): array
    {
        if (empty($lines)) {
            throw ValidationException::withMessages([
                'items' => 'At least one order item is required.',
            ]);
        }

        $calculatedLines = [];

        $cafeSubtotal = BigDecimal::of('0.00');

        $laundrySubtotal = BigDecimal::of('0.00');

        $totalLoads = BigDecimal::of(0);

        $totalPieces = BigDecimal::of(0);

        $hasCafeItems = false;

        $hasLaundryItems = false;

        foreach ($lines as $line) {

            $this->validateLine($line);

            $itemId = (int) $line['item_id'];

            $quantity = $line['quantity'];

            $modifiers = $line['modifiers'] ?? [];

            $item = SellableItem::findOrFail($itemId);

            if (!$item->is_active) {
                throw ValidationException::withMessages([
                    'items' =>
                    $item->item_name . ' is inactive.',
                ]);
            }

            if ($item->item_type === 'cafe') {

                $calculation = $this->cafeOrderService
                    ->calculateOrderLine(
                        $itemId,
                        $quantity,
                        $modifiers
                    );

                $calculation['item_type'] = 'cafe';

                $calculation['total_loads'] = '0';

                $calculation['total_pieces'] = '0';

                $cafeSubtotal = $cafeSubtotal->plus(
                    $calculation['line_total']
                );

                $hasCafeItems = true;
            } elseif ($item->item_type === 'laundry') {

                if (!empty($modifiers)) {
                    throw ValidationException::withMessages([
                        'modifiers' =>
                        'Laundry services do not support cafe modifiers.',
                    ]);
                }

                $calculation = $this->laundryService
                    ->calculateOrderLine(
                        $itemId,
                        $quantity
                    );

                $calculation['item_type'] = 'laundry';

                $calculation['modifiers'] = [];

                $laundrySubtotal = $laundrySubtotal->plus(
                    $calculation['line_total']
                );

                $totalLoads = $totalLoads->plus(
                    $calculation['total_loads']
                );

                $totalPieces = $totalPieces->plus(
                    $calculation['total_pieces']
                );

                $hasLaundryItems = true;
            } else {

                throw ValidationException::withMessages([
                    'items' => 'Unsupported order item type.',
                ]);
            }

            $calculatedLines[] = $calculation;

            $subtotal = $cafeSubtotal->plus(
                $laundrySubtotal
            );

            $this->validateAmount($subtotal);

            $this->validateCount($totalLoads);

            $this->validateCount($totalPieces);
        }

        // Aggregate requirements across all cafe
        // and laundry order lines.
        $requirements = $this->recipeService
            ->aggregateRequirements($calculatedLines);

        $availability = $this->recipeService
            ->checkAvailability($requirements);

        $subtotal = $cafeSubtotal->plus(
            $laundrySubtotal
        );

        return [
            'lines' => $calculatedLines,

            'has_cafe_items' => $hasCafeItems,

            'has_laundry_items' => $hasLaundryItems,

            'cafe_subtotal' => (string) $cafeSubtotal
                ->toScale(2, RoundingMode::Unnecessary),

            'laundry_subtotal' => (string) $laundrySubtotal
                ->toScale(2, RoundingMode::Unnecessary),

            'subtotal' => (string) $subtotal
                ->toScale(2, RoundingMode::Unnecessary),

            'total_loads' => (string) $totalLoads,

            'total_pieces' => (string) $totalPieces,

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

    private function validateLine(mixed $line): void
    {
        if (
            !is_array($line)
            || !isset($line['item_id'], $line['quantity'])
        ) {
            throw ValidationException::withMessages([
                'items' => 'Invalid order line.',
            ]);
        }

        $rawId = $line['item_id'];

        $itemId = (
            is_int($rawId)
            || is_string($rawId)
        ) ? filter_var(
            $rawId,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        ) : false;

        if ($itemId === false) {
            throw ValidationException::withMessages([
                'items' => 'Invalid order item ID.',
            ]);
        }

        if (
            !is_int($line['quantity'])
            && !is_string($line['quantity'])
        ) {
            throw ValidationException::withMessages([
                'quantity' => 'Invalid order quantity.',
            ]);
        }

        if (
            array_key_exists('modifiers', $line)
            && !is_array($line['modifiers'])
        ) {
            throw ValidationException::withMessages([
                'modifiers' => 'Invalid modifier selections.',
            ]);
        }
    }

    private function validateAmount(
        BigDecimal $amount
    ): void {
        if ($amount->isGreaterThan(self::MAX_AMOUNT)) {
            throw ValidationException::withMessages([
                'price' =>
                'Order subtotal exceeds the allowed limit.',
            ]);
        }
    }

    private function validateCount(
        BigDecimal $count
    ): void {
        if ($count->isGreaterThan(self::MAX_COUNT)) {
            throw ValidationException::withMessages([
                'quantity' =>
                'Total laundry count exceeds the allowed limit.',
            ]);
        }
    }
}
