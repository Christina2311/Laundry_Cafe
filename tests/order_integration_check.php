<?php

use App\Models\User;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\OrderDetailModifier;
use App\Models\Payment;
use App\Models\LaundryOrder;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Models\ServiceConsumable;
use App\Services\OrderCalculationService;
use App\Services\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Contracts\Console\Kernel;
use Brick\Math\BigDecimal;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

if (!app()->environment('local', 'testing')) {
    exit("This script is only allowed in local or testing environments.\n");
}

$passed = 0;
$failed = 0;

function check(bool $condition, string $message): void
{
    global $passed, $failed;

    if ($condition) {
        $passed++;

        echo "[PASS] {$message}\n";
    } else {
        $failed++;

        echo "[FAIL] {$message}\n";
    }
}

function expectValidation(
    callable $callback,
    string $message
): void {
    try {
        $callback();

        check(false, $message);
    } catch (ValidationException $exception) {
        check(true, $message);
    }
}

function inventorySnapshot(): array
{
    return InventoryItem::orderBy('inventory_item_id')
        ->pluck('current_stock', 'inventory_item_id')
        ->all();
}

function recordCounts(): array
{
    return [
        'orders' => Order::count(),
        'order_details' => OrderDetail::count(),
        'order_modifiers' => OrderDetailModifier::count(),
        'payments' => Payment::count(),
        'laundry_orders' => LaundryOrder::count(),
        'movements' => StockMovement::count(),
        'consumables' => ServiceConsumable::count(),
    ];
}

function requiredQuantity(
    array $requirements,
    int $inventoryItemId
): ?string {
    return collect($requirements)
        ->firstWhere(
            'inventory_item_id',
            $inventoryItemId
        )['required_quantity'] ?? null;
}

echo "\n========================================\n";
echo " UNIFIED ORDER INTEGRATION TEST\n";
echo "========================================\n";

$orderService = app(OrderCalculationService::class);

$inventoryService = app(InventoryService::class);

$originalStock = inventorySnapshot();

$originalCounts = recordCounts();

$originalConsumables = ServiceConsumable::orderBy(
    'service_consumable_id'
)->get()->toArray();

DB::beginTransaction();

