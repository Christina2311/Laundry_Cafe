<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            MeasurementUnitSeeder::class,
            InventoryCategorySeeder::class,
            ExpenseCategorySeeder::class,
            SupplierSeeder::class,
            InventoryItemSeeder::class,
            MenuItemSeeder::class,
            SellableItemSeeder::class,
            RecipeSeeder::class,
            RecipeIngredientSeeder::class,
            ServiceConsumableSeeder::class,
            DiscountSeeder::class,
            OpeningStockSeeder::class,
        ]);
    }
}
