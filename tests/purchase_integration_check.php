<?php

use App\Models\InventoryItem;
use App\Models\InventoryCategory;
use App\Models\MeasurementUnit;
use App\Models\UnitConversion;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\StockMovement;
use App\Models\User;

use App\Services\PurchaseCalculationService;
use App\Services\PurchaseReceivingService;
use App\Services\PurchaseCancellationService;
use App\Services\InventoryService;

use Brick\Math\BigDecimal;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

// Prevent accidental production testing.
if (!app()->environment(['local', 'testing'])) {
    exit("Testing is only allowed in local or testing environments.\n");
}

$passed = 0;
$failed = 0;

echo "\n";
echo "========================================\n";
echo " PURCHASE MANAGEMENT INTEGRATION TESTS\n";
echo "========================================\n";

// ========================================
// TEST HELPERS
// ========================================

function check(string $name, bool $condition): void
{
    global $passed, $failed;

    if ($condition) {
        $passed++;

        echo "[PASS] {$name}\n";
    } else {
        $failed++;

        echo "[FAIL] {$name}\n";
    }
}

function section(string $name): void
{
    echo "\n----------------------------------------\n";
    echo "{$name}\n";
    echo "----------------------------------------\n";
}

function decimalEquals(
    string|int $actual,
    string|int $expected
): bool {
    return BigDecimal::of((string) $actual)
        ->isEqualTo((string) $expected);
}

function expectValidation(
    string $name,
    callable $callback,
    ?string $expectedField = null
): void {
    try {
        $callback();

        check($name, false);
    } catch (ValidationException $exception) {

        $valid = $expectedField === null
            || array_key_exists(
                $expectedField,
                $exception->errors()
            );

        check($name, $valid);

        if (!$valid) {
            echo json_encode($exception->errors()) . "\n";
        }
    } catch (Throwable $exception) {
        check($name, false);

        echo "Unexpected error: "
            . $exception->getMessage()
            . "\n";
    }
}

function stock(int $itemId): string
{
    return InventoryItem::findOrFail($itemId)
        ->current_stock;
}

function purchaseMovements(Purchase $purchase)
{
    return StockMovement::whereIn(
        'purchase_detail_id',
        $purchase->purchaseDetails()
            ->pluck('purchase_detail_id')
    );
}

function snapshot(): array
{
    return [
        'inventory' => InventoryItem::orderBy(
            'inventory_item_id'
        )->get()->toArray(),

        'purchases' => Purchase::orderBy(
            'purchase_id'
        )->get()->toArray(),

        'details' => PurchaseDetail::orderBy(
            'purchase_detail_id'
        )->get()->toArray(),

        'movements' => StockMovement::orderBy(
            'movement_id'
        )->get()->toArray(),

        'conversions' => UnitConversion::orderBy(
            'conversion_id'
        )->get()->toArray(),

        'users' => User::orderBy('id')
            ->get()->toArray(),
    ];
}

// ========================================
// SERVICES
// ========================================

$calculator = app(PurchaseCalculationService::class);

$receiver = app(PurchaseReceivingService::class);

$canceller = app(PurchaseCancellationService::class);

$inventoryService = app(InventoryService::class);

// ========================================
// ORIGINAL DATABASE STATE
// ========================================

$originalState = snapshot();

$originalTransactionLevel = DB::transactionLevel();

DB::beginTransaction();

