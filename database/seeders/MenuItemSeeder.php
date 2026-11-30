<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $items = [
            ['Americano', 'Coffee', 'Espresso with hot or iced water.'],
            ['Latte', 'Coffee', 'Espresso with steamed milk.'],
            ['Cappuccino', 'Coffee', 'Espresso with steamed milk foam.'],
            ['Mocha', 'Coffee', 'Espresso, chocolate, and milk.'],
            ['Spanish Latte', 'Coffee', 'Espresso with sweetened milk.'],
            ['Matcha Latte', 'Non-Coffee', 'Matcha with milk.'],
            ['Chocolate Milk', 'Non-Coffee', 'Chocolate blended with milk.'],
            ['Iced Tea', 'Non-Coffee', 'Chilled brewed tea.'],
            ['Butter Croissant', 'Pastry', 'Flaky butter pastry.'],
            ['Chocolate Chip Cookie', 'Pastry', 'Baked cookie with chocolate chips.'],
        ];

        foreach ($items as [$name, $category, $description]) {
            MenuItem::firstOrCreate(
                ['menu_item_name' => $name],
                ['category' => $category, 'description' => $description, 'is_active' => true]
            );
        }
    }
}
