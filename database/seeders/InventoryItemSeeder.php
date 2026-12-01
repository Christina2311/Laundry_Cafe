<?php

namespace Database\Seeders;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use Illuminate\Database\Seeder;

/**
 * Sample inventory items for testing. Check the units and reorder levels
 * against the shop's real ones before real use.
 */
class InventoryItemSeeder extends Seeder
{
    /** [item name, base unit, reorder level] per inventory category. */
    private const ITEMS = [
        'Coffee Ingredients' => [
            ['Coffee Beans', 'g', 500],
            ['Instant Coffee Sachet', 'sachet', 20],
        ],
        'Beverage Ingredients' => [
            ['Fresh Milk', 'mL', 5000],
            ['Oat Milk', 'mL', 1000],
            ['Condensed Milk', 'mL', 500],
            ['Matcha Powder', 'g', 150],
            ['Green Tea Bag', 'pcs', 20],
            ['Black Tea Leaves', 'g', 200],
            ['Milktea Creamer', 'g', 500],
            ['Sugar Syrup', 'mL', 500],
            ['Brown Sugar Syrup', 'mL', 300],
            ['Chocolate Powder', 'g', 200],
            ['Dark Chocolate Powder', 'g', 200],
            ['Red Velvet Powder', 'g', 200],
            ['Taro Powder', 'g', 200],
            ['Okinawa Powder', 'g', 200],
            ['Mango Powder', 'g', 200],
            ['Wintermelon Syrup', 'mL', 300],
            ['Strawberry Syrup', 'mL', 300],
            ['Green Apple Syrup', 'mL', 300],
            ['Blue Lemonade Syrup', 'mL', 300],
            ['Soda Water', 'mL', 3000],
            ['Biscoff Spread', 'g', 500],
            ['Frappe Base Powder', 'g', 300],
            ['Tapioca Pearl', 'g', 500],
            ['Nata de Coco', 'g', 300],
            ['Crushed Oreo', 'g', 200],
        ],
        'Food Ingredients' => [
            ['Frozen Fries', 'g', 2000],
            ['Burger Bun', 'pcs', 12],
            ['Chicken Patty', 'pcs', 10],
            ['Beef Patty', 'pcs', 10],
            ['Cheese Slice', 'pcs', 10],
            ['Burger Dressing', 'mL', 300],
            ['Cooking Oil', 'mL', 1000],
        ],
        'Cafe Packaging' => [
            ['Hot Cup 12oz', 'pcs', 50],
            ['Cold Cup 16oz', 'pcs', 100],
            ['Cup Lid', 'pcs', 100],
            ['Drinking Straw', 'pcs', 100],
            ['Food Box', 'pcs', 30],
        ],
        'Laundry Supplies' => [
            ['Detergent Sachet', 'sachet', 40],
            ['Fabric Conditioner Sachet', 'sachet', 40],
            ['Bleach', 'mL', 500],
            ['Fabric Spray', 'mL', 300],
        ],
        'Laundry Packaging' => [
            ['Laundry Plastic Bag', 'pcs', 30],
        ],
        'Cleaning Supplies' => [
            ['Dishwashing Liquid', 'mL', 500],
            ['Floor Disinfectant', 'mL', 1000],
            ['Glass Cleaner', 'mL', 300],
        ],
        'Other Supplies' => [
            ['Tissue Napkin', 'pcs', 100],
            ['Receipt Paper Roll', 'roll', 5],
        ],
    ];

    public function run(): void
    {
        $units = MeasurementUnit::pluck('unit_id', 'abbreviation');

        foreach (self::ITEMS as $categoryName => $items) {
            $category = InventoryCategory::where('category_name', $categoryName)->firstOrFail();

            foreach ($items as [$name, $unit, $reorderLevel]) {
                // Stock starts at zero: it only comes in through received purchases.
                InventoryItem::firstOrCreate(
                    ['item_name' => $name],
                    [
                        'category_id' => $category->category_id,
                        'base_unit_id' => $units[$unit],
                        'reorder_level' => $reorderLevel,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
