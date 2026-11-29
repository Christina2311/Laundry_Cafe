<?php

use App\Models\User;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Payment;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\OrderDetailModifier;
use App\Services\CafeOrderService;
use App\Services\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Contracts\Console\Kernel;
use Brick\Math\BigDecimal;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

// Prevent execution in production.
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

echo "\n";
echo "========================================\n";
echo " MODIFIER INTEGRATION TEST\n";
echo "========================================\n\n";

$cafeService = app(CafeOrderService::class);
$inventoryService = app(InventoryService::class);

// Capture original database state.
$originalStock = InventoryItem::orderBy('inventory_item_id')
    ->pluck('current_stock', 'inventory_item_id')
    ->all();

$originalCounts = [
    'orders' => Order::count(),
    'order_details' => OrderDetail::count(),
    'payments' => Payment::count(),
    'movements' => StockMovement::count(),
    'groups' => ModifierGroup::count(),
    'options' => ModifierOption::count(),
    'order_modifiers' => OrderDetailModifier::count(),
];

DB::beginTransaction();

try {
    $owner = User::where('is_active', true)
        ->whereHas('role', function ($query) {
            $query->where('role_name', 'Owner');
        })
        ->firstOrFail();

    // Current development fixtures.
    $productId = 9;
    $modifierId = 2;
    $coffeeId = 1;

    /*
    |--------------------------------------------------------------------------
    | TEST 1: Single order line
    |--------------------------------------------------------------------------
    */

    echo "\n--- Single Order Line ---\n";

    $line = $cafeService->calculateOrderLine(
        $productId,
        5,
        [
            [
                'modifier_option_id' => $modifierId,
                'quantity' => 2,
            ],
        ]
    );

    check(
        $line['base_subtotal'] === '450.00',
        'Base subtotal is 450.00'
    );

    check(
        $line['modifier_subtotal'] === '40.00',
        'Modifier subtotal is 40.00'
    );

    check(
        $line['line_total'] === '490.00',
        'Combined line total is 490.00'
    );

    $requirement = collect($line['requirements'])
        ->firstWhere('inventory_item_id', $coffeeId);

    check(
        ($requirement['required_quantity'] ?? null) === '120.0000',
        'Recipe and modifier consumption equals 120g'
    );

    check(
        count($line['requirements']) === 1,
        'Shared ingredients are aggregated into one requirement'
    );

    check(
        $line['availability']['is_sufficient'],
        'Combined inventory is sufficient'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 2: Multiple order lines
    |--------------------------------------------------------------------------
    */

    echo "\n--- Multiple Order Lines ---\n";

    $orderCalculation = $cafeService->calculateOrder([
        [
            'item_id' => $productId,
            'quantity' => 5,
            'modifiers' => [
                [
                    'modifier_option_id' => $modifierId,
                    'quantity' => 2,
                ],
            ],
        ],
        [
            'item_id' => $productId,
            'quantity' => 3,
            'modifiers' => [
                [
                    'modifier_option_id' => $modifierId,
                    'quantity' => 1,
                ],
            ],
        ],
    ]);

    check(
        count($orderCalculation['lines']) === 2,
        'Both order lines calculated'
    );

    check(
        $orderCalculation['subtotal'] === '780.00',
        'Combined order subtotal is 780.00'
    );

    $combinedRequirement = collect(
        $orderCalculation['requirements']
    )->firstWhere('inventory_item_id', $coffeeId);

    check(
        ($combinedRequirement['required_quantity'] ?? null)
            === '190.0000',
        'Combined inventory requirement is 190g'
    );

    check(
        $orderCalculation['availability']['is_sufficient'],
        'Combined order has sufficient inventory'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 3: Insufficient inventory
    |--------------------------------------------------------------------------
    */

    echo "\n--- Insufficient Inventory ---\n";

    $largeOrder = $cafeService->calculateOrderLine(
        $productId,
        10000
    );

    check(
        !$largeOrder['availability']['is_sufficient'],
        'Insufficient inventory correctly detected'
    );

    expectValidation(
        fn() => $cafeService->ensureSufficientStock(
            $largeOrder['requirements']
        ),
        'Insufficient order rejected'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 4: Cross-product modifier validation
    |--------------------------------------------------------------------------
    */

    echo "\n--- Cross-product Modifier Validation ---\n";

    // Temporarily create a modifier for Iced Americano.
    $temporaryGroup = ModifierGroup::create([
        'item_id' => 5,
        'group_name' => 'TEMP-INTEGRATION-' . uniqid(),
        'is_required' => false,
    ]);

    $temporaryOption = ModifierOption::create([
        'modifier_group_id' => $temporaryGroup->modifier_group_id,
        'option_name' => 'Temporary Option',
        'additional_price' => '10.00',
    ]);

    expectValidation(
        fn() => $cafeService->calculateOrderLine(
            $productId,
            1,
            [
                [
                    'modifier_option_id' =>
                    $temporaryOption->modifier_option_id,
                    'quantity' => 1,
                ],
            ]
        ),
        'Modifier belonging to another product rejected'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 5: Verify calculations do not modify stock
    |--------------------------------------------------------------------------
    */

    echo "\n--- Read-only Calculation ---\n";

    check(
        InventoryItem::orderBy('inventory_item_id')
            ->pluck('current_stock', 'inventory_item_id')
            ->all() === $originalStock,
        'Calculations did not modify inventory'
    );

    check(
        StockMovement::count() === $originalCounts['movements'],
        'Calculations did not create stock movements'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 6: Simulate a completed POS transaction
    |--------------------------------------------------------------------------
    */

    echo "\n--- Simulated POS Transaction ---\n";

    $cafeService->ensureSufficientStock(
        $line['requirements']
    );

    $order = Order::create([
        'processed_by' => $owner->id,
        'discount_id' => null,
        'order_datetime' => now(),
        'order_status' => 'completed',
        'subtotal' => $line['line_total'],
        'discount_amount' => '0.00',
        'total_amount' => $line['line_total'],
        'notes' => 'TEMPORARY MODIFIER INTEGRATION TEST',
    ]);

    $detail = OrderDetail::create([
        'order_id' => $order->order_id,
        'item_id' => $line['item_id'],
        'quantity' => $line['quantity'],
        'unit_price' => $line['unit_price'],
        'line_total' => $line['line_total'],
    ]);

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

    Payment::create([
        'order_id' => $order->order_id,
        'payment_method' => 'cash',
        'amount_paid' => $line['line_total'],
        'payment_status' => 'verified',
        'verified_by' => $owner->id,
        'payment_date' => now(),
        'verification_date' => now(),
    ]);

    check(
        OrderDetailModifier::where(
            'order_detail_id',
            $detail->order_detail_id
        )->count() === 1,
        'Selected modifier saved with order detail'
    );

    foreach ($line['requirements'] as $requirement) {
        $inventoryService->stockOut(
            $requirement['inventory_item_id'],
            $requirement['required_quantity'],
            $owner->id,
            'sale',
            [
                'order_detail_id' => $detail->order_detail_id,
            ],
            'Temporary modifier integration test'
        );
    }

    $coffee = InventoryItem::findOrFail($coffeeId);

    $expectedStock = BigDecimal::of(
        $originalStock[$coffeeId]
    )->minus('120.0000')->toScale(4);

    check(
        BigDecimal::of($coffee->current_stock)
            ->isEqualTo($expectedStock),
        'Combined 120g deducted from Coffee Beans'
    );

    $movements = StockMovement::where(
        'order_detail_id',
        $detail->order_detail_id
    )->get();

    check(
        $movements->count() === 1,
        'Only one stock movement created for shared ingredient'
    );

    $movement = $movements->first();

    check(
        $movement?->movement_type === 'out',
        'Stock movement type is out'
    );

    check(
        $movement?->movement_reason === 'sale',
        'Stock movement reason is sale'
    );

    check(
        $movement?->quantity_change === '-120.0000',
        'Stock movement quantity is -120g'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 7: Prevent duplicate stock deduction
    |--------------------------------------------------------------------------
    */

    echo "\n--- Duplicate Deduction Prevention ---\n";

    expectValidation(
        fn() => $inventoryService->stockOut(
            $coffeeId,
            '120.0000',
            $owner->id,
            'sale',
            [
                'order_detail_id' => $detail->order_detail_id,
            ]
        ),
        'Duplicate stock deduction rejected'
    );

    check(
        BigDecimal::of($coffee->refresh()->current_stock)
            ->isEqualTo($expectedStock),
        'Stock unchanged after duplicate deduction attempt'
    );

    check(
        StockMovement::where(
            'order_detail_id',
            $detail->order_detail_id
        )->count() === 1,
        'No duplicate stock movement created'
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
| TEST 8: Verify transaction rollback
|--------------------------------------------------------------------------
*/

echo "\n--- Database Rollback ---\n";

check(
    InventoryItem::orderBy('inventory_item_id')
        ->pluck('current_stock', 'inventory_item_id')
        ->all() === $originalStock,
    'All inventory balances restored'
);

check(
    Order::count() === $originalCounts['orders'],
    'Temporary orders removed'
);

check(
    OrderDetail::count() === $originalCounts['order_details'],
    'Temporary order details removed'
);

check(
    Payment::count() === $originalCounts['payments'],
    'Temporary payments removed'
);

check(
    StockMovement::count() === $originalCounts['movements'],
    'Temporary stock movements removed'
);

check(
    ModifierGroup::count() === $originalCounts['groups'],
    'Temporary modifier groups removed'
);

check(
    ModifierOption::count() === $originalCounts['options'],
    'Temporary modifier options removed'
);

check(
    OrderDetailModifier::count() ===
        $originalCounts['order_modifiers'],
    'Temporary order modifiers removed'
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
    echo "\nALL MODIFIER INTEGRATION TESTS PASSED!\n";
} else {
    echo "\nSOME TESTS FAILED.\n";
}

exit($failed === 0 ? 0 : 1);
