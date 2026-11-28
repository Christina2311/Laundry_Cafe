<?php

use App\Models\User;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Payment;
use App\Models\SellableItem;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Services\RecipeService;
use App\Services\InventoryService;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

// Prevent execution in production.
if (!app()->environment(['local', 'testing'])) {
    exit("This test is only allowed in local or testing environments.\n");
}

$passed = 0;
$failed = 0;

function check(
    bool $condition,
    string $description
): void {
    global $passed, $failed;

    if ($condition) {
        $passed++;

        echo "[PASS] {$description}\n";
    } else {
        $failed++;

        echo "[FAIL] {$description}\n";
    }
}

function expectValidation(
    callable $callback,
    string $description
): void {
    try {
        $callback();

        check(false, $description);
    } catch (ValidationException $exception) {
        check(true, $description);
    }
}

echo "\n";
echo "========================================\n";
echo " CAFE RECIPE INTEGRATION TEST\n";
echo "========================================\n\n";

$recipeService = app(RecipeService::class);
$inventoryService = app(InventoryService::class);

// Capture existing database state.
$beforeStock = InventoryItem::orderBy('inventory_item_id')
    ->pluck('current_stock', 'inventory_item_id')
    ->toArray();

$beforeMovements = StockMovement::count();
$beforeOrders = Order::count();
$beforeDetails = OrderDetail::count();
$beforePayments = Payment::count();

$transactionLevel = DB::transactionLevel();

DB::beginTransaction();

