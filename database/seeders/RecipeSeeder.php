<?php

namespace Database\Seeders;

use App\Models\Recipe;
use App\Models\SellableItem;
use Illuminate\Database\Seeder;

class RecipeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $names = [
            'Americano', 'Latte', 'Cappuccino', 'Mocha', 'Spanish Latte',
            'Matcha Latte', 'Chocolate Milk', 'Butter Croissant', 'Chocolate Chip Cookie',
        ];

        foreach ($names as $name) {
            $item = SellableItem::where('item_name', $name)->firstOrFail();
            Recipe::firstOrCreate(
                ['item_id' => $item->item_id],
                ['recipe_name' => $name . ' Standard Recipe', 'is_active' => true]
            );
        }
    }
}
