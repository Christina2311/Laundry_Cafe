<?php

namespace Database\Seeders;

use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use Illuminate\Database\Seeder;

class RecipeIngredientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $coffee = InventoryItem::where('item_name', 'Coffee Beans')->firstOrFail();
        $milk = InventoryItem::where('item_name', 'Fresh Milk')->firstOrFail();
        $oatMilk = InventoryItem::where('item_name', 'Oat Milk')->firstOrFail();
        $vanilla = InventoryItem::where('item_name', 'Vanilla Syrup')->firstOrFail();
        $chocolate = InventoryItem::where('item_name', 'Chocolate Powder')->firstOrFail();
        $matcha = InventoryItem::where('item_name', 'Matcha Powder')->firstOrFail();
        $cup = InventoryItem::where('item_name', 'Plastic Cups')->firstOrFail();
        $lid = InventoryItem::where('item_name', 'Cup Lids')->firstOrFail();
        $croissant = InventoryItem::where('item_name', 'Croissant')->firstOrFail();
        $cookie = InventoryItem::where('item_name', 'Chocolate Chip Cookie')->firstOrFail();

        $recipes = [
            'Americano' => [[$coffee, 18], [$cup, 1], [$lid, 1]],
            'Latte' => [[$coffee, 18], [$milk, 180], [$cup, 1], [$lid, 1]],
            'Cappuccino' => [[$coffee, 18], [$milk, 150], [$cup, 1], [$lid, 1]],
            'Mocha' => [[$coffee, 18], [$milk, 160], [$chocolate, 15], [$cup, 1], [$lid, 1]],
            'Spanish Latte' => [[$coffee, 18], [$milk, 160], [$vanilla, 20], [$cup, 1], [$lid, 1]],
            'Matcha Latte' => [[$matcha, 12], [$milk, 180], [$cup, 1], [$lid, 1]],
            'Chocolate Milk' => [[$chocolate, 20], [$milk, 200], [$cup, 1], [$lid, 1]],
            'Butter Croissant' => [[$croissant, 1]],
            'Chocolate Chip Cookie' => [[$cookie, 1]],
        ];

        foreach ($recipes as $name => $ingredients) {
            $item = \App\Models\SellableItem::where('item_name', $name)->firstOrFail();
            $recipe = Recipe::where('item_id', $item->item_id)->firstOrFail();

            foreach ($ingredients as [$inventoryItem, $quantity]) {
                RecipeIngredient::updateOrCreate(
                    ['recipe_id' => $recipe->recipe_id, 'inventory_item_id' => $inventoryItem->inventory_item_id],
                    [
                        'quantity_required' => $quantity,
                        'unit_id' => $inventoryItem->base_unit_id,
                    ]
                );
            }
        }
    }
}