try {
    // Find an active Owner.
    $owner = User::where('is_active', true)
        ->whereHas('role', function ($query) {
            $query->where('role_name', 'Owner');
        })
        ->firstOrFail();

    // Retrieve the test product.
    $product = SellableItem::findOrFail(5);

    $quantity = 5;

    $total = (string) BigDecimal::of(
        $product->current_price
    )->multipliedBy($quantity)->toScale(2);

    echo "Product: {$product->item_name}\n";
    echo "Quantity: {$quantity}\n";
    echo "Total: PHP {$total}\n\n";

    /*
    |--------------------------------------------------------------------------
    | TEST 1: Calculate recipe consumption
    |--------------------------------------------------------------------------
    */

    $calculation = $recipeService->calculateConsumption(
        $product->item_id,
        $quantity
    );

    $requirements = $calculation['requirements'];

    $requirementsById = collect($requirements)
        ->keyBy('inventory_item_id');

    check(
        count($requirements) === 2,
        'Recipe contains two inventory ingredients'
    );

    check(
        ($requirementsById->get(1)['required_quantity'] ?? null)
            === '100.0000',
        'Coffee Beans consumption equals 100 grams'
    );

    check(
        ($requirementsById->get(4)['required_quantity'] ?? null)
            === '5.0000',
        'Plastic Cups consumption equals 5 pieces'
    );

    // Stop if the expected test recipe is not configured.
    if ($failed > 0) {
        throw new RuntimeException(
            'The test recipe does not match the expected configuration.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | TEST 2: Validate inventory availability
    |--------------------------------------------------------------------------
    */

    $availability = $recipeService->checkAvailability(
        $requirements
    );

    check(
        $availability['is_sufficient'] === true,
        'Inventory has sufficient stock'
    );

    $recipeService->ensureSufficientStock(
        $requirements
    );

    check(
        true,
        'Inventory validation completed successfully'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 3: Create a completed order
    |--------------------------------------------------------------------------
    */

    $order = Order::create([
        'processed_by' => $owner->id,
        'discount_id' => null,
        'order_datetime' => now(),
        'order_status' => 'completed',
        'subtotal' => $total,
        'discount_amount' => '0.00',
        'total_amount' => $total,
        'notes' => 'TEMPORARY RECIPE INTEGRATION TEST',
    ]);

    check(
        $order->exists,
        'Completed order created'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 4: Create order detail
    |--------------------------------------------------------------------------
    */

    $detail = OrderDetail::create([
        'order_id' => $order->order_id,
        'item_id' => $product->item_id,
        'quantity' => $quantity,
        'unit_price' => $product->current_price,
        'line_total' => $total,
    ]);

    check(
        $detail->exists,
        'Order detail created'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 5: Record verified cash payment
    |--------------------------------------------------------------------------
    */

    $payment = Payment::create([
        'order_id' => $order->order_id,
        'payment_method' => 'cash',
        'amount_paid' => $total,
        'payment_status' => 'verified',
        'receipt_image_path' => null,
        'verified_by' => $owner->id,
        'payment_date' => now(),
        'verification_date' => now(),
    ]);

    check(
        $payment->payment_status === 'verified',
        'Verified cash payment created'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 6: Automatically deduct recipe ingredients
    |--------------------------------------------------------------------------
    */

    // Deduct in consistent inventory item order.
    $requirements = collect($requirements)
        ->sortBy('inventory_item_id')
        ->values()
        ->all();

    foreach ($requirements as $requirement) {
        $movement = $inventoryService->stockOut(
            $requirement['inventory_item_id'],
            $requirement['required_quantity'],
            $owner->id,
            'sale',
            [
                'order_detail_id' => $detail->order_detail_id,
            ],
            'Temporary recipe integration test'
        );

        check(
            $movement->exists,
            "Stock movement created for "
                . $requirement['inventory_item_name']
        );
    }

    /*
    |--------------------------------------------------------------------------
    | TEST 7: Verify resulting stock balances
    |--------------------------------------------------------------------------
    */

    foreach ($requirements as $requirement) {
        $itemId = $requirement['inventory_item_id'];

        $item = InventoryItem::findOrFail($itemId);

        $expectedStock = BigDecimal::of(
            $beforeStock[$itemId]
        )->minus(
            $requirement['required_quantity']
        );

        check(
            BigDecimal::of($item->current_stock)
                ->isEqualTo($expectedStock),
            "Correct remaining stock for {$item->item_name}"
        );

        echo "       Before: {$beforeStock[$itemId]}\n";
        echo "       Deducted: {$requirement['required_quantity']}\n";
        echo "       After: {$item->current_stock}\n";
    }

    /*
    |--------------------------------------------------------------------------
    | TEST 8: Verify stock movement records
    |--------------------------------------------------------------------------
    */

    $movements = StockMovement::where(
        'order_detail_id',
        $detail->order_detail_id
    )->get();

    check(
        $movements->count() === 2,
        'Exactly two stock movements generated'
    );

    check(
        $movements->every(
            fn($movement) =>
            $movement->movement_type === 'out'
        ),
        'All generated movements are stock-out'
    );

    check(
        $movements->every(
            fn($movement) =>
            $movement->movement_reason === 'sale'
        ),
        'All generated movements have sale reason'
    );

    check(
        $movements->every(
            fn($movement) =>
            BigDecimal::of(
                $movement->quantity_change
            )->isLessThan('0')
        ),
        'All stock-out quantities are negative'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 9: Verify exact movement quantities
    |--------------------------------------------------------------------------
    */

    foreach ($requirements as $requirement) {
        $movement = $movements->firstWhere(
            'inventory_item_id',
            $requirement['inventory_item_id']
        );

        $expectedChange = BigDecimal::of(
            $requirement['required_quantity']
        )->negated();

        check(
            $movement !== null &&
                BigDecimal::of($movement->quantity_change)
                ->isEqualTo($expectedChange),
            "Correct movement quantity for "
                . $requirement['inventory_item_name']
        );
    }

    /*
    |--------------------------------------------------------------------------
    | TEST 10: Prevent duplicate deductions
    |--------------------------------------------------------------------------
    */

    expectValidation(
        function () use (
            $inventoryService,
            $detail,
            $owner
        ) {
            $inventoryService->stockOut(
                1,
                '100.0000',
                $owner->id,
                'sale',
                [
                    'order_detail_id' =>
                    $detail->order_detail_id,
                ]
            );
        },
        'Duplicate ingredient deduction rejected'
    );

    check(
        StockMovement::where(
            'order_detail_id',
            $detail->order_detail_id
        )->count() === 2,
        'Duplicate deduction did not create another movement'
    );

    check(
        BigDecimal::of(
            InventoryItem::findOrFail(1)->current_stock
        )->isEqualTo(
            BigDecimal::of($beforeStock[1])
                ->minus('100.0000')
        ),
        'Duplicate deduction did not reduce Coffee Beans again'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 11: Verify unrelated inventory is unchanged
    |--------------------------------------------------------------------------
    */

    $afterStock = InventoryItem::pluck(
        'current_stock',
        'inventory_item_id'
    )->toArray();

    $affectedIds = collect($requirements)
        ->pluck('inventory_item_id')
        ->all();

    $unrelatedUnchanged = true;

    foreach ($beforeStock as $id => $stock) {
        if (!in_array($id, $affectedIds)) {
            if ($afterStock[$id] !== $stock) {
                $unrelatedUnchanged = false;
            }
        }
    }

    check(
        $unrelatedUnchanged,
        'Unrelated inventory remains unchanged'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 12: Reject an oversized order
    |--------------------------------------------------------------------------
    */

    $oversizedOrder = $recipeService
        ->calculateConsumption(
            $product->item_id,
            100000
        );

    expectValidation(
        function () use (
            $recipeService,
            $oversizedOrder
        ) {
            $recipeService->ensureSufficientStock(
                $oversizedOrder['requirements']
            );
        },
        'Oversized order rejected for insufficient stock'
    );
} catch (Throwable $exception) {
    $failed++;

    echo "\n[ERROR] ";
    echo $exception->getMessage() . "\n";
} finally {
    // Always remove temporary test transactions.
    while (DB::transactionLevel() > $transactionLevel) {
        DB::rollBack();
    }

    echo "\n";
    echo "========================================\n";
    echo " DATABASE ROLLBACK VERIFICATION\n";
    echo "========================================\n\n";
}

/*
|--------------------------------------------------------------------------
| TEST 13: Verify complete database restoration
|--------------------------------------------------------------------------
*/

check(
    $beforeStock === InventoryItem::orderBy(
        'inventory_item_id'
    )->pluck(
        'current_stock',
        'inventory_item_id'
    )->toArray(),
    'All inventory balances restored'
);

check(
    StockMovement::count() === $beforeMovements,
    'Temporary stock movements removed'
);

check(
    Order::count() === $beforeOrders,
    'Temporary order removed'
);

check(
    OrderDetail::count() === $beforeDetails,
    'Temporary order detail removed'
);

check(
    Payment::count() === $beforePayments,
    'Temporary payment removed'
);

check(
    DB::transactionLevel() === $transactionLevel,
    'Database transaction properly closed'
);

echo "\n";
echo "========================================\n";
echo " TEST SUMMARY\n";
echo "========================================\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";
echo "Total: " . ($passed + $failed) . "\n";

if ($failed === 0) {
    echo "\nALL INTEGRATION TESTS PASSED!\n";
} else {
    echo "\nSOME INTEGRATION TESTS FAILED.\n";
}

exit($failed === 0 ? 0 : 1);
