<?php

namespace Database\Seeders;

use App\Models\Recipe;
use App\Models\SellableItem;
use Illuminate\Database\Seeder;

class RecipeSeeder extends Seeder
{
    public const SUFFIX = ' (Sample Recipe)';

    public function run(): void
    {
        $products = SellableItem::where('item_type', 'cafe')
            ->whereIn('item_name', array_keys(RecipeIngredientSeeder::formulas()))
            ->get();

        foreach ($products as $product) {
            // A product that already has a recipe is left alone.
            if (Recipe::where('item_id', $product->item_id)->exists()) {
                continue;
            }

            // Inactive until RecipeIngredientSeeder adds its ingredients.
            Recipe::create([
                'item_id' => $product->item_id,
                'recipe_name' => $product->item_name . self::SUFFIX,
                'is_active' => false,
            ]);
        }
    }
}
