<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\SellableItem;
use Illuminate\Database\Seeder;

class SellableItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $prices = [
            'Americano' => 90, 'Latte' => 120, 'Cappuccino' => 120,
            'Mocha' => 135, 'Spanish Latte' => 140, 'Matcha Latte' => 135,
            'Chocolate Milk' => 120, 'Iced Tea' => 80,
            'Butter Croissant' => 95, 'Chocolate Chip Cookie' => 65,
        ];

        foreach ($prices as $name => $price) {
            $menuItem = MenuItem::where('menu_item_name', $name)->firstOrFail();
            SellableItem::firstOrCreate(
                ['item_name' => $name],
                [
                    'menu_item_id' => $menuItem->menu_item_id,
                    'item_type' => 'cafe',
                    'current_price' => number_format($price, 2, '.', ''),
                    'counts_as_load' => false,
                    'counts_as_piece' => false,
                    'is_active' => true,
                ]
            );
        }

        foreach ([
            ['Regular Wash and Fold', 150, true, false],
            ['Express Wash and Fold', 220, true, false],
            ['Blanket Cleaning', 250, false, true],
            ['Comforter Cleaning', 350, false, true],
        ] as [$name, $price, $isLoad, $isPiece]) {
            SellableItem::firstOrCreate(
                ['item_name' => $name],
                [
                    'menu_item_id' => null,
                    'item_type' => 'laundry',
                    'current_price' => number_format($price, 2, '.', ''),
                    'counts_as_load' => $isLoad,
                    'counts_as_piece' => $isPiece,
                    'is_active' => true,
                ]
            );
        }
    }
}
