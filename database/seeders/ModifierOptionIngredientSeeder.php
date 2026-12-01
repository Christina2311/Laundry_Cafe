<?php

namespace Database\Seeders;

use App\Models\InventoryItem;
use App\Models\ModifierOption;
use App\Models\ModifierOptionIngredient;
use Illuminate\Database\Seeder;

class ModifierOptionIngredientSeeder extends Seeder
{
    /** Add-on name => [inventory item, quantity in its base unit] */
    private const ADD_ONS = [
        'Pearl' => ['Tapioca Pearl', 40],
        'Nata' => ['Nata de Coco', 40],
        'Crushed Oreo' => ['Crushed Oreo', 15],
        'Oat Milk' => ['Oat Milk', 60],
    ];

    public function run(): void
    {
        foreach (self::ADD_ONS as $optionName => [$itemName, $quantity]) {
            $item = InventoryItem::where('item_name', $itemName)->firstOrFail();

            // The same add-on exists once for every drink that offers it.
            foreach (ModifierOption::where('option_name', $optionName)->get() as $option) {
                if (ModifierOptionIngredient::where('modifier_option_id', $option->modifier_option_id)->exists()) {
                    continue;
                }

                ModifierOptionIngredient::create([
                    'modifier_option_id' => $option->modifier_option_id,
                    'inventory_item_id' => $item->inventory_item_id,
                    'quantity_required' => $quantity,
                    'unit_id' => $item->base_unit_id,
                ]);
            }
        }
    }
}
