<?php

use App\Models\User;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Payment;
use App\Models\LaundryOrder;
use App\Models\SellableItem;
use App\Models\ServiceConsumable;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Services\LaundryConsumptionService;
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

echo "\n========================================\n";
echo " LAUNDRY INTEGRATION TEST\n";
echo "========================================\n";

$laundryService = app(LaundryConsumptionService::class);

$inventoryService = app(InventoryService::class);

// Capture original inventory balances.
$originalStock = InventoryItem::orderBy('inventory_item_id')
    ->pluck('current_stock', 'inventory_item_id')
    ->all();

// Capture original record counts.
$originalCounts = [
    'orders' => Order::count(),
    'order_details' => OrderDetail::count(),
    'payments' => Payment::count(),
    'laundry_orders' => LaundryOrder::count(),
    'movements' => StockMovement::count(),
    'services' => SellableItem::count(),
    'consumables' => ServiceConsumable::count(),
];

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

    $serviceId = 4;

    $detergentId = 2;

    $bagId = 3;

    /*
    |--------------------------------------------------------------------------
    | TEST 1: Single laundry order line
    |--------------------------------------------------------------------------
    */

    echo "\n--- Single Laundry Order Line ---\n";

    $line = $laundryService->calculateOrderLine(
        $serviceId,
        3
    );

    check(
        $line['quantity'] === '3',
        'Laundry quantity is 3'
    );

    check(
        $line['unit_price'] === '150.00',
        'Laundry unit price is 150.00'
    );

    check(
        $line['line_total'] === '450.00',
        'Laundry line total is 450.00'
    );

    check(
        $line['total_loads'] === '3',
        'Total laundry loads is 3'
    );

    check(
        $line['total_pieces'] === '0',
        'Total laundry pieces is 0'
    );

    $detergent = collect($line['requirements'])
        ->firstWhere('inventory_item_id', $detergentId);

    $bags = collect($line['requirements'])
        ->firstWhere('inventory_item_id', $bagId);

    check(
        ($detergent['required_quantity'] ?? null)
            === '600.0000',
        'Three loads require 600g of detergent'
    );

    check(
        ($bags['required_quantity'] ?? null)
            === '3.0000',
        'Three loads require 3 laundry bags'
    );

    check(
        $line['availability']['is_sufficient'],
        'Inventory is sufficient for three loads'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 2: Multiple laundry order lines
    |--------------------------------------------------------------------------
    */

    echo "\n--- Multiple Laundry Order Lines ---\n";

    $calculation = $laundryService->calculateOrder([
        [
            'item_id' => $serviceId,
            'quantity' => 3,
        ],
        [
            'item_id' => $serviceId,
            'quantity' => 2,
        ],
    ]);

    check(
        count($calculation['lines']) === 2,
        'Both laundry order lines calculated'
    );

    check(
        $calculation['subtotal'] === '750.00',
        'Combined laundry subtotal is 750.00'
    );

    check(
        $calculation['total_loads'] === '5',
        'Combined laundry loads is 5'
    );

    $combinedDetergent = collect(
        $calculation['requirements']
    )->firstWhere('inventory_item_id', $detergentId);

    $combinedBags = collect(
        $calculation['requirements']
    )->firstWhere('inventory_item_id', $bagId);

    check(
        ($combinedDetergent['required_quantity'] ?? null)
            === '1000.0000',
        'Combined detergent requirement is 1000g'
    );

    check(
        ($combinedBags['required_quantity'] ?? null)
            === '5.0000',
        'Combined laundry bag requirement is 5pcs'
    );

    check(
        count($calculation['requirements']) === 2,
        'Shared consumables aggregated correctly'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 3: Non-base unit conversion
    |--------------------------------------------------------------------------
    */

    echo "\n--- Non-base Unit Conversion ---\n";

    $detergentConfig = ServiceConsumable::where(
        'item_id',
        $serviceId
    )->where(
        'inventory_item_id',
        $detergentId
    )->firstOrFail();

    $originalQuantity = $detergentConfig->quantity_required;

    $originalUnit = $detergentConfig->unit_id;

    // Existing development conversion: 1 bag = 5000g.
    $detergentItem = InventoryItem::findOrFail(
        $detergentId
    );

    $conversion = $detergentItem->unitConversions()
        ->where('to_unit_id', $detergentItem->base_unit_id)
        ->where('conversion_factor', '5000.00000000')
        ->firstOrFail();

    // 0.04 bag x 5000g = 200g per load.
    $detergentConfig->update([
        'quantity_required' => '0.0400',
        'unit_id' => $conversion->from_unit_id,
    ]);

    $converted = $laundryService->calculateOrderLine(
        $serviceId,
        3
    );

    $convertedDetergent = collect(
        $converted['requirements']
    )->firstWhere('inventory_item_id', $detergentId);

    check(
        ($convertedDetergent['required_quantity'] ?? null)
            === '600.0000',
        'Non-base unit correctly converted to 600g'
    );

    // Restore the original consumable configuration.
    $detergentConfig->update([
        'quantity_required' => $originalQuantity,
        'unit_id' => $originalUnit,
    ]);

    /*
    |--------------------------------------------------------------------------
    | TEST 4: Laundry piece classification
    |--------------------------------------------------------------------------
    */

    echo "\n--- Laundry Piece Classification ---\n";

    $pieceService = SellableItem::create([
        'menu_item_id' => null,
        'item_name' => 'TEMP-PIECE-' . uniqid(),
        'item_type' => 'laundry',
        'current_price' => '100.00',
        'counts_as_load' => false,
        'counts_as_piece' => true,
        'is_active' => true,
    ]);

    $bagItem = InventoryItem::findOrFail($bagId);

    $pieceService->serviceConsumables()->create([
        'inventory_item_id' => $bagId,
        'quantity_required' => '1.0000',
        'unit_id' => $bagItem->base_unit_id,
    ]);

    $pieceLine = $laundryService->calculateOrderLine(
        $pieceService->item_id,
        2
    );

    check(
        $pieceLine['total_loads'] === '0',
        'Piece service does not increase load count'
    );

    check(
        $pieceLine['total_pieces'] === '2',
        'Piece service correctly increases piece count'
    );

    check(
        $pieceLine['line_total'] === '200.00',
        'Piece service pricing calculated correctly'
    );

    $combined = $laundryService->calculateOrder([
        [
            'item_id' => $serviceId,
            'quantity' => 3,
        ],
        [
            'item_id' => $pieceService->item_id,
            'quantity' => 2,
        ],
    ]);

    check(
        $combined['total_loads'] === '3',
        'Mixed laundry services preserve load count'
    );

    check(
        $combined['total_pieces'] === '2',
        'Mixed laundry services preserve piece count'
    );

    check(
        $combined['subtotal'] === '650.00',
        'Mixed laundry service subtotal is 650.00'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 5: Invalid services and quantities
    |--------------------------------------------------------------------------
    */

    echo "\n--- Validation ---\n";

    expectValidation(
        fn() => $laundryService->calculateOrderLine(
            $serviceId,
            0
        ),
        'Zero quantity rejected'
    );

    expectValidation(
        fn() => $laundryService->calculateOrderLine(
            $serviceId,
            -1
        ),
        'Negative quantity rejected'
    );

    expectValidation(
        fn() => $laundryService->calculateOrderLine(
            $serviceId,
            '1.5'
        ),
        'Fractional quantity rejected'
    );

    expectValidation(
        fn() => $laundryService->calculateOrderLine(
            5,
            1
        ),
        'Cafe product rejected by laundry service'
    );

    $unconfiguredService = SellableItem::create([
        'menu_item_id' => null,
        'item_name' => 'TEMP-EMPTY-' . uniqid(),
        'item_type' => 'laundry',
        'current_price' => '100.00',
        'counts_as_load' => true,
        'counts_as_piece' => false,
        'is_active' => true,
    ]);

    expectValidation(
        fn() => $laundryService->calculateOrderLine(
            $unconfiguredService->item_id,
            1
        ),
        'Unconfigured laundry service rejected'
    );

    $pieceService->update([
        'is_active' => false,
    ]);

    expectValidation(
        fn() => $laundryService->calculateOrderLine(
            $pieceService->item_id,
            1
        ),
        'Inactive laundry service rejected'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 6: Insufficient inventory
    |--------------------------------------------------------------------------
    */

    echo "\n--- Insufficient Inventory ---\n";

    $largeOrder = $laundryService->calculateOrderLine(
        $serviceId,
        10000
    );

    check(
        !$largeOrder['availability']['is_sufficient'],
        'Insufficient laundry inventory detected'
    );

    expectValidation(
        fn() => $laundryService->ensureSufficientStock(
            $largeOrder['requirements']
        ),
        'Insufficient laundry order rejected'
    );

    // Each line is sufficient individually,
    // but together they exceed available detergent.
    $combinedShortage = $laundryService->calculateOrder([
        [
            'item_id' => $serviceId,
            'quantity' => 30,
        ],
        [
            'item_id' => $serviceId,
            'quantity' => 30,
        ],
    ]);

    check(
        $combinedShortage['lines'][0]['availability']['is_sufficient']
            && $combinedShortage['lines'][1]['availability']['is_sufficient'],
        'Individual order lines have sufficient stock'
    );

    check(
        !$combinedShortage['availability']['is_sufficient'],
        'Combined inventory shortage detected'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 7: Read-only calculations
    |--------------------------------------------------------------------------
    */

    echo "\n--- Read-only Calculations ---\n";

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
    | TEST 8: Simulate completed laundry checkout
    |--------------------------------------------------------------------------
    */

    echo "\n--- Simulated Laundry Checkout ---\n";

    $laundryService->ensureSufficientStock(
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
        'notes' => 'TEMPORARY LAUNDRY INTEGRATION TEST',
    ]);

    $detail = OrderDetail::create([
        'order_id' => $order->order_id,
        'item_id' => $line['item_id'],
        'quantity' => $line['quantity'],
        'unit_price' => $line['unit_price'],
        'line_total' => $line['line_total'],
    ]);

    $laundryOrder = LaundryOrder::create([
        'order_id' => $order->order_id,
        'customer_name' => 'Temporary Test Customer',
        'total_loads' => (int) $line['total_loads'],
        'total_pieces' => (int) $line['total_pieces'],
        'requested_pickup_datetime' => null,
        'laundry_status' => 'pending',
        'special_instructions' => null,
    ]);

    $payment = Payment::create([
        'order_id' => $order->order_id,
        'payment_method' => 'cash',
        'amount_paid' => $line['line_total'],
        'payment_status' => 'verified',
        'verified_by' => $owner->id,
        'payment_date' => now(),
        'verification_date' => now(),
    ]);

    check(
        $order->exists,
        'Laundry sales order created'
    );

    check(
        $detail->exists,
        'Laundry order detail created'
    );

    check(
        $laundryOrder->exists,
        'Laundry tracking record created'
    );

    check(
        (int) $laundryOrder->total_loads === 3,
        'Laundry tracking record contains 3 loads'
    );

    check(
        $laundryOrder->laundry_status === 'pending',
        'Laundry processing starts with pending status'
    );

    check(
        $payment->payment_status === 'verified',
        'Cash payment verified'
    );

    foreach ($line['requirements'] as $requirement) {
        $inventoryService->stockOut(
            $requirement['inventory_item_id'],
            $requirement['required_quantity'],
            $owner->id,
            'laundry_consumption',
            [
                'order_detail_id' => $detail->order_detail_id,
            ],
            'Temporary laundry integration test'
        );
    }

    $expectedDetergent = BigDecimal::of(
        $originalStock[$detergentId]
    )->minus('600.0000');

    $expectedBags = BigDecimal::of(
        $originalStock[$bagId]
    )->minus('3.0000');

    check(
        BigDecimal::of(
            InventoryItem::findOrFail(
                $detergentId
            )->current_stock
        )->isEqualTo($expectedDetergent),
        '600g detergent successfully deducted'
    );

    check(
        BigDecimal::of(
            InventoryItem::findOrFail(
                $bagId
            )->current_stock
        )->isEqualTo($expectedBags),
        '3 laundry bags successfully deducted'
    );

    $movements = StockMovement::where(
        'order_detail_id',
        $detail->order_detail_id
    )->get();

    check(
        $movements->count() === 2,
        'Exactly two laundry stock movements created'
    );

    check(
        $movements->every(
            fn($movement) =>
            $movement->movement_type === 'out'
        ),
        'All laundry stock movements are outgoing'
    );

    check(
        $movements->every(
            fn($movement) =>
            $movement->movement_reason
                === 'laundry_consumption'
        ),
        'Correct laundry stock movement reason recorded'
    );

    $detergentMovement = $movements->firstWhere(
        'inventory_item_id',
        $detergentId
    );

    $bagMovement = $movements->firstWhere(
        'inventory_item_id',
        $bagId
    );

    check(
        $detergentMovement?->quantity_change === '-600.0000',
        'Detergent movement records -600g'
    );

    check(
        $bagMovement?->quantity_change === '-3.0000',
        'Laundry bag movement records -3pcs'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 9: Duplicate deduction prevention
    |--------------------------------------------------------------------------
    */

    echo "\n--- Duplicate Deduction Prevention ---\n";

    expectValidation(
        fn() => $inventoryService->stockOut(
            $detergentId,
            '600.0000',
            $owner->id,
            'laundry_consumption',
            [
                'order_detail_id' => $detail->order_detail_id,
            ]
        ),
        'Duplicate laundry deduction rejected'
    );

    check(
        BigDecimal::of(
            InventoryItem::findOrFail(
                $detergentId
            )->current_stock
        )->isEqualTo($expectedDetergent),
        'Stock unchanged after duplicate deduction attempt'
    );

    check(
        StockMovement::where(
            'order_detail_id',
            $detail->order_detail_id
        )->count() === 2,
        'No duplicate stock movements created'
    );

    /*
    |--------------------------------------------------------------------------
    | TEST 10: Unrelated inventory
    |--------------------------------------------------------------------------
    */

    echo "\n--- Unrelated Inventory ---\n";

    $currentStock = InventoryItem::orderBy(
        'inventory_item_id'
    )->pluck(
        'current_stock',
        'inventory_item_id'
    )->all();

    $unrelatedUnchanged = true;

    foreach ($originalStock as $itemId => $stock) {
        if (
            in_array(
                (int) $itemId,
                [$detergentId, $bagId],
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
        'Unrelated inventory items remain unchanged'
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
| TEST 11: Verify complete rollback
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
    LaundryOrder::count() === $originalCounts['laundry_orders'],
    'Temporary laundry orders removed'
);

check(
    StockMovement::count() === $originalCounts['movements'],
    'Temporary stock movements removed'
);

check(
    SellableItem::count() === $originalCounts['services'],
    'Temporary laundry services removed'
);

check(
    ServiceConsumable::count() === $originalCounts['consumables'],
    'Temporary consumables removed'
);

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
    echo "\nALL LAUNDRY INTEGRATION TESTS PASSED!\n";
} else {
    echo "\nSOME TESTS FAILED.\n";
}

exit($failed === 0 ? 0 : 1);
