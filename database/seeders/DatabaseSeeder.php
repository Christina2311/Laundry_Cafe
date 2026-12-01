<?php

namespace Database\Seeders;

use App\Models\SellableItem;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Records the system needs.
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            MeasurementUnitSeeder::class,
            InventoryCategorySeeder::class,
            ExpenseCategorySeeder::class,
            DiscountSeeder::class,
        ]);

        // Only on an empty menu, so seeding again never undoes price changes.
        // To re-apply the printed menu: php artisan db:seed --class=MenuSeeder
        if (!SellableItem::exists()) {
            $this->call(MenuSeeder::class);
        }

        // Made-up data for testing and demos, never on the live system.
        if (!app()->environment('local', 'testing')) {
            return;
        }

        // The order matters: each seeder uses the records of the ones above it.
        $this->call([
            SupplierSeeder::class,
            InventoryItemSeeder::class,
            UnitConversionSeeder::class,
            RecipeSeeder::class,
            RecipeIngredientSeeder::class,
            ModifierOptionIngredientSeeder::class,
            ServiceConsumableSeeder::class,
            PurchaseSeeder::class,
            PurchaseDetailSeeder::class,
            StockMovementSeeder::class,
            OrderSeeder::class,
            LaundryStatusHistorySeeder::class,
            RefundSeeder::class,
            ExpenseSeeder::class,
        ]);
    }
}
