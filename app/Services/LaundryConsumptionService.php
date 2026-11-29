<?php

namespace App\Services;

use App\Models\SellableItem;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Brick\Math\Exception\MathException;
use Illuminate\Validation\ValidationException;

class LaundryConsumptionService
{
    private const MAX_QUANTITY = '99999999999.9999';

    private const MAX_AMOUNT = '9999999999.99';

    private const MAX_COUNT = '4294967295';

    public function __construct(
        private UnitConversionService $conversionService,
        private RecipeService $recipeService
    ) {}

    public function calculateConsumption(
        int $itemId,
        string|int $orderQuantity
    ): array {
        $quantity = $this->validateQuantity($orderQuantity);

        $service = SellableItem::with([
            'serviceConsumables.inventoryItem.baseUnit',
            'serviceConsumables.unit',
        ])->findOrFail($itemId);

        // Only active laundry services are allowed.
        if (
            $service->item_type !== 'laundry'
            || !$service->is_active
        ) {
            throw ValidationException::withMessages([
                'item_id' =>
                'The selected laundry service is unavailable.',
            ]);
        }

        if (
            $service->counts_as_load
            && $service->counts_as_piece
        ) {
            throw ValidationException::withMessages([
                'item_id' =>
                'The laundry service has an invalid classification.',
            ]);
        }

        // Strict inventory configuration.
        if ($service->serviceConsumables->isEmpty()) {
            throw ValidationException::withMessages([
                'consumables' =>
                'No consumables are configured for '
                    . $service->item_name . '.',
            ]);
        }

        $requirements = [];

        foreach ($service->serviceConsumables as $consumable) {
            $item = $consumable->inventoryItem;

            if (!$item || !$item->is_active) {
                throw ValidationException::withMessages([
                    'inventory' =>
                    'A configured consumable is unavailable.',
                ]);
            }

            $conversion = $this->conversionService
                ->convertToBase(
                    $item,
                    (int) $consumable->unit_id,
                    $consumable->quantity_required
                );

            $requiredQuantity = BigDecimal::of(
                $conversion['base_quantity']
            )->multipliedBy($quantity);

            if (
                $requiredQuantity->isGreaterThan(
                    self::MAX_QUANTITY
                )
            ) {
                throw ValidationException::withMessages([
                    'quantity' =>
                    'Required inventory quantity exceeds the allowed limit.',
                ]);
            }

            $requirements[] = [
                'service_consumable_id' =>
                $consumable->service_consumable_id,

                'inventory_item_id' =>
                $item->inventory_item_id,

                'inventory_item_name' =>
                $item->item_name,

                'quantity_per_service' =>
                $consumable->quantity_required,

                'consumable_unit' =>
                $consumable->unit->abbreviation,

                'conversion_factor' =>
                $conversion['conversion_factor'],

                'base_quantity_per_service' =>
                $conversion['base_quantity'],

                'base_unit_id' =>
                $item->base_unit_id,

                'base_unit' =>
                $item->baseUnit->abbreviation,

                'required_quantity' =>
                (string) $requiredQuantity->toScale(
                    4,
                    RoundingMode::Unnecessary
                ),
            ];
        }

        return [
            'item_id' => $service->item_id,
            'item_name' => $service->item_name,
            'order_quantity' => (string) $quantity,

            'counts_as_load' => $service->counts_as_load,
            'counts_as_piece' => $service->counts_as_piece,

            'requirements' => $requirements,
        ];
    }

