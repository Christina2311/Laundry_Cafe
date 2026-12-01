<?php

namespace Database\Seeders;

use App\Models\Discount;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Order;
use App\Models\SellableItem;
use App\Services\PosService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sample sales from the last two weeks, including today. Each one goes through
 * the Point of Sale checkout, which saves the order, its lines and add-ons, the
 * payment, the laundry order and its first status, and deducts the stock.
 */
class OrderSeeder extends Seeder
{
    /** Marks sample orders, so the later seeders never touch real ones. */
    public const MARKER = 'SAMPLE-DATA';

    public function run(): void
    {
        if (Order::exists()) {
            $this->command?->warn('Sample orders skipped: orders already exist.');

            return;
        }

        $pos = app(PosService::class);
        $owner = PurchaseSeeder::owner();
        $realNow = Carbon::now();
        $count = count($this->orders());

        try {
            DB::transaction(function () use ($pos, $owner, $realNow, $count) {
                $tag = 0;

                foreach ($this->orders() as $index => $order) {
                    $time = $this->time($order['when'], $realNow, $count - $index);
                    Carbon::setTestNow($time);

                    if (isset($order['laundry'])) {
                        $tag++;
                    }

                    // The same checkout the Point of Sale uses.
                    $result = $pos->checkout($owner, $this->payload($order, $tag, $time));

                    Order::where('order_id', (int) $result['order_number'])
                        ->update(['notes' => self::MARKER]);
                }
            });
        } catch (ValidationException $exception) {
            $this->command?->warn(
                'Sample orders skipped: ' . collect($exception->errors())->flatten()->first()
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    /** Today's orders are kept earlier than the current time. */
    private function time(array $when, Carbon $now, int $fromEnd): Carbon
    {
        [$daysAgo, $hour, $minute] = $when;

        $time = $now->copy()->startOfDay()->subDays($daysAgo)->setTime($hour, $minute);

        if ($time->greaterThan($now)) {
            $time = $now->copy()->subMinutes($fromEnd);
        }

        return $daysAgo === 0 && $time->lessThan($now->copy()->startOfDay())
            ? $now->copy()->startOfDay()
            : $time;
    }

    /** Builds the data the Point of Sale form would send. */
    private function payload(array $order, int $tag, Carbon $time): array
    {
        $lines = [];
        $subtotal = 0; // in centavos

        foreach ($order['items'] as $entry) {
            [$name, $quantity] = $entry;

            $item = SellableItem::where('item_name', $name)
                ->where('is_active', true)
                ->firstOrFail();

            $unit = (int) round($item->current_price * 100);
            $modifiers = [];

            foreach ($entry[2] ?? [] as $optionName) {
                $groups = ModifierGroup::where('item_id', $item->item_id)->pluck('modifier_group_id');

                $option = ModifierOption::whereIn('modifier_group_id', $groups)
                    ->where('option_name', $optionName)
                    ->firstOrFail();

                $modifiers[] = $option->modifier_option_id;
                $unit += (int) round($option->additional_price * 100);
            }

            $subtotal += $unit * $quantity;

            $lines[] = [
                'item_id' => $item->item_id,
                'quantity' => $quantity,
                'modifiers' => $modifiers,
                'note' => '',
            ];
        }

        $discount = isset($order['discount'])
            ? Discount::where('discount_name', $order['discount'])->where('is_active', true)->first()
            : null;

        $off = $discount
            ? (int) round($subtotal * (int) round($discount->discount_percentage * 100) / 10000)
            : 0;

        $total = $subtotal - $off;
        $isCash = $order['pay'] === 'cash';

        $data = [
            'items' => $lines,
            'order_type' => $order['type'] ?? null,
            'discount_id' => $discount?->discount_id,
            'payment_method' => $order['pay'],
            'expected_total' => number_format($total / 100, 2, '.', ''),
            // Cash is paid with the next 50-peso amount.
            'amount_received' => $isCash ? (string) (ceil($total / 5000) * 50) : null,
            'gcash_reference' => $isCash ? null : str_pad((string) (1000 + (int) $time->format('i')), 4, '0', STR_PAD_LEFT),
        ];

        if (isset($order['laundry'])) {
            [$mode, $weight, $customer] = $order['laundry'];

            $data['laundry'] = [
                'service_mode' => $mode,
                'load_weight' => $weight,
                'basket_tag' => '#' . str_pad((string) $tag, 4, '0', STR_PAD_LEFT),
            ];
            $data['customer_name'] = $customer;
            $data['laundry_instructions'] = $order['instructions'] ?? null;
            $data['pickup_datetime'] = $mode === 'drop_off'
                ? $time->copy()->addDay()->setTime(17, 0)
                : null;
        }

        return $data;
    }

    /**
     * 'when' is [days ago, hour, minute]. Oldest first.
     * Items are [product, quantity, add-ons].
     */
    private function orders(): array
    {
        return [
            [
                'when' => [13, 10, 15],
                'items' => [['Americano Iced', 2], ['Fries', 1]],
                'pay' => 'cash', 'type' => 'dine_in',
            ],
            [
                'when' => [13, 11, 0],
                'items' => [['Full Service - Regular', 1]],
                'pay' => 'cash',
                'laundry' => ['drop_off', '6.50', 'Sample Customer 1'],
            ],
            [
                'when' => [12, 14, 30],
                'items' => [['Okinawa Milktea Taiwan', 2, ['Pearl']]],
                'pay' => 'gcash', 'type' => 'take_out',
            ],
            [
                'when' => [11, 9, 40],
                'items' => [['Self Service - Wash', 1], ['Self Service - Dry', 1], ['Add On - Detergent', 1], ['Add On - Fabcon', 1]],
                'pay' => 'cash',
                'laundry' => ['self_service', '7.00', 'Sample Customer 2'],
            ],
            [
                'when' => [10, 15, 5],
                'items' => [['Chicken Burger', 1], ['Strawberry Soda Pop', 2]],
                'pay' => 'cash', 'type' => 'dine_in', 'discount' => 'Senior',
            ],
            [
                'when' => [9, 13, 20],
                'items' => [['Full Service - Bedsheet', 1], ['Add On - Bleach', 1]],
                'pay' => 'gcash',
                'laundry' => ['drop_off', '5.00', 'Sample Customer 3'],
            ],
            [
                'when' => [8, 16, 45],
                'items' => [['Spanish Latte Iced', 1], ['Uji Matcha', 1, ['Oat Milk']]],
                'pay' => 'cash', 'type' => 'dine_in',
            ],
            [
                'when' => [7, 10, 10],
                'items' => [['Brown Sugar Milk Latte', 3]],
                'pay' => 'cash', 'type' => 'take_out',
            ],
            [
                'when' => [6, 11, 35],
                'items' => [['Full Service - Comforter Queen', 1]],
                'pay' => 'cash',
                'laundry' => ['drop_off', '4.00', 'Sample Customer 4'],
            ],
            [
                'when' => [5, 17, 0],
                'items' => [['Beef Burger', 1], ['Biscoff Frappe', 1]],
                'pay' => 'gcash', 'type' => 'dine_in',
            ],
            [
                'when' => [4, 12, 15],
                'items' => [['Cafe Latte Hot', 2], ['Green Tea Hot', 1]],
                'pay' => 'cash', 'type' => 'dine_in', 'discount' => 'PWD',
            ],
            [
                'when' => [3, 9, 30],
                'items' => [['Self Service - Bedsheet Wash', 1], ['Self Service - Bedsheet Dry', 1], ['Self Add On - Fold Per Load', 1]],
                'pay' => 'cash',
                'laundry' => ['self_service', '8.00', 'Sample Customer 5'],
            ],
            [
                'when' => [3, 14, 0],
                'items' => [['Wintermelon Milktea Local', 2, ['Nata']], ['Fries', 1]],
                'pay' => 'cash', 'type' => 'take_out',
            ],
            [
                'when' => [2, 10, 50],
                'items' => [['Full Service - Regular', 1], ['Cappuccino Hot', 1]],
                'pay' => 'cash', 'type' => 'dine_in',
                'laundry' => ['drop_off', '7.50', 'Sample Customer 6'],
            ],
            [
                'when' => [2, 15, 25],
                'items' => [['Dirty Matcha', 1], ['Cookies & Cream Frappe', 1]],
                'pay' => 'gcash', 'type' => 'dine_in',
            ],
            [
                'when' => [1, 9, 15],
                'items' => [['Full Service - Regular', 1]],
                'pay' => 'cash',
                'laundry' => ['drop_off', '6.00', 'Sample Customer 7'],
                'instructions' => 'Separate the white clothes.',
            ],
            [
                'when' => [1, 13, 40],
                'items' => [['Mango Milktea Local', 1], ['Taro Milktea Taiwan', 1, ['Crushed Oreo']], ['Chicken Burger', 1]],
                'pay' => 'cash', 'type' => 'dine_in',
            ],
            [
                'when' => [1, 16, 10],
                'items' => [['Self Service - Wash', 1], ['Self Service - Dry', 1], ['Self Add On - Regular Dryer 10 Mins', 1]],
                'pay' => 'gcash',
                'laundry' => ['self_service', '5.50', 'Sample Customer 8'],
            ],
            [
                'when' => [0, 8, 10],
                'items' => [['Brewed Coffee Hot', 2], ['Instant Coffee Hot', 1]],
                'pay' => 'cash', 'type' => 'dine_in',
            ],
            [
                'when' => [0, 8, 35],
                'items' => [['Full Service - Regular', 1], ['Add On - Fabcon', 1]],
                'pay' => 'cash',
                'laundry' => ['drop_off', '7.00', 'Sample Customer 9'],
            ],
            [
                'when' => [0, 9, 20],
                'items' => [['Americano Iced', 1], ['Red Velvet Milk Latte', 1]],
                'pay' => 'gcash', 'type' => 'take_out',
            ],
            [
                'when' => [0, 10, 5],
                'items' => [['Full Service - Comforter Single', 1]],
                'pay' => 'gcash',
                'laundry' => ['drop_off', '3.50', 'Sample Customer 10'],
            ],
            [
                'when' => [0, 10, 45],
                'items' => [['Classic Pearl Milktea Taiwan', 2], ['Blue Lemonade Soda Pop', 1]],
                'pay' => 'cash', 'type' => 'dine_in', 'discount' => 'Senior',
            ],
            [
                'when' => [0, 11, 30],
                'items' => [['Self Service - Wash', 1], ['Self Service - Dry', 1]],
                'pay' => 'cash',
                'laundry' => ['self_service', '6.00', 'Walk-in'],
            ],
        ];
    }
}