try {

    // ========================================
    // 1. TEST ENVIRONMENT
    // ========================================

    section('1. TEST ENVIRONMENT');

    $owner = User::where('is_active', true)
        ->whereHas('role', function ($query) {
            $query->where('role_name', 'Owner');
        })
        ->firstOrFail();

    $category = InventoryCategory::firstOrFail();

    $gram = MeasurementUnit::where(
        'abbreviation',
        'g'
    )->firstOrFail();

    $kilogram = MeasurementUnit::where(
        'abbreviation',
        'kg'
    )->firstOrFail();

    $piece = MeasurementUnit::where(
        'abbreviation',
        'pcs'
    )->firstOrFail();

    $marker = 'TEST-PURCHASE-' . uniqid();

    $itemA = new InventoryItem([
        'category_id' => $category->category_id,
        'base_unit_id' => $gram->unit_id,
        'item_name' => "{$marker}-Ingredient",
        'reorder_level' => '100',
        'is_active' => true,
    ]);

    $itemA->current_stock = '0.0000';

    $itemA->save();

    $itemB = new InventoryItem([
        'category_id' => $category->category_id,
        'base_unit_id' => $piece->unit_id,
        'item_name' => "{$marker}-Packaging",
        'reorder_level' => '10',
        'is_active' => true,
    ]);

    $itemB->current_stock = '0.0000';

    $itemB->save();

    UnitConversion::create([
        'inventory_item_id' => $itemA->inventory_item_id,
        'from_unit_id' => $kilogram->unit_id,
        'to_unit_id' => $gram->unit_id,
        'conversion_factor' => '1000.00000000',
    ]);

    $idA = $itemA->inventory_item_id;

    $idB = $itemB->inventory_item_id;

    $ownerId = $owner->id;

    check(
        'Active Owner account available',
        $owner->isActive() && $owner->isOwner()
    );

    check(
        'Temporary inventory items created',
        $itemA->exists && $itemB->exists
    );

    check(
        'Temporary inventory starts at zero',
        decimalEquals(stock($idA), '0')
            && decimalEquals(stock($idB), '0')
    );

    // ========================================
    // PURCHASE TEST DATA
    // ========================================

    $items = [
        [
            'inventory_item_id' => $idA,
            'quantity_purchased' => '2',
            'purchase_unit_id' => $kilogram->unit_id,
            'unit_cost' => '450.00',
        ],
        [
            'inventory_item_id' => $idB,
            'quantity_purchased' => '100',
            'purchase_unit_id' => $piece->unit_id,
            'unit_cost' => '3.00',
        ],
    ];

    // Helper for creating temporary pending purchases.
    $createPurchase = function (
        array $lines
    ) use (
        $calculator,
        $ownerId,
        $marker
    ): Purchase {

        $calculation = $calculator->calculate($lines);

        return DB::transaction(function () use (
            $calculation,
            $ownerId,
            $marker
        ) {
            $purchase = Purchase::create([
                'supplier_id' => null,
                'recorded_by' => $ownerId,
                'source_type' => 'store',
                'source_name' => $marker,
                'purchase_date' => now(),
                'purchase_status' => 'pending',
                'total_amount' => $calculation['total_amount'],
            ]);

            $purchase->purchaseDetails()->createMany(
                $calculation['details']
            );

            return $purchase;
        });
    };

    // ========================================
    // 2. PURCHASE CALCULATION
    // ========================================

    section('2. PURCHASE CALCULATION');

    $calculation = $calculator->calculate($items);

    check(
        'Two purchase details calculated',
        count($calculation['details']) === 2
    );

    check(
        'Kilograms converted correctly to grams',
        decimalEquals(
            $calculation['details'][0]['base_quantity'],
            '2000'
        )
    );

    check(
        'Conversion factor is correct',
        decimalEquals(
            $calculation['details'][0]['conversion_factor'],
            '1000'
        )
    );

    check(
        'Base unit quantity remains unchanged',
        decimalEquals(
            $calculation['details'][1]['base_quantity'],
            '100'
        )
    );

    check(
        'Base unit conversion factor is one',
        decimalEquals(
            $calculation['details'][1]['conversion_factor'],
            '1'
        )
    );

    check(
        'First line total is correct',
        decimalEquals(
            $calculation['details'][0]['line_total'],
            '900'
        )
    );

    check(
        'Second line total is correct',
        decimalEquals(
            $calculation['details'][1]['line_total'],
            '300'
        )
    );

    check(
        'Total purchase amount is 1200',
        decimalEquals(
            $calculation['total_amount'],
            '1200'
        )
    );

    check(
        'Calculation does not change inventory',
        decimalEquals(stock($idA), '0')
            && decimalEquals(stock($idB), '0')
    );

    // Decimal rounding.
    $roundingItems = [$items[0]];

    $roundingItems[0]['quantity_purchased'] = '0.005';

    $roundingItems[0]['unit_cost'] = '1.00';

    $rounded = $calculator->calculate($roundingItems);

    check(
        'Monetary totals use half-up rounding',
        decimalEquals(
            $rounded['total_amount'],
            '0.01'
        )
    );

    // ========================================
    // 3. INVALID PURCHASE CALCULATIONS
    // ========================================

    section('3. INVALID PURCHASE CALCULATIONS');

    expectValidation(
        'Empty purchase rejected',
        fn() => $calculator->calculate([])
    );

    $invalid = $items;

    $invalid[0]['quantity_purchased'] = '0';

    expectValidation(
        'Zero quantity rejected',
        fn() => $calculator->calculate($invalid)
    );

    $invalid = $items;

    $invalid[0]['quantity_purchased'] = '-1';

    expectValidation(
        'Negative quantity rejected',
        fn() => $calculator->calculate($invalid)
    );

    $invalid = $items;

    $invalid[0]['quantity_purchased'] = '0.00001';

    expectValidation(
        'Excessive quantity precision rejected',
        fn() => $calculator->calculate($invalid)
    );

    $invalid = $items;

    $invalid[0]['unit_cost'] = '-100';

    expectValidation(
        'Negative unit cost rejected',
        fn() => $calculator->calculate($invalid)
    );

    $invalid = $items;

    $invalid[0]['unit_cost'] = '10.123';

    expectValidation(
        'Excessive monetary precision rejected',
        fn() => $calculator->calculate($invalid)
    );

    $invalid = $items;

    $invalid[0]['purchase_unit_id'] = $piece->unit_id;

    expectValidation(
        'Unsupported unit conversion rejected',
        fn() => $calculator->calculate($invalid)
    );

    $invalid = $items;

    $invalid[0]['unit_cost'] = '9999999999.99';

    expectValidation(
        'Purchase total overflow rejected',
        fn() => $calculator->calculate($invalid)
    );

    $itemA->is_active = false;

    $itemA->save();

    expectValidation(
        'Inactive inventory item rejected',
        fn() => $calculator->calculate($items)
    );

    $itemA->is_active = true;

    $itemA->save();

    // ========================================
    // 4. PENDING PURCHASE
    // ========================================

    section('4. PENDING PURCHASE');

    $purchase = $createPurchase($items);

    check(
        'Purchase created successfully',
        $purchase->exists
    );

    check(
        'New purchase is pending',
        $purchase->purchase_status === 'pending'
    );

    check(
        'Purchase details saved',
        $purchase->purchaseDetails()->count() === 2
    );

    check(
        'Purchase total saved correctly',
        decimalEquals(
            $purchase->total_amount,
            '1200'
        )
    );

    check(
        'Pending purchase does not increase stock',
        decimalEquals(stock($idA), '0')
            && decimalEquals(stock($idB), '0')
    );

    check(
        'Pending purchase has no stock movements',
        purchaseMovements($purchase)->count() === 0
    );

    $detail = $purchase->purchaseDetails()
        ->where('inventory_item_id', $idA)
        ->firstOrFail();

    expectValidation(
        'Direct stock-in for pending purchase rejected',
        fn() => $inventoryService->stockIn(
            $idA,
            $detail->base_quantity,
            $ownerId,
            'purchase',
            [
                'purchase_detail_id' =>
                $detail->purchase_detail_id,
            ]
        ),
        'source'
    );

    // Simulate updating a pending purchase.
    $editedItems = $items;

    $editedItems[0]['quantity_purchased'] = '3';

    $edited = $calculator->calculate($editedItems);

    DB::transaction(function () use (
        $purchase,
        $edited
    ) {
        $purchase->purchaseDetails()->delete();

        $purchase->purchaseDetails()->createMany(
            $edited['details']
        );

        $purchase->total_amount = $edited['total_amount'];

        $purchase->save();
    });

    check(
        'Pending purchase total can be recalculated',
        decimalEquals(
            $purchase->fresh()->total_amount,
            '1650'
        )
    );

    check(
        'Editing pending purchase does not change stock',
        decimalEquals(stock($idA), '0')
            && decimalEquals(stock($idB), '0')
    );

    check(
        'Editing pending purchase creates no movements',
        purchaseMovements($purchase)->count() === 0
    );

    // ========================================
    // 5. RECEIVING AND AUTOMATIC STOCK-IN
    // ========================================

    section('5. RECEIVING AND AUTOMATIC STOCK-IN');

    $received = $receiver->receive(
        $purchase->purchase_id,
        $ownerId
    );

    check(
        'Purchase received successfully',
        $received->purchase_status === 'received'
    );

    check(
        'Received status persisted',
        $purchase->fresh()->purchase_status === 'received'
    );

    check(
        'Ingredient stock increased by saved base quantity',
        decimalEquals(stock($idA), '3000')
    );

    check(
        'Packaging stock increased correctly',
        decimalEquals(stock($idB), '100')
    );

    check(
        'Exactly two stock-in movements created',
        purchaseMovements($purchase)
            ->where('movement_reason', 'purchase')
            ->where('movement_type', 'in')
            ->count() === 2
    );

    $detail = $purchase->purchaseDetails()
        ->where('inventory_item_id', $idA)
        ->firstOrFail();

    $movement = StockMovement::where(
        'purchase_detail_id',
        $detail->purchase_detail_id
    )->firstOrFail();

    check(
        'Movement references correct purchase detail',
        (int) $movement->purchase_detail_id
            === (int) $detail->purchase_detail_id
    );

    check(
        'Stock-in quantity is positive and correct',
        decimalEquals(
            $movement->quantity_change,
            '3000'
        )
    );

    check(
        'Movement identifies responsible user',
        (int) $movement->recorded_by === (int) $ownerId
    );

    check(
        'Purchase movement has no order reference',
        $movement->order_detail_id === null
            && $movement->laundry_order_id === null
    );

    check(
        'Receiving preserves purchase total',
        decimalEquals(
            $purchase->fresh()->total_amount,
            '1650'
        )
    );

    // ========================================
    // 6. DUPLICATE RECEIVING PROTECTION
    // ========================================

    section('6. DUPLICATE RECEIVING PROTECTION');

    expectValidation(
        'Duplicate purchase receiving rejected',
        fn() => $receiver->receive(
            $purchase->purchase_id,
            $ownerId
        ),
        'purchase'
    );

    expectValidation(
        'Duplicate direct stock-in rejected',
        fn() => $inventoryService->stockIn(
            $idA,
            $detail->base_quantity,
            $ownerId,
            'purchase',
            [
                'purchase_detail_id' =>
                $detail->purchase_detail_id,
            ]
        ),
        'stock_movement'
    );

    expectValidation(
        'Incorrect purchase movement quantity rejected',
        fn() => $inventoryService->stockIn(
            $idA,
            '1',
            $ownerId,
            'purchase',
            [
                'purchase_detail_id' =>
                $detail->purchase_detail_id,
            ]
        ),
        'quantity'
    );

    expectValidation(
        'Reversal before cancellation rejected',
        fn() => $inventoryService->stockOut(
            $idA,
            $detail->base_quantity,
            $ownerId,
            'purchase_reversal',
            [
                'purchase_detail_id' =>
                $detail->purchase_detail_id,
            ]
        ),
        'source'
    );

    check(
        'Rejected operations preserve stock',
        decimalEquals(stock($idA), '3000')
            && decimalEquals(stock($idB), '100')
    );

    check(
        'No duplicate movements created',
        purchaseMovements($purchase)->count() === 2
    );

    // ========================================
    // 7. PENDING PURCHASE CANCELLATION
    // ========================================

    section('7. PENDING PURCHASE CANCELLATION');

    $pending = $createPurchase($items);

    $cancelled = $canceller->cancel(
        $pending->purchase_id,
        $ownerId
    );

    check(
        'Pending purchase cancelled successfully',
        $cancelled->purchase_status === 'cancelled'
    );

    check(
        'Pending cancellation preserves inventory',
        decimalEquals(stock($idA), '3000')
            && decimalEquals(stock($idB), '100')
    );

    check(
        'Pending cancellation creates no movements',
        purchaseMovements($pending)->count() === 0
    );

    check(
        'Cancelled purchase details preserved',
        $pending->purchaseDetails()->count() === 2
    );

    expectValidation(
        'Cancelled pending purchase cannot be received',
        fn() => $receiver->receive(
            $pending->purchase_id,
            $ownerId
        ),
        'purchase'
    );

    expectValidation(
        'Pending purchase cannot be cancelled twice',
        fn() => $canceller->cancel(
            $pending->purchase_id,
            $ownerId
        ),
        'purchase'
    );

    $pendingDetail = $pending->purchaseDetails()
        ->where('inventory_item_id', $idA)
        ->firstOrFail();

    expectValidation(
        'Reversal without original stock-in rejected',
        fn() => $inventoryService->stockOut(
            $idA,
            $pendingDetail->base_quantity,
            $ownerId,
            'purchase_reversal',
            [
                'purchase_detail_id' =>
                $pendingDetail->purchase_detail_id,
            ]
        ),
        'source'
    );

    // ========================================
    // 8. RECEIVED PURCHASE CANCELLATION
    // ========================================

    section('8. RECEIVED PURCHASE CANCELLATION');

    $cancelled = $canceller->cancel(
        $purchase->purchase_id,
        $ownerId
    );

    check(
        'Received purchase cancelled successfully',
        $cancelled->purchase_status === 'cancelled'
    );

    check(
        'Ingredient stock restored to zero',
        decimalEquals(stock($idA), '0')
    );

    check(
        'Packaging stock restored to zero',
        decimalEquals(stock($idB), '0')
    );

    check(
        'Two reversal movements created',
        purchaseMovements($purchase)
            ->where('movement_reason', 'purchase_reversal')
            ->where('movement_type', 'out')
            ->count() === 2
    );

    check(
        'Original stock-in movements preserved',
        purchaseMovements($purchase)
            ->where('movement_reason', 'purchase')
            ->count() === 2
    );

    check(
        'Complete movement history contains four records',
        purchaseMovements($purchase)->count() === 4
    );

    $reversal = StockMovement::where(
        'purchase_detail_id',
        $detail->purchase_detail_id
    )->where(
        'movement_reason',
        'purchase_reversal'
    )->firstOrFail();

    check(
        'Reversal quantity is negative and correct',
        decimalEquals(
            $reversal->quantity_change,
            '-3000'
        )
    );

    check(
        'Reversal references original purchase detail',
        (int) $reversal->purchase_detail_id
            === (int) $detail->purchase_detail_id
    );

    check(
        'Cancelled purchase retains original total',
        decimalEquals(
            $purchase->fresh()->total_amount,
            '1650'
        )
    );

    expectValidation(
        'Received purchase cannot be cancelled twice',
        fn() => $canceller->cancel(
            $purchase->purchase_id,
            $ownerId
        ),
        'purchase'
    );

    expectValidation(
        'Duplicate direct reversal rejected',
        fn() => $inventoryService->stockOut(
            $idA,
            $detail->base_quantity,
            $ownerId,
            'purchase_reversal',
            [
                'purchase_detail_id' =>
                $detail->purchase_detail_id,
            ]
        ),
        'stock_movement'
    );

    expectValidation(
        'Cancelled received purchase cannot be received again',
        fn() => $receiver->receive(
            $purchase->purchase_id,
            $ownerId
        ),
        'purchase'
    );

    check(
        'Duplicate operations do not change stock',
        decimalEquals(stock($idA), '0')
            && decimalEquals(stock($idB), '0')
    );

    // ========================================
    // 9. INSUFFICIENT STOCK PROTECTION
    // ========================================

    section('9. INSUFFICIENT STOCK PROTECTION');

    $shortagePurchase = $createPurchase($items);

    $receiver->receive(
        $shortagePurchase->purchase_id,
        $ownerId
    );

    // Test-only fixture:
    // Simulate previously consumed inventory.
    InventoryItem::where(
        'inventory_item_id',
        $idA
    )->update([
        'current_stock' => '1500.0000',
    ]);

    expectValidation(
        'Cancellation rejected when stock is insufficient',
        fn() => $canceller->cancel(
            $shortagePurchase->purchase_id,
            $ownerId
        ),
        'inventory'
    );

    check(
        'Failed cancellation preserves received status',
        $shortagePurchase->fresh()->purchase_status
            === 'received'
    );

    check(
        'Failed cancellation preserves inventory',
        decimalEquals(stock($idA), '1500')
            && decimalEquals(stock($idB), '100')
    );

    check(
        'Failed cancellation creates no reversal movements',
        purchaseMovements($shortagePurchase)
            ->where('movement_reason', 'purchase_reversal')
            ->count() === 0
    );

    // Restore the temporary fixture.
    InventoryItem::where(
        'inventory_item_id',
        $idA
    )->update([
        'current_stock' => '2000.0000',
    ]);

    $canceller->cancel(
        $shortagePurchase->purchase_id,
        $ownerId
    );

    check(
        'Cancellation succeeds when sufficient stock exists',
        $shortagePurchase->fresh()->purchase_status
            === 'cancelled'
    );

    // ========================================
    // 10. REPEATED INVENTORY ITEM REQUIREMENTS
    // ========================================

    section('10. AGGREGATED REVERSAL REQUIREMENTS');

    $repeatedItems = [
        $items[0],
        $items[0],
    ];

    $repeated = $createPurchase($repeatedItems);

    $receiver->receive(
        $repeated->purchase_id,
        $ownerId
    );

    check(
        'Repeated inventory items receive correctly',
        decimalEquals(stock($idA), '4000')
    );

    check(
        'Each purchase detail has its own movement',
        purchaseMovements($repeated)->count() === 2
    );

    // Each detail requires 2000 g.
    // Available stock is only 3000 g.
    InventoryItem::where(
        'inventory_item_id',
        $idA
    )->update([
        'current_stock' => '3000.0000',
    ]);

    expectValidation(
        'Combined reversal shortage rejected',
        fn() => $canceller->cancel(
            $repeated->purchase_id,
            $ownerId
        ),
        'inventory'
    );

    check(
        'Combined shortage preserves inventory',
        decimalEquals(stock($idA), '3000')
    );

    check(
        'Combined shortage preserves purchase status',
        $repeated->fresh()->purchase_status === 'received'
    );

    check(
        'Combined shortage creates no partial reversal',
        purchaseMovements($repeated)->count() === 2
    );

    // Restore the temporary fixture.
    InventoryItem::where(
        'inventory_item_id',
        $idA
    )->update([
        'current_stock' => '4000.0000',
    ]);

    $canceller->cancel(
        $repeated->purchase_id,
        $ownerId
    );

    check(
        'Repeated inventory quantities reverse correctly',
        decimalEquals(stock($idA), '0')
    );

    // ========================================
    // 11. AUTHORIZATION
    // ========================================

    section('11. AUTHORIZATION');

    $unauthorized = $createPurchase($items);

    $nonOwner = User::where('is_active', true)
        ->whereHas('role', function ($query) {
            $query->whereIn(
                'role_name',
                ['Cashier', 'Staff']
            );
        })
        ->first();

    if (!$nonOwner) {

        $role = DB::table('roles')
            ->where('role_name', 'Cashier')
            ->first();

        if (!$role) {
            throw new RuntimeException(
                'Cashier role is required for authorization testing.'
            );
        }

        $nonOwner = new User([
            'name' => 'Temporary Purchase Test Cashier',
            'email' => uniqid('purchase-test-')
                . '@example.test',
            'password' => bcrypt('TemporaryTest123'),
        ]);

        $nonOwner->role_id = $role->role_id;

        $nonOwner->is_active = true;

        $nonOwner->save();
    }

    expectValidation(
        'Non-Owner cannot receive purchases',
        fn() => $receiver->receive(
            $unauthorized->purchase_id,
            $nonOwner->id
        ),
        'recorded_by'
    );

    expectValidation(
        'Non-Owner cannot cancel purchases',
        fn() => $canceller->cancel(
            $unauthorized->purchase_id,
            $nonOwner->id
        ),
        'recorded_by'
    );

    // Create a temporary inactive Owner.
    $inactiveOwner = new User([
        'name' => 'Temporary Inactive Owner',
        'email' => uniqid('inactive-test-')
            . '@example.test',
        'password' => bcrypt('TemporaryTest123'),
    ]);

    $inactiveOwner->role_id = $owner->role_id;

    $inactiveOwner->is_active = false;

    $inactiveOwner->save();

    expectValidation(
        'Inactive Owner cannot receive purchases',
        fn() => $receiver->receive(
            $unauthorized->purchase_id,
            $inactiveOwner->id
        ),
        'recorded_by'
    );

    expectValidation(
        'Inactive Owner cannot cancel purchases',
        fn() => $canceller->cancel(
            $unauthorized->purchase_id,
            $inactiveOwner->id
        ),
        'recorded_by'
    );

    check(
        'Unauthorized attempts preserve pending status',
        $unauthorized->fresh()->purchase_status === 'pending'
    );

    check(
        'Unauthorized attempts create no movements',
        purchaseMovements($unauthorized)->count() === 0
    );

    check(
        'Unauthorized attempts preserve inventory',
        decimalEquals(stock($idA), '0')
            && decimalEquals(stock($idB), '0')
    );

    // ========================================
    // 12. RECEIVING TRANSACTION ROLLBACK
    // ========================================

    section('12. RECEIVING TRANSACTION ROLLBACK');

    $rollbackPurchase = $createPurchase($items);

    // Force the second stock-in operation to overflow.
    // This is only a temporary test fixture.
    InventoryItem::where(
        'inventory_item_id',
        $idB
    )->update([
        'current_stock' => '99999999999.9999',
    ]);

    expectValidation(
        'Receiving fails when stock would overflow',
        fn() => $receiver->receive(
            $rollbackPurchase->purchase_id,
            $ownerId
        ),
        'quantity'
    );

    check(
        'Failed receiving restores pending status',
        $rollbackPurchase->fresh()->purchase_status
            === 'pending'
    );

    check(
        'First successful stock-in is rolled back',
        decimalEquals(stock($idA), '0')
    );

    check(
        'Second inventory balance remains unchanged',
        decimalEquals(
            stock($idB),
            '99999999999.9999'
        )
    );

    check(
        'Failed receiving leaves no stock movements',
        purchaseMovements($rollbackPurchase)->count() === 0
    );

    check(
        'Failed receiving preserves purchase details',
        $rollbackPurchase->purchaseDetails()->count() === 2
    );

    // Restore the temporary fixture.
    InventoryItem::where(
        'inventory_item_id',
        $idB
    )->update([
        'current_stock' => '0.0000',
    ]);

    $receiver->receive(
        $rollbackPurchase->purchase_id,
        $ownerId
    );

    check(
        'Receiving can be retried after failure',
        $rollbackPurchase->fresh()->purchase_status
            === 'received'
    );

    check(
        'Retry updates both inventory balances',
        decimalEquals(stock($idA), '2000')
            && decimalEquals(stock($idB), '100')
    );

    // ========================================
    // 13. CANCELLATION TRANSACTION ROLLBACK
    // ========================================

    section('13. CANCELLATION TRANSACTION ROLLBACK');

    $secondDetail = $rollbackPurchase->purchaseDetails()
        ->where('inventory_item_id', $idB)
        ->firstOrFail();

    $originalMovement = StockMovement::where(
        'purchase_detail_id',
        $secondDetail->purchase_detail_id
    )->where(
        'movement_reason',
        'purchase'
    )->firstOrFail();

    $originalQuantity = $originalMovement->quantity_change;

    // Temporarily corrupt the second movement to force
    // reversal validation to fail after the first reversal.
    $originalMovement->quantity_change = '99.0000';

    $originalMovement->save();

    expectValidation(
        'Cancellation fails for mismatched original movement',
        fn() => $canceller->cancel(
            $rollbackPurchase->purchase_id,
            $ownerId
        ),
        'source'
    );

    check(
        'Failed reversal restores received status',
        $rollbackPurchase->fresh()->purchase_status
            === 'received'
    );

    check(
        'First successful reversal is rolled back',
        decimalEquals(stock($idA), '2000')
    );

    check(
        'Second inventory balance remains unchanged',
        decimalEquals(stock($idB), '100')
    );

    check(
        'Failed reversal leaves no partial movements',
        purchaseMovements($rollbackPurchase)
            ->where('movement_reason', 'purchase_reversal')
            ->count() === 0
    );

    // Restore the original temporary movement.
    $originalMovement->quantity_change = $originalQuantity;

    $originalMovement->save();

    $canceller->cancel(
        $rollbackPurchase->purchase_id,
        $ownerId
    );

    check(
        'Cancellation succeeds after correcting fixture',
        $rollbackPurchase->fresh()->purchase_status
            === 'cancelled'
    );

    check(
        'Both inventory balances restored',
        decimalEquals(stock($idA), '0')
            && decimalEquals(stock($idB), '0')
    );

    // ========================================
    // 14. EMPTY PURCHASE PROTECTION
    // ========================================

    section('14. EMPTY PURCHASE PROTECTION');

    $emptyPurchase = Purchase::create([
        'supplier_id' => null,
        'recorded_by' => $ownerId,
        'source_type' => 'store',
        'source_name' => $marker,
        'purchase_date' => now(),
        'purchase_status' => 'pending',
        'total_amount' => '0.00',
    ]);

    expectValidation(
        'Receiving purchase without details rejected',
        fn() => $receiver->receive(
            $emptyPurchase->purchase_id,
            $ownerId
        ),
        'purchase'
    );

    check(
        'Empty purchase remains pending',
        $emptyPurchase->fresh()->purchase_status
            === 'pending'
    );

    // ========================================
    // 15. INVENTORY RECONCILIATION
    // ========================================

    section('15. INVENTORY RECONCILIATION');

    foreach ([$idA, $idB] as $itemId) {

        $item = InventoryItem::findOrFail($itemId);

        $movementTotal = StockMovement::where(
            'inventory_item_id',
            $itemId
        )->sum('quantity_change');

        check(
            "Inventory #{$itemId} matches movement ledger",
            decimalEquals(
                $item->current_stock,
                $movementTotal
            )
        );

        check(
            "Inventory #{$itemId} is not negative",
            BigDecimal::of($item->current_stock)
                ->isGreaterThanOrEqualTo('0')
        );
    }

    $invalidSigns = StockMovement::whereIn(
        'inventory_item_id',
        [$idA, $idB]
    )->where(function ($query) {

        $query->where(function ($query) {

            $query->where('movement_type', 'in')
                ->where('quantity_change', '<=', 0);
        })->orWhere(function ($query) {

            $query->where('movement_type', 'out')
                ->where('quantity_change', '>=', 0);
        });
    })->count();

    check(
        'All movement quantity signs are valid',
        $invalidSigns === 0
    );

    $invalidReferences = StockMovement::whereIn(
        'inventory_item_id',
        [$idA, $idB]
    )->where(function ($query) {

        $query->whereNull('purchase_detail_id')
            ->orWhereNotNull('order_detail_id')
            ->orWhereNotNull('laundry_order_id');
    })->count();

    check(
        'All purchase movement references are valid',
        $invalidReferences === 0
    );

    $existingInventory = InventoryItem::whereIn(
        'inventory_item_id',
        array_column(
            $originalState['inventory'],
            'inventory_item_id'
        )
    )->orderBy(
        'inventory_item_id'
    )->get()->toArray();

    check(
        'Existing inventory records remain unchanged',
        $existingInventory === $originalState['inventory']
    );
} catch (Throwable $exception) {

    $failed++;

    echo "\n[UNEXPECTED ERROR]\n";

    echo $exception->getMessage() . "\n";

    echo "File: " . $exception->getFile() . "\n";

    echo "Line: " . $exception->getLine() . "\n";
} finally {

    // ========================================
    // 16. DATABASE RESTORATION
    // ========================================

    section('16. DATABASE RESTORATION');

    while (
        DB::transactionLevel()
        > $originalTransactionLevel
    ) {
        DB::rollBack();
    }

    $restoredState = snapshot();

    check(
        'Original inventory records restored',
        $restoredState['inventory']
            === $originalState['inventory']
    );

    check(
        'Original purchase records restored',
        $restoredState['purchases']
            === $originalState['purchases']
    );

    check(
        'Original purchase details restored',
        $restoredState['details']
            === $originalState['details']
    );

    check(
        'Original stock movements restored',
        $restoredState['movements']
            === $originalState['movements']
    );

    check(
        'Original unit conversions restored',
        $restoredState['conversions']
            === $originalState['conversions']
    );

    check(
        'Original user accounts restored',
        $restoredState['users']
            === $originalState['users']
    );

    check(
        'Original transaction level restored',
        DB::transactionLevel()
            === $originalTransactionLevel
    );
}

// ========================================
// FINAL RESULTS
// ========================================

echo "\n";
echo "========================================\n";
echo " FINAL TEST RESULTS\n";
echo "========================================\n";

echo "Total Tests: " . ($passed + $failed) . "\n";

echo "Passed: {$passed}\n";

echo "Failed: {$failed}\n";

if ($failed === 0) {

    echo "\nALL PURCHASE INTEGRATION TESTS PASSED!\n";

    echo "Database records restored successfully.\n";
} else {

    echo "\nSOME TESTS FAILED.\n";

    echo "Review the failed checks above.\n";
}

echo "========================================\n";

exit($failed === 0 ? 0 : 1);