try {
    $owner = User::where('is_active', true)
        ->whereHas('role', function ($query) {
            $query->where('role_name', 'Owner');
        })
        ->firstOrFail();

    $cafeId = 9;

    $laundryId = 4;

    $modifierId = 2;

    $coffeeId = 1;

    $detergentId = 2;

    $bagId = 3;

    $cart = [
        [
            'item_id' => $cafeId,
            'quantity' => 5,
            'modifiers' => [
                [
                    'modifier_option_id' => $modifierId,
                    'quantity' => 2,
                ],
            ],
        ],
        [
            'item_id' => $laundryId,
            'quantity' => 3,
        ],
    ];

    /*
    |--------------------------------------------------------------------------
    | TEST 1: Unified order calculation
    |--------------------------------------------------------------------------
    */

    echo "\n--- Unified Order Calculation ---\n";

    $result = $orderService->calculateOrder($cart);

    check(
        count($result['lines']) === 2,
        'Both order lines calculated'
    );

    check(
        $result['has_cafe_items'],
        'Cafe products detected'
    );

    check(
        $result['has_laundry_items'],
        'Laundry services detected'
    );

    check(
        $result['lines'][0]['item_type'] === 'cafe',
        'Cafe line classified correctly'
    );

    check(
        $result['lines'][1]['item_type'] === 'laundry',
        'Laundry line classified correctly'
    );

    check(
        $result['cafe_subtotal'] === '490.00',
        'Cafe subtotal is 490.00'
    );

    check(
        $result['laundry_subtotal'] === '450.00',
        'Laundry subtotal is 450.00'
    );

    check(
        $result['subtotal'] === '940.00',
        'Combined subtotal is 940.00'
    );

    check(
        $result['total_loads'] === '3',
        'Total laundry loads is 3'
    );

    check(
        $result['total_pieces'] === '0',
        'Total laundry pieces is 0'
    );

    check(
        requiredQuantity(
            $result['requirements'],
            $coffeeId
        ) === '120.0000',
        'Combined coffee requirement is 120g'
    );

    check(
        requiredQuantity(
            $result['requirements'],
            $detergentId
        ) === '600.0000',
        'Combined detergent requirement is 600g'
    );

    check(
        requiredQuantity(
            $result['requirements'],
            $bagId
        ) === '3.0000',
        'Combined laundry bag requirement is 3pcs'
    );

    check(
        count($result['requirements']) === 3,
        'Exactly three aggregated inventory requirements'
    );

    check(
        $result['availability']['is_sufficient'],
        'Inventory is sufficient for the mixed order'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 2: Single business type orders
    |--------------------------------------------------------------------------
    */

    echo "\n--- Single Business Type Orders ---\n";

    $cafeOnly = $orderService->calculateOrder([
        $cart[0],
    ]);

    check(
        $cafeOnly['has_cafe_items']
            && !$cafeOnly['has_laundry_items'],
        'Cafe-only cart classified correctly'
    );

    check(
        $cafeOnly['subtotal'] === '490.00',
        'Cafe-only subtotal calculated correctly'
    );

    check(
        $cafeOnly['total_loads'] === '0'
            && $cafeOnly['total_pieces'] === '0',
        'Cafe-only cart has no laundry counts'
    );

    $laundryOnly = $orderService->calculateOrder([
        $cart[1],
    ]);

    check(
        !$laundryOnly['has_cafe_items']
            && $laundryOnly['has_laundry_items'],
        'Laundry-only cart classified correctly'
    );

    check(
        $laundryOnly['subtotal'] === '450.00',
        'Laundry-only subtotal calculated correctly'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 3: Invalid cart validation
    |--------------------------------------------------------------------------
    */

    echo "\n--- Cart Validation ---\n";

    expectValidation(
        fn() => $orderService->calculateOrder([]),
        'Empty cart rejected'
    );

    expectValidation(
        fn() => $orderService->calculateOrder([
            [
                'item_id' => $cafeId,
            ],
        ]),
        'Missing quantity rejected'
    );

    expectValidation(
        fn() => $orderService->calculateOrder([
            [
                'item_id' => 'invalid',
                'quantity' => 1,
            ],
        ]),
        'Invalid item ID rejected'
    );

    expectValidation(
        fn() => $orderService->calculateOrder([
            [
                'item_id' => $cafeId,
                'quantity' => 0,
            ],
        ]),
        'Zero quantity rejected'
    );

    expectValidation(
        fn() => $orderService->calculateOrder([
            [
                'item_id' => $laundryId,
                'quantity' => '1.5',
            ],
        ]),
        'Fractional laundry quantity rejected'
    );

    expectValidation(
        fn() => $orderService->calculateOrder([
            [
                'item_id' => $cafeId,
                'quantity' => 1,
                'modifiers' => 'invalid',
            ],
        ]),
        'Invalid modifier structure rejected'
    );

    expectValidation(
        fn() => $orderService->calculateOrder([
            [
                'item_id' => $laundryId,
                'quantity' => 1,
                'modifiers' => [
                    [
                        'modifier_option_id' => $modifierId,
                        'quantity' => 1,
                    ],
                ],
            ],
        ]),
        'Cafe modifiers rejected for laundry services'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 4: Shared inventory across business types
    |--------------------------------------------------------------------------
    */

    echo "\n--- Shared Inventory Aggregation ---\n";

    $coffeeItem = InventoryItem::findOrFail($coffeeId);

    // Synthetic configuration for testing shared inventory.
    // This is not an actual laundry business requirement.
    $temporaryConsumable = ServiceConsumable::create([
        'item_id' => $laundryId,
        'inventory_item_id' => $coffeeId,
        'quantity_required' => '10.0000',
        'unit_id' => $coffeeItem->base_unit_id,
    ]);

    $sharedResult = $orderService->calculateOrder($cart);

    check(
        requiredQuantity(
            $sharedResult['requirements'],
            $coffeeId
        ) === '150.0000',
        'Shared cafe and laundry inventory aggregated'
    );

    check(
        count($sharedResult['requirements']) === 3,
        'Shared inventory appears only once'
    );

    check(
        $sharedResult['subtotal'] === '940.00',
        'Shared consumables do not change selling prices'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 5: Combined inventory shortage
    |--------------------------------------------------------------------------
    */

    echo "\n--- Combined Inventory Shortage ---\n";

    // Cafe requires 120g.
    // Laundry temporarily requires 4800g.
    // Combined requirement: 4920g.
    // Available stock: 4910g.

    $temporaryConsumable->update([
        'quantity_required' => '1600.0000',
    ]);

    $shortageResult = $orderService->calculateOrder($cart);

    check(
        $shortageResult['lines'][0]['availability']['is_sufficient'],
        'Cafe line individually has sufficient stock'
    );

    check(
        $shortageResult['lines'][1]['availability']['is_sufficient'],
        'Laundry line individually has sufficient stock'
    );

    check(
        requiredQuantity(
            $shortageResult['requirements'],
            $coffeeId
        ) === '4920.0000',
        'Combined shared requirement is 4920g'
    );

    check(
        !$shortageResult['availability']['is_sufficient'],
        'Combined stock shortage detected'
    );

    expectValidation(
        fn() => $orderService->ensureSufficientStock(
            $shortageResult['requirements']
        ),
        'Combined insufficient inventory rejected'
    );

    $temporaryConsumable->delete();

    /*
    |--------------------------------------------------------------------------
    | TEST 6: Read-only calculation
    |--------------------------------------------------------------------------
    */

    echo "\n--- Read-only Calculation ---\n";

    check(
        inventorySnapshot() === $originalStock,
        'Calculations did not change inventory balances'
    );

    check(
        recordCounts() === $originalCounts,
        'Calculations did not create transaction records'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 7: Simulated mixed checkout
    |--------------------------------------------------------------------------
    */

    echo "\n--- Simulated Mixed Checkout ---\n";

    $result = $orderService->calculateOrder($cart);

    $orderService->ensureSufficientStock(
        $result['requirements']
    );

    $order = Order::create([
        'processed_by' => $owner->id,
        'discount_id' => null,
        'order_datetime' => now(),
        'order_status' => 'completed',
        'subtotal' => $result['subtotal'],
        'discount_amount' => '0.00',
        'total_amount' => $result['subtotal'],
        'notes' => 'TEMPORARY UNIFIED ORDER TEST',
    ]);

    $details = [];

    foreach ($result['lines'] as $line) {
        $detail = OrderDetail::create([
            'order_id' => $order->order_id,
            'item_id' => $line['item_id'],
            'quantity' => $line['quantity'],
            'unit_price' => $line['unit_price'],
            'line_total' => $line['line_total'],
        ]);

        $details[] = $detail;

        foreach ($line['modifiers'] as $modifier) {
            OrderDetailModifier::create([
                'order_detail_id' => $detail->order_detail_id,
                'modifier_option_id' =>
                $modifier['modifier_option_id'],
                'additional_price' =>
                $modifier['additional_price'],
                'quantity' => $modifier['quantity'],
            ]);
        }
    }

    $laundryOrder = LaundryOrder::create([
        'order_id' => $order->order_id,
        'customer_name' => 'Temporary Mixed Order Customer',
        'total_loads' => (int) $result['total_loads'],
        'total_pieces' => (int) $result['total_pieces'],
        'requested_pickup_datetime' => null,
        'laundry_status' => 'pending',
        'special_instructions' => null,
    ]);

    $payment = Payment::create([
        'order_id' => $order->order_id,
        'payment_method' => 'cash',
        'amount_paid' => $result['subtotal'],
        'payment_status' => 'pending',
        'verified_by' => null,
        'payment_date' => now(),
        'verification_date' => null,
    ]);

    check(
        $order->exists,
        'Unified sales order created'
    );

    check(
        count($details) === 2,
        'Cafe and laundry order details created'
    );

    check(
        $laundryOrder->exists,
        'Laundry tracking record created'
    );

    check(
        (int) $laundryOrder->total_loads === 3,
        'Laundry tracking contains correct load count'
    );

    check(
        OrderDetailModifier::where(
            'order_detail_id',
            $details[0]->order_detail_id
        )->count() === 1,
        'Cafe modifier snapshot created'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 8: Payment verification protection
    |--------------------------------------------------------------------------
    */

    echo "\n--- Payment Verification Protection ---\n";

    expectValidation(
        fn() => $inventoryService->stockOut(
            $coffeeId,
            '120.0000',
            $owner->id,
            'sale',
            [
                'order_detail_id' =>
                $details[0]->order_detail_id,
            ]
        ),
        'Stock deduction rejected before payment verification'
    );

    check(
        inventorySnapshot() === $originalStock,
        'Unverified payment did not affect inventory'
    );

    $payment->update([
        'payment_status' => 'verified',
        'verified_by' => $owner->id,
        'verification_date' => now(),
    ]);

    check(
        $payment->fresh()->payment_status === 'verified',
        'Payment successfully verified'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 9: Actual inventory deduction
    |--------------------------------------------------------------------------
    */

    echo "\n--- Mixed Order Stock Deduction ---\n";

    foreach ($result['lines'] as $index => $line) {
        $reason = $line['item_type'] === 'cafe'
            ? 'sale'
            : 'laundry_consumption';

        foreach ($line['requirements'] as $requirement) {
            $inventoryService->stockOut(
                $requirement['inventory_item_id'],
                $requirement['required_quantity'],
                $owner->id,
                $reason,
                [
                    'order_detail_id' =>
                    $details[$index]->order_detail_id,
                ],
                'Temporary unified integration test'
            );
        }
    }

    foreach ($result['requirements'] as $requirement) {
        $itemId = $requirement['inventory_item_id'];

        $expectedStock = BigDecimal::of(
            $originalStock[$itemId]
        )->minus(
            $requirement['required_quantity']
        );

        $actualStock = InventoryItem::findOrFail(
            $itemId
        )->current_stock;

        check(
            BigDecimal::of($actualStock)
                ->isEqualTo($expectedStock),
            $requirement['inventory_item_name']
                . ' deducted correctly'
        );
    }

    $cafeMovements = StockMovement::where(
        'order_detail_id',
        $details[0]->order_detail_id
    )->get();

    $laundryMovements = StockMovement::where(
        'order_detail_id',
        $details[1]->order_detail_id
    )->get();

    check(
        $cafeMovements->count() === 1,
        'Exactly one cafe stock movement created'
    );

    check(
        $laundryMovements->count() === 2,
        'Exactly two laundry stock movements created'
    );

    check(
        $cafeMovements->every(
            fn($movement) =>
            $movement->movement_reason === 'sale'
                && $movement->movement_type === 'out'
        ),
        'Cafe movements have correct attribution'
    );

    check(
        $laundryMovements->every(
            fn($movement) =>
            $movement->movement_reason
                === 'laundry_consumption'
                && $movement->movement_type === 'out'
        ),
        'Laundry movements have correct attribution'
    );

    check(
        $cafeMovements->first()?->quantity_change
            === '-120.0000',
        'Cafe movement records combined recipe and modifier'
    );

    check(
        StockMovement::count()
            === $originalCounts['movements'] + 3,
        'Exactly three new stock movements recorded'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 10: Duplicate deduction prevention
    |--------------------------------------------------------------------------
    */

    echo "\n--- Duplicate Deduction Prevention ---\n";

    $stockAfterCheckout = inventorySnapshot();

    $countsAfterCheckout = recordCounts();

    expectValidation(
        fn() => $inventoryService->stockOut(
            $coffeeId,
            '120.0000',
            $owner->id,
            'sale',
            [
                'order_detail_id' =>
                $details[0]->order_detail_id,
            ]
        ),
        'Duplicate cafe deduction rejected'
    );

    expectValidation(
        fn() => $inventoryService->stockOut(
            $detergentId,
            '600.0000',
            $owner->id,
            'laundry_consumption',
            [
                'order_detail_id' =>
                $details[1]->order_detail_id,
            ]
        ),
        'Duplicate laundry deduction rejected'
    );

    check(
        inventorySnapshot() === $stockAfterCheckout,
        'Duplicate attempts did not modify stock'
    );

    check(
        recordCounts() === $countsAfterCheckout,
        'Duplicate attempts did not create records'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 11: Partial transaction failure
    |--------------------------------------------------------------------------
    */

    echo "\n--- Partial Transaction Failure ---\n";

    $stockBeforeFailure = inventorySnapshot();

    $countsBeforeFailure = recordCounts();

    $firstDeductionSucceeded = false;

    expectValidation(
        function () use (
            $owner,
            $cafeId,
            $laundryId,
            $coffeeId,
            $detergentId,
            $inventoryService,
            &$firstDeductionSucceeded
        ) {
            DB::transaction(function () use (
                $owner,
                $cafeId,
                $laundryId,
                $coffeeId,
                $detergentId,
                $inventoryService,
                &$firstDeductionSucceeded
            ) {
                $failedOrder = Order::create([
                    'processed_by' => $owner->id,
                    'discount_id' => null,
                    'order_datetime' => now(),
                    'order_status' => 'completed',
                    'subtotal' => '940.00',
                    'discount_amount' => '0.00',
                    'total_amount' => '940.00',
                    'notes' => 'TEMPORARY PARTIAL FAILURE TEST',
                ]);

                $cafeDetail = OrderDetail::create([
                    'order_id' => $failedOrder->order_id,
                    'item_id' => $cafeId,
                    'quantity' => '5.0000',
                    'unit_price' => '90.00',
                    'line_total' => '490.00',
                ]);

                OrderDetailModifier::create([
                    'order_detail_id' =>
                    $cafeDetail->order_detail_id,
                    'modifier_option_id' => 2,
                    'additional_price' => '20.00',
                    'quantity' => '2.0000',
                ]);

                $laundryDetail = OrderDetail::create([
                    'order_id' => $failedOrder->order_id,
                    'item_id' => $laundryId,
                    'quantity' => '3.0000',
                    'unit_price' => '150.00',
                    'line_total' => '450.00',
                ]);

                LaundryOrder::create([
                    'order_id' => $failedOrder->order_id,
                    'customer_name' => 'Temporary Failure Test',
                    'total_loads' => 3,
                    'total_pieces' => 0,
                    'requested_pickup_datetime' => null,
                    'laundry_status' => 'pending',
                    'special_instructions' => null,
                ]);

                Payment::create([
                    'order_id' => $failedOrder->order_id,
                    'payment_method' => 'cash',
                    'amount_paid' => '940.00',
                    'payment_status' => 'verified',
                    'verified_by' => $owner->id,
                    'payment_date' => now(),
                    'verification_date' => now(),
                ]);

                // First deduction succeeds.
                $inventoryService->stockOut(
                    $coffeeId,
                    '120.0000',
                    $owner->id,
                    'sale',
                    [
                        'order_detail_id' =>
                        $cafeDetail->order_detail_id,
                    ]
                );

                $firstDeductionSucceeded = true;

                // Deliberately force insufficient stock.
                $inventoryService->stockOut(
                    $detergentId,
                    '999999.0000',
                    $owner->id,
                    'laundry_consumption',
                    [
                        'order_detail_id' =>
                        $laundryDetail->order_detail_id,
                    ]
                );
            });
        },
        'Partial transaction failure detected'
    );

    check(
        $firstDeductionSucceeded,
        'First deduction succeeded before forced failure'
    );

    check(
        inventorySnapshot() === $stockBeforeFailure,
        'First deduction rolled back after second failed'
    );

    check(
        recordCounts() === $countsBeforeFailure,
        'Failed checkout left no partial transaction records'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 12: Unrelated inventory
    |--------------------------------------------------------------------------
    */

    echo "\n--- Unrelated Inventory ---\n";

    $currentStock = inventorySnapshot();

    $unrelatedUnchanged = true;

    foreach ($originalStock as $itemId => $stock) {
        if (
            in_array(
                (int) $itemId,
                [$coffeeId, $detergentId, $bagId],
                true
            )
        ) {
            continue;
        }

        if ($currentStock[$itemId] !== $stock) {
            $unrelatedUnchanged = false;
        }
    }

    check(
        $unrelatedUnchanged,
        'Unrelated inventory remains unchanged'
    );
} catch (Throwable $exception) {
    $failed++;

    echo "\n[ERROR] " . $exception->getMessage() . "\n";

    echo "File: " . $exception->getFile() . "\n";

    echo "Line: " . $exception->getLine() . "\n";
} finally {
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }
}

/*
|--------------------------------------------------------------------------
| TEST 13: Complete database rollback
|--------------------------------------------------------------------------
*/

echo "\n--- Complete Database Rollback ---\n";

check(
    inventorySnapshot() === $originalStock,
    'All original inventory balances restored'
);

$finalCounts = recordCounts();

foreach ($originalCounts as $table => $count) {
    check(
        $finalCounts[$table] === $count,
        "Original {$table} record count restored"
    );
}

check(
    ServiceConsumable::orderBy('service_consumable_id')
        ->get()->toArray() === $originalConsumables,
    'Original consumable configurations restored'
);

check(
    DB::transactionLevel() === 0,
    'Database transaction properly closed'
);

/*
|--------------------------------------------------------------------------
| Final results
|--------------------------------------------------------------------------
*/

echo "\n========================================\n";
echo " TEST RESULTS\n";
echo "========================================\n";

echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";
echo "Total: " . ($passed + $failed) . "\n";

if ($failed === 0) {
    echo "\nALL UNIFIED ORDER INTEGRATION TESTS PASSED!\n";
} else {
    echo "\nSOME TESTS FAILED.\n";
}

exit($failed === 0 ? 0 : 1);
