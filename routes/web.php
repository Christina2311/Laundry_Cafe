<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InventoryCategoryController;
use App\Http\Controllers\MeasurementUnitController;
use App\Http\Controllers\InventoryItemController;
use App\Http\Controllers\UnitConversionController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\LowStockController;
use App\Http\Controllers\CafeProductSetupController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\MenuItemController;
use App\Http\Controllers\SellableItemController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\RecipeIngredientController;
use App\Http\Controllers\ModifierGroupController;
use App\Http\Controllers\ModifierOptionController;
use App\Http\Controllers\ModifierIngredientController;
use App\Http\Controllers\LaundryOrderController;
use App\Http\Controllers\LaundryServiceController;
use App\Http\Controllers\ServiceConsumableController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PurchaseController;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware([
    'auth',
    'active',
    'role:Owner,Staff',
])->group(function () {

    // Settings
    Route::get('/settings', [SettingsController::class, 'index'])
        ->name('settings.index');

    // Help: the User Manual. Staff see only the parts they use.
    Route::get('/help', [HelpController::class, 'index'])
        ->name('help.index');

    // After login: the owner starts at the Dashboard, staff at Point of Sale.
    Route::get('/home', function () {
        return redirect()->route(auth()->user()->isOwner() ? 'dashboard' : 'pos.index');
    })->name('home');

    // Point of Sale (Owner and Staff)
    Route::middleware('role:Owner,Staff')->prefix('pos')->name('pos.')->group(function () {

        Route::get('/', [PosController::class, 'index'])
            ->name('index');

        Route::post('/orders', [PosController::class, 'store'])
            ->name('store');
    });

    // Laundry orders: collect Pay Later payments and update the status (Owner and Staff)
    Route::middleware('role:Owner,Staff')->prefix('laundry')->name('laundry.')->group(function () {

        Route::get('/', [LaundryOrderController::class, 'index'])
            ->name('index');

        Route::post('/orders/{order}/payment', [LaundryOrderController::class, 'pay'])
            ->whereNumber('order')
            ->name('pay');

        Route::patch('/{laundry_order}/status', [LaundryOrderController::class, 'updateStatus'])
            ->whereNumber('laundry_order')
            ->name('status');

        Route::patch('/{laundry_order}/cancel', [LaundryOrderController::class, 'cancel'])
            ->whereNumber('laundry_order')
            ->name('cancel');
    });

    // Profile Management
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    // Owner-only modules
    Route::middleware('role:Owner')->group(function () {

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        // Finance Report
        Route::get('/finance', [FinanceController::class, 'index'])
            ->name('finance.index');

        Route::post('/finance/expenses', [ExpenseController::class, 'store'])
            ->name('finance.expenses.store');

        Route::put('/finance/expenses/{expense}', [ExpenseController::class, 'update'])
            ->whereNumber('expense')
            ->name('finance.expenses.update');

        Route::delete('/finance/expenses/{expense}', [ExpenseController::class, 'destroy'])
            ->whereNumber('expense')
            ->name('finance.expenses.destroy');

        Route::patch('/finance/orders/{order}/cancel', [FinanceController::class, 'cancelOrder'])
            ->whereNumber('order')
            ->name('finance.orders.cancel');

        Route::post('/finance/orders/{order}/refund', [FinanceController::class, 'refundOrder'])
            ->whereNumber('order')
            ->name('finance.orders.refund');

        Route::get('/finance/print', [FinanceController::class, 'print'])
            ->name('finance.print');

        // Store & System Settings Modules (Owner only)
        Route::prefix('settings')->name('settings.')->group(function () {
            Route::post('/discounts', [SettingsController::class, 'storeDiscount'])
                ->name('discounts.store');
            Route::patch('/discounts/{discount}', [SettingsController::class, 'updateDiscount'])
                ->name('discounts.update');
            Route::patch('/discounts/{discount}/status', [SettingsController::class, 'toggleDiscountStatus'])
                ->name('discounts.status');

            Route::post('/expense-categories', [SettingsController::class, 'storeExpenseCategory'])
                ->name('expense-categories.store');
            Route::patch('/expense-categories/{expenseCategory}', [SettingsController::class, 'updateExpenseCategory'])
                ->name('expense-categories.update');

            Route::patch('/business', [SettingsController::class, 'updateBusiness'])
                ->name('business.update');
        });

        // User Management
        Route::resource('users', UserController::class)
            ->only(['index', 'create', 'store', 'edit', 'update']);

        Route::patch('/users/{user}/status', [
            UserController::class,
            'updateStatus'
        ])->name('users.update-status');

        // Inventory Management
        Route::prefix('inventory')->name('inventory.')->group(function () {

            Route::resource(
                'categories',
                InventoryCategoryController::class
            )->parameters([
                'categories' => 'inventory_category',
            ])->only([
                'index',
                'create',
                'store',
                'edit',
                'update',
            ]);
            Route::resource(
                'units',
                MeasurementUnitController::class
            )->parameters([
                'units' => 'measurement_unit',
            ])->only([
                'index',
                'create',
                'store',
                'edit',
                'update',
            ]);

            // Inventory Items
            Route::resource(
                'items',
                InventoryItemController::class
            )->parameters([
                'items' => 'inventory_item',
            ])->only([
                'index',
                'create',
                'store',
                'edit',
                'update',
            ]);

            Route::get('/items/print', [InventoryItemController::class, 'index'])
                ->name('items.print');

            Route::patch('/items/{inventory_item}/status', [
                InventoryItemController::class,
                'updateStatus',
            ])->name('items.update-status');

            Route::post('/items/quick-store', [
                InventoryItemController::class,
                'quickStore',
            ])->name('items.quick-store');
            // Unit Conversions
            Route::resource('conversions', UnitConversionController::class)
                ->parameters([
                    'conversions' => 'unit_conversion',
                ])
                ->only([
                    'index',
                    'create',
                    'store',
                    'edit',
                    'update',
                ]);
            // Stock Movement History
            Route::get(
                '/movements',
                [StockMovementController::class, 'index']
            )->name('movements.index');
            Route::get('/movements/print', [StockMovementController::class, 'index'])
                ->name('movements.print');

            // Low Stock Monitoring
            Route::get(
                '/low-stock',
                [LowStockController::class, 'index']
            )->name('low-stock.index');
            Route::get('/low-stock/print', [LowStockController::class, 'index'])
                ->name('low-stock.print');

            // One-step Café Product Setup
            Route::get('/product-setup', [CafeProductSetupController::class, 'create'])
                ->name('product-setup.create');
            Route::post('/product-setup', [CafeProductSetupController::class, 'store'])
                ->name('product-setup.store');

            // Menu Item Management
            Route::resource('menu-items', MenuItemController::class)
                ->parameters([
                    'menu-items' => 'menu_item',
                ])
                ->only([
                    'index',
                    'create',
                    'store',
                    'edit',
                    'update',
                ]);

            Route::patch(
                '/menu-items/{menu_item}/status',
                [MenuItemController::class, 'updateStatus']
            )->name('menu-items.update-status');

            // Café Sellable Product Management
            Route::resource(
                'sellable-items',
                SellableItemController::class
            )
                ->parameters([
                    'sellable-items' => 'sellable_item',
                ])
                ->only([
                    'index',
                    'create',
                    'store',
                    'edit',
                    'update',
                ]);

            Route::patch(
                '/sellable-items/{sellable_item}/status',
                [SellableItemController::class, 'updateStatus']
            )->name('sellable-items.update-status');
            // Recipe Management
            Route::resource('recipes', RecipeController::class)
                ->only([
                    'index',
                    'create',
                    'store',
                    'edit',
                    'update',
                ]);

            Route::patch(
                '/recipes/{recipe}/status',
                [RecipeController::class, 'updateStatus']
            )->name('recipes.update-status');
            // Recipe Ingredient Management
            Route::resource(
                'recipes.ingredients',
                RecipeIngredientController::class
            )->only([
                'index',
                'store',
                'edit',
                'update',
                'destroy',
            ])->scoped();
            Route::resource(
                'modifier-groups',
                ModifierGroupController::class
            )
                ->parameters([
                    'modifier-groups' => 'modifier_group',
                ])
                ->only([
                    'index',
                    'create',
                    'store',
                    'edit',
                    'update',
                    'destroy',
                ]);
            Route::resource(
                'modifier-groups.options',
                ModifierOptionController::class
            )
                ->parameters([
                    'modifier-groups' => 'modifier_group',
                    'options' => 'modifier_option',
                ])
                ->only([
                    'index',
                    'store',
                    'edit',
                    'update',
                    'destroy',
                ])
                ->scoped();
            Route::resource(
                'modifier-options.ingredients',
                ModifierIngredientController::class
            )
                ->parameters([
                    'modifier-options' => 'modifier_option',
                    'ingredients' => 'modifier_ingredient',
                ])
                ->only([
                    'index',
                    'store',
                    'edit',
                    'update',
                    'destroy',
                ])
                ->scoped();
            Route::resource(
                'laundry-services',
                LaundryServiceController::class
            )
                ->parameters([
                    'laundry-services' => 'laundry_service',
                ])
                ->only([
                    'index',
                    'create',
                    'store',
                    'edit',
                    'update',
                ]);

            Route::patch(
                '/laundry-services/{laundry_service}/status',
                [LaundryServiceController::class, 'updateStatus']
            )->name('laundry-services.update-status');
            Route::resource(
                'laundry-services.consumables',
                ServiceConsumableController::class
            )
                ->parameters([
                    'laundry-services' => 'laundry_service',
                    'consumables' => 'service_consumable',
                ])
                ->only([
                    'index',
                    'store',
                    'edit',
                    'update',
                    'destroy',
                ]);
        });
        /*
        |--------------------------------------------------------------------------
        | Purchase Management
        |--------------------------------------------------------------------------
        */

        Route::prefix('purchases')
            ->name('purchases.')
            ->group(function () {

                // Supplier Management
                Route::resource('suppliers', SupplierController::class)
                    ->only([
                        'index',
                        'create',
                        'store',
                        'edit',
                        'update',
                    ]);
                Route::patch('/suppliers/{supplier}/status', [
                    SupplierController::class,
                    'updateStatus',
                ])->name('suppliers.update-status');

                // Purchase Management
                Route::get('/', [PurchaseController::class, 'index'])
                    ->name('index');

                Route::patch('/budgets/{area}', [
                    \App\Http\Controllers\AreaBudgetController::class,
                    'update',
                ])->whereIn('area', ['cafe', 'laundry'])->name('budgets.update');

                Route::get('/create', [PurchaseController::class, 'create'])
                    ->name('create');

                Route::post('/', [PurchaseController::class, 'store'])
                    ->name('store');

                Route::get('/{purchase}', [PurchaseController::class, 'show'])
                    ->whereNumber('purchase')
                    ->name('show');

                Route::get('/{purchase}/edit', [PurchaseController::class, 'edit'])
                    ->whereNumber('purchase')
                    ->name('edit');

                Route::put('/{purchase}', [PurchaseController::class, 'update'])
                    ->whereNumber('purchase')
                    ->name('update');
                Route::patch(
                    '/{purchase}/receive',
                    [PurchaseController::class, 'receive']
                )
                    ->whereNumber('purchase')
                    ->name('receive');
                Route::patch(
                    '/{purchase}/cancel',
                    [PurchaseController::class, 'cancel']
                )
                    ->whereNumber('purchase')
                    ->name('cancel');
            });
    });
});

require __DIR__ . '/auth.php';