    public function calculateOrderLine(
        int $itemId,
        string|int $quantity
    ): array {
        $calculation = $this->calculateConsumption(
            $itemId,
            $quantity
        );

        $service = SellableItem::findOrFail($itemId);

        $orderQuantity = BigDecimal::of(
            $calculation['order_quantity']
        );

        $unitPrice = BigDecimal::of(
            $service->current_price
        );

        $lineTotal = $unitPrice->multipliedBy(
            $orderQuantity
        );

        if (
            !$unitPrice->isPositive()
            || $lineTotal->isGreaterThan(self::MAX_AMOUNT)
        ) {
            throw ValidationException::withMessages([
                'price' => 'Invalid laundry order line amount.',
            ]);
        }

        $totalLoads = $calculation['counts_as_load']
            ? $orderQuantity
            : BigDecimal::of(0);

        $totalPieces = $calculation['counts_as_piece']
            ? $orderQuantity
            : BigDecimal::of(0);

        $this->validateCount($totalLoads);
        $this->validateCount($totalPieces);

        $requirements = $this->aggregateRequirements([
            $calculation,
        ]);

        return [
            'item_id' => $service->item_id,
            'item_name' => $service->item_name,

            'quantity' => (string) $orderQuantity,

            'unit_price' => (string) $unitPrice->toScale(
                2,
                RoundingMode::Unnecessary
            ),

            'line_total' => (string) $lineTotal->toScale(
                2,
                RoundingMode::Unnecessary
            ),

            'counts_as_load' =>
            $calculation['counts_as_load'],

            'counts_as_piece' =>
            $calculation['counts_as_piece'],

            'total_loads' => (string) $totalLoads,

            'total_pieces' => (string) $totalPieces,

            'consumable_requirements' =>
            $calculation['requirements'],

            'requirements' => $requirements,

            'availability' =>
            $this->checkAvailability($requirements),
        ];
    }

    public function calculateOrder(array $lines): array
    {
        if (empty($lines)) {
            throw ValidationException::withMessages([
                'items' =>
                'At least one laundry service is required.',
            ]);
        }

        $calculatedLines = [];

        $subtotal = BigDecimal::of('0.00');

        $totalLoads = BigDecimal::of(0);

        $totalPieces = BigDecimal::of(0);

        foreach ($lines as $line) {
            if (
                !is_array($line)
                || !isset($line['item_id'], $line['quantity'])
                || (
                    !is_string($line['quantity'])
                    && !is_int($line['quantity'])
                )
            ) {
                throw ValidationException::withMessages([
                    'items' => 'Invalid laundry order line.',
                ]);
            }

            $rawId = $line['item_id'];

            $itemId = (
                is_string($rawId)
                || is_int($rawId)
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
                    'items' => 'Invalid laundry service ID.',
                ]);
            }

            $calculation = $this->calculateOrderLine(
                $itemId,
                $line['quantity']
            );

            $calculatedLines[] = $calculation;

            $subtotal = $subtotal->plus(
                $calculation['line_total']
            );

            $totalLoads = $totalLoads->plus(
                $calculation['total_loads']
            );

            $totalPieces = $totalPieces->plus(
                $calculation['total_pieces']
            );

            if (
                $subtotal->isGreaterThan(self::MAX_AMOUNT)
            ) {
                throw ValidationException::withMessages([
                    'price' =>
                    'Laundry order subtotal exceeds the allowed limit.',
                ]);
            }

            $this->validateCount($totalLoads);
            $this->validateCount($totalPieces);
        }

        $requirements = $this->aggregateRequirements(
            $calculatedLines
        );

        return [
            'lines' => $calculatedLines,

            'subtotal' => (string) $subtotal->toScale(
                2,
                RoundingMode::Unnecessary
            ),

            'total_loads' => (string) $totalLoads,

            'total_pieces' => (string) $totalPieces,

            'requirements' => $requirements,

            'availability' =>
            $this->checkAvailability($requirements),
        ];
    }

    public function aggregateRequirements(
        array $calculations
    ): array {
        return $this->recipeService
            ->aggregateRequirements($calculations);
    }

    public function checkAvailability(
        array $requirements
    ): array {
        return $this->recipeService
            ->checkAvailability($requirements);
    }

    public function ensureSufficientStock(
        array $requirements
    ): void {
        $this->recipeService
            ->ensureSufficientStock($requirements);
    }

    private function validateQuantity(
        string|int $quantity
    ): BigDecimal {
        try {
            $value = BigDecimal::of($quantity)
                ->toScale(
                    0,
                    RoundingMode::Unnecessary
                );
        } catch (MathException $exception) {
            throw ValidationException::withMessages([
                'quantity' =>
                'Laundry quantity must be a positive whole number.',
            ]);
        }

        if (
            !$value->isPositive()
            || $value->isGreaterThan(self::MAX_QUANTITY)
        ) {
            throw ValidationException::withMessages([
                'quantity' =>
                'Invalid laundry service quantity.',
            ]);
        }

        return $value;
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
