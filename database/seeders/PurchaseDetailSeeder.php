<?php

namespace Database\Seeders;

use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use App\Models\PurchaseDetail;
use App\Services\PurchaseCalculationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PurchaseDetailSeeder extends Seeder
{
    /** purchase key => [item, quantity, buying unit, cost per buying unit] */
    private const LINES = [
        'coffee' => [
            ['Coffee Beans', '5', 'kg', '650.00'],
            ['Instant Coffee Sachet', '3', 'pack', '210.00'],
            ['Green Tea Bag', '3', 'box', '150.00'],
        ],
        'beverage' => [
            ['Fresh Milk', '30', 'L', '95.00'],
            ['Oat Milk', '5', 'L', '180.00'],
            ['Condensed Milk', '4', 'L', '160.00'],
            ['Matcha Powder', '1', 'kg', '1400.00'],
            ['Black Tea Leaves', '2', 'kg', '380.00'],
            ['Milktea Creamer', '5', 'kg', '220.00'],
            ['Sugar Syrup', '5', 'L', '90.00'],
            ['Brown Sugar Syrup', '3', 'btl', '160.00'],
            ['Chocolate Powder', '1', 'kg', '320.00'],
            ['Dark Chocolate Powder', '2', 'kg', '360.00'],
            ['Red Velvet Powder', '2', 'kg', '340.00'],
            ['Taro Powder', '1', 'kg', '330.00'],
            ['Okinawa Powder', '1', 'kg', '330.00'],
            ['Mango Powder', '1', 'kg', '300.00'],
            ['Wintermelon Syrup', '3', 'btl', '180.00'],
            ['Strawberry Syrup', '5', 'btl', '180.00'],
            ['Green Apple Syrup', '2', 'btl', '180.00'],
            ['Blue Lemonade Syrup', '2', 'btl', '180.00'],
            ['Soda Water', '20', 'L', '45.00'],
            ['Biscoff Spread', '2', 'kg', '550.00'],
            ['Frappe Base Powder', '2', 'kg', '300.00'],
            ['Tapioca Pearl', '5', 'kg', '120.00'],
            ['Nata de Coco', '3', 'kg', '110.00'],
            ['Crushed Oreo', '2', 'kg', '250.00'],
        ],
        'food' => [
            ['Frozen Fries', '15', 'kg', '180.00'],
            ['Burger Bun', '12', 'pack', '60.00'],
            ['Chicken Patty', '5', 'pack', '220.00'],
            ['Beef Patty', '5', 'pack', '250.00'],
            ['Cheese Slice', '5', 'pack', '90.00'],
            ['Burger Dressing', '3', 'L', '170.00'],
            ['Cooking Oil', '8', 'L', '95.00'],
        ],
        'laundry' => [
            ['Detergent Sachet', '3', 'box', '576.00'],
            ['Fabric Conditioner Sachet', '3', 'box', '432.00'],
            ['Bleach', '2', 'gal', '190.00'],
            ['Fabric Spray', '3', 'L', '150.00'],
            ['Laundry Plastic Bag', '3', 'roll', '250.00'],
        ],
        'packaging' => [
            ['Hot Cup 12oz', '4', 'pack', '110.00'],
            ['Cold Cup 16oz', '12', 'pack', '130.00'],
            ['Cup Lid', '10', 'pack', '80.00'],
            ['Drinking Straw', '8', 'pack', '35.00'],
            ['Food Box', '3', 'pack', '175.00'],
            ['Tissue Napkin', '5', 'pack', '30.00'],
            ['Receipt Paper Roll', '20', 'roll', '28.00'],
        ],
        'cleaning' => [
            ['Dishwashing Liquid', '1', 'gal', '210.00'],
            ['Floor Disinfectant', '800', 'mL', '0.20'],
        ],
        'restock' => [
            ['Fresh Milk', '10', 'L', '95.00'],
            ['Tapioca Pearl', '2', 'kg', '120.00'],
            ['Condensed Milk', '1', 'L', '160.00'],
        ],
        'wrong' => [
            ['Taro Powder', '1', 'kg', '330.00'],
        ],
        'incoming' => [
            ['Cold Cup 16oz', '10', 'pack', '130.00'],
            ['Cup Lid', '5', 'pack', '80.00'],
        ],
    ];

    public function run(): void
    {
        $calculator = app(PurchaseCalculationService::class);
        $units = MeasurementUnit::pluck('unit_id', 'abbreviation');

        DB::transaction(function () use ($calculator, $units) {
            foreach (self::LINES as $key => $lines) {
                $purchase = PurchaseSeeder::find($key);

                if (
                    !$purchase
                    || $purchase->purchase_status !== 'pending'
                    || PurchaseDetail::where('purchase_id', $purchase->purchase_id)->exists()
                ) {
                    continue;
                }

                $items = [];

                foreach ($lines as [$name, $quantity, $unit, $unitCost]) {
                    $items[] = [
                        'inventory_item_id' => InventoryItem::where('item_name', $name)->firstOrFail()->inventory_item_id,
                        'quantity_purchased' => $quantity,
                        'purchase_unit_id' => $units[$unit],
                        'unit_cost' => $unitCost,
                    ];
                }

                // Same conversion and totals as the New Purchase form.
                $calculation = $calculator->calculate($items);

                foreach ($calculation['details'] as $detail) {
                    PurchaseDetail::create(['purchase_id' => $purchase->purchase_id] + $detail);
                }

                $purchase->update(['total_amount' => $calculation['total_amount']]);
            }
        });
    }
}
