<?php

namespace Database\Seeders;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use Illuminate\Database\Seeder;

class InventoryItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $items = [
            ['Coffee Ingredients', 'g', 'Coffee Beans', 2000],
            ['Beverage Ingredients', 'mL', 'Fresh Milk', 3000],
            ['Beverage Ingredients', 'mL', 'Oat Milk', 1000],
            ['Beverage Ingredients', 'mL', 'Vanilla Syrup', 500],
            ['Beverage Ingredients', 'g', 'Chocolate Powder', 500],
            ['Beverage Ingredients', 'g', 'Matcha Powder', 300],
            ['Food Ingredients', 'pcs', 'Croissant', 10],
            ['Food Ingredients', 'pcs', 'Chocolate Chip Cookie', 12],
            ['Laundry Supplies', 'g', 'Detergent Powder', 2000],
            ['Laundry Supplies', 'mL', 'Fabric Softener', 1000],
            ['Laundry Supplies', 'mL', 'Stain Remover', 500],
            ['Cafe Packaging', 'pcs', 'Plastic Cups', 50],
            ['Cafe Packaging', 'pcs', 'Cup Lids', 50],
            ['Cafe Packaging', 'pcs', 'Paper Straws', 50],
            ['Laundry Packaging', 'pcs', 'Laundry Bags', 20],
            ['Cleaning Supplies', 'mL', 'Surface Sanitizer', 500],
        ];

        foreach ($items as [$categoryName, $unitAbbreviation, $name, $reorderLevel]) {
            $category = InventoryCategory::where('category_name', $categoryName)->firstOrFail();
            $unit = MeasurementUnit::where('abbreviation', $unitAbbreviation)->firstOrFail();

            InventoryItem::firstOrCreate(
                ['item_name' => $name],
                [
                    'category_id' => $category->category_id,
                    'base_unit_id' => $unit->unit_id,
                    'current_stock' => 0,
                    'reorder_level' => $reorderLevel,
                    'is_active' => true,
                ]
            );
        }
    }
}
