<?php

namespace Database\Seeders;

use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use App\Models\UnitConversion;
use Illuminate\Database\Seeder;

/**
 * Sample pack sizes for testing. Check them against the real products.
 */
class UnitConversionSeeder extends Seeder
{
    /** item name => [buying unit, how many base units are in one] */
    private const CONVERSIONS = [
        'Coffee Beans' => ['kg', '1000'],
        'Fresh Milk' => ['L', '1000'],
        'Oat Milk' => ['L', '1000'],
        'Condensed Milk' => ['L', '1000'],
        'Matcha Powder' => ['kg', '1000'],
        'Green Tea Bag' => ['box', '25'],
        'Instant Coffee Sachet' => ['pack', '30'],
        'Black Tea Leaves' => ['kg', '1000'],
        'Milktea Creamer' => ['kg', '1000'],
        'Sugar Syrup' => ['L', '1000'],
        'Brown Sugar Syrup' => ['btl', '750'],
        'Chocolate Powder' => ['kg', '1000'],
        'Dark Chocolate Powder' => ['kg', '1000'],
        'Red Velvet Powder' => ['kg', '1000'],
        'Taro Powder' => ['kg', '1000'],
        'Okinawa Powder' => ['kg', '1000'],
        'Mango Powder' => ['kg', '1000'],
        'Wintermelon Syrup' => ['btl', '750'],
        'Strawberry Syrup' => ['btl', '750'],
        'Green Apple Syrup' => ['btl', '750'],
        'Blue Lemonade Syrup' => ['btl', '750'],
        'Soda Water' => ['L', '1000'],
        'Biscoff Spread' => ['kg', '1000'],
        'Frappe Base Powder' => ['kg', '1000'],
        'Tapioca Pearl' => ['kg', '1000'],
        'Nata de Coco' => ['kg', '1000'],
        'Crushed Oreo' => ['kg', '1000'],
        'Frozen Fries' => ['kg', '1000'],
        'Burger Bun' => ['pack', '6'],
        'Chicken Patty' => ['pack', '10'],
        'Beef Patty' => ['pack', '10'],
        'Cheese Slice' => ['pack', '10'],
        'Burger Dressing' => ['L', '1000'],
        'Cooking Oil' => ['L', '1000'],
        'Hot Cup 12oz' => ['pack', '50'],
        'Cold Cup 16oz' => ['pack', '50'],
        'Cup Lid' => ['pack', '100'],
        'Drinking Straw' => ['pack', '100'],
        'Food Box' => ['pack', '50'],
        'Detergent Sachet' => ['box', '72'],
        'Fabric Conditioner Sachet' => ['box', '72'],
        'Bleach' => ['gal', '3785'],
        'Fabric Spray' => ['L', '1000'],
        'Laundry Plastic Bag' => ['roll', '100'],
        'Dishwashing Liquid' => ['gal', '3785'],
        'Floor Disinfectant' => ['gal', '3785'],
        'Glass Cleaner' => ['btl', '500'],
        'Tissue Napkin' => ['pack', '100'],
    ];

    public function run(): void
    {
        $units = MeasurementUnit::pluck('unit_id', 'abbreviation');

        foreach (self::CONVERSIONS as $itemName => [$unit, $factor]) {
            $item = InventoryItem::where('item_name', $itemName)->first();

            if (!$item || (int) $item->base_unit_id === (int) $units[$unit]) {
                continue;
            }

            UnitConversion::firstOrCreate(
                [
                    'inventory_item_id' => $item->inventory_item_id,
                    'from_unit_id' => $units[$unit],
                    'to_unit_id' => $item->base_unit_id,
                ],
                ['conversion_factor' => $factor]
            );
        }
    }
}
