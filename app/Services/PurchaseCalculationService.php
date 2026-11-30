<?php

namespace App\Services;

use App\Models\InventoryItem;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Brick\Math\Exception\MathException;
use Illuminate\Validation\ValidationException;

class PurchaseCalculationService
{
    private const MAX_AMOUNT = '9999999999.99';

    public function __construct(
        private UnitConversionService $conversionService
    ) {}

    public function calculate(array $items): array
    {
        if (empty($items)) {
            throw ValidationException::withMessages([
                'items' => 'At least one purchased item is required.',
            ]);
        }

        $details = [];

        $total = BigDecimal::of('0.00');

        foreach ($items as $index => $line) {
            $item = InventoryItem::findOrFail(
                $line['inventory_item_id']
            );

            $conversion = $this->conversionService
                ->convertToBase(
                    $item,
                    (int) $line['purchase_unit_id'],
                    (string) $line['quantity_purchased']
                );

            try {
                $unitCost = BigDecimal::of(
                    (string) $line['unit_cost']
                )->toScale(2, RoundingMode::Unnecessary);
            } catch (MathException $exception) {
                throw ValidationException::withMessages([
                    "items.{$index}.unit_cost" =>
                    'Invalid unit cost.',
                ]);
            }

            if (
                $unitCost->isNegative()
                || $unitCost->isGreaterThan(self::MAX_AMOUNT)
            ) {
                throw ValidationException::withMessages([
                    "items.{$index}.unit_cost" =>
                    'Unit cost is outside the allowed range.',
                ]);
            }

            $quantity = BigDecimal::of(
                $conversion['original_quantity']
            );

            $lineTotal = $quantity
                ->multipliedBy($unitCost)
                ->toScale(2, RoundingMode::HalfUp);

            $this->validateAmount($lineTotal);

            $total = $total->plus($lineTotal);

            $this->validateAmount($total);

            $details[] = [
                'inventory_item_id' =>
                $item->inventory_item_id,

                'quantity_purchased' =>
                $conversion['original_quantity'],

                'purchase_unit_id' =>
                (int) $line['purchase_unit_id'],

                'conversion_factor' =>
                $conversion['conversion_factor'],

                'base_quantity' =>
                $conversion['base_quantity'],

                'unit_cost' => (string) $unitCost,

                'line_total' => (string) $lineTotal,
            ];
        }

        return [
            'details' => $details,
            'total_amount' => (string) $total
                ->toScale(2, RoundingMode::Unnecessary),
        ];
    }

    private function validateAmount(BigDecimal $amount): void
    {
        if ($amount->isGreaterThan(self::MAX_AMOUNT)) {
            throw ValidationException::withMessages([
                'items' =>
                'Purchase amount exceeds the allowed limit.',
            ]);
        }
    }
}
