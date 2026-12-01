<?php

namespace Database\Seeders;

use App\Models\InventoryItem;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use Illuminate\Database\Seeder;

class RecipeIngredientSeeder extends Seeder
{
    public function run(): void
    {
        $formulas = self::formulas();

        foreach ($formulas as $productName => $ingredients) {
            $recipe = Recipe::where('recipe_name', $productName . RecipeSeeder::SUFFIX)->first();

            // Skip recipes that already have ingredients.
            if (!$recipe || RecipeIngredient::where('recipe_id', $recipe->recipe_id)->exists()) {
                continue;
            }

            foreach ($ingredients as $name => $quantity) {
                $item = InventoryItem::where('item_name', $name)->firstOrFail();

                // Quantities are written in the item's base unit.
                RecipeIngredient::create([
                    'recipe_id' => $recipe->recipe_id,
                    'inventory_item_id' => $item->inventory_item_id,
                    'quantity_required' => $quantity,
                    'unit_id' => $item->base_unit_id,
                ]);
            }

            $recipe->update(['is_active' => true]);
        }
    }

    /**
     * Product name => [inventory item => quantity in its base unit].
     * Made-up amounts for testing, not the shop's real recipes.
     */
    public static function formulas(): array
    {
        $hot = ['Hot Cup 12oz' => 1, 'Cup Lid' => 1];
        $cold = ['Cold Cup 16oz' => 1, 'Cup Lid' => 1, 'Drinking Straw' => 1];
        $recipes = [];

        // Coffee
        $recipes['Instant Coffee Hot'] = ['Instant Coffee Sachet' => 1] + $hot;
        $recipes['Green Tea Hot'] = ['Green Tea Bag' => 1] + $hot;
        $recipes['Brewed Coffee Hot'] = ['Coffee Beans' => 15] + $hot;

        $espresso = [
            'Americano' => ['Coffee Beans' => 18],
            'Cafe Latte' => ['Coffee Beans' => 18, 'Fresh Milk' => 180],
            'Cappuccino' => ['Coffee Beans' => 18, 'Fresh Milk' => 150],
            'Spanish Latte' => ['Coffee Beans' => 18, 'Fresh Milk' => 150, 'Condensed Milk' => 30],
        ];

        foreach ($espresso as $name => $base) {
            $recipes["{$name} Hot"] = $base + $hot;
            $recipes["{$name} Iced"] = $base + $cold;
        }

        $recipes['Biscoff Latte Iced'] = ['Coffee Beans' => 18, 'Fresh Milk' => 150, 'Biscoff Spread' => 30] + $cold;

        // Iced Matcha
        $recipes['Uji Matcha'] = ['Matcha Powder' => 4, 'Fresh Milk' => 150, 'Sugar Syrup' => 15] + $cold;
        $recipes['Matcha Latte'] = ['Matcha Powder' => 5, 'Fresh Milk' => 180, 'Sugar Syrup' => 20] + $cold;
        $recipes['Strawberry Matcha'] = ['Matcha Powder' => 4, 'Fresh Milk' => 150, 'Strawberry Syrup' => 30] + $cold;
        $recipes['Dirty Matcha'] = ['Matcha Powder' => 4, 'Fresh Milk' => 150, 'Coffee Beans' => 18] + $cold;

        // Milk Latte
        $milkLatte = [
            'Brown Sugar' => ['Brown Sugar Syrup' => 30],
            'Dark Chocolate' => ['Dark Chocolate Powder' => 25],
            'Red Velvet' => ['Red Velvet Powder' => 25],
            'Strawberry' => ['Strawberry Syrup' => 35],
        ];

        foreach ($milkLatte as $flavor => $base) {
            $recipes["{$flavor} Milk Latte"] = ['Fresh Milk' => 200] + $base + $cold;
        }

        // Frappe
        $frappe = [
            'Biscoff' => ['Biscoff Spread' => 35],
            'Dark Chocolate' => ['Dark Chocolate Powder' => 25],
            'Matcha' => ['Matcha Powder' => 6],
            'Cookies & Cream' => ['Crushed Oreo' => 25],
            'Strawberry' => ['Strawberry Syrup' => 35],
        ];

        foreach ($frappe as $flavor => $base) {
            $recipes["{$flavor} Frappe"] = ['Frappe Base Powder' => 30, 'Fresh Milk' => 120] + $base + $cold;
        }

        // Soda Pop
        foreach (['Strawberry', 'Green Apple', 'Blue Lemonade'] as $flavor) {
            $syrup = $flavor === 'Blue Lemonade' ? 'Blue Lemonade Syrup' : "{$flavor} Syrup";
            $recipes["{$flavor} Soda Pop"] = [$syrup => 40, 'Soda Water' => 250] + $cold;
        }

        // Milktea: [flavor item, Local amount, Taiwan amount]
        $milktea = [
            'Classic Pearl' => ['Tapioca Pearl', 40, 50],
            'Mango' => ['Mango Powder', 20, 30],
            'Wintermelon' => ['Wintermelon Syrup', 30, 40],
            'Okinawa' => ['Okinawa Powder', 20, 30],
            'Taro' => ['Taro Powder', 20, 30],
            'Chocolate' => ['Chocolate Powder', 20, 30],
            'Cookies & Cream' => ['Crushed Oreo', 20, 30],
            'Red Velvet' => ['Red Velvet Powder', 20, 30],
            'Matcha' => ['Matcha Powder', 4, 6],
            'Dark Chocolate' => ['Dark Chocolate Powder', 20, 30],
        ];

        foreach ($milktea as $flavor => [$item, $local, $taiwan]) {
            $recipes["{$flavor} Milktea Local"] =
                ['Black Tea Leaves' => 5, 'Milktea Creamer' => 25, 'Sugar Syrup' => 20, $item => $local] + $cold;
            $recipes["{$flavor} Milktea Taiwan"] =
                ['Black Tea Leaves' => 8, 'Milktea Creamer' => 35, 'Sugar Syrup' => 25, $item => $taiwan] + $cold;
        }

        // Add-ons sold on their own
        $recipes['Pearl'] = ['Tapioca Pearl' => 40];
        $recipes['Nata'] = ['Nata de Coco' => 40];
        $recipes['Crushed Oreo'] = ['Crushed Oreo' => 15];
        $recipes['Oat Milk'] = ['Oat Milk' => 60];

        // Food (Buy 1 Take 1, so two servings)
        $recipes['Fries'] = ['Frozen Fries' => 300, 'Cooking Oil' => 50, 'Food Box' => 2];
        $recipes['Chicken Burger'] = ['Burger Bun' => 2, 'Chicken Patty' => 2, 'Burger Dressing' => 30, 'Food Box' => 2];
        $recipes['Beef Burger'] = ['Burger Bun' => 2, 'Beef Patty' => 2, 'Cheese Slice' => 2, 'Burger Dressing' => 30, 'Food Box' => 2];

        return $recipes;
    }
}
