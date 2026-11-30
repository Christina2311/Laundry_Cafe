<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\SellableItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The printed menu of Junior's Laundry Cafe.
 *
 * Running it makes the Point of Sale match that menu: listed products get the
 * printed prices, and every other product is set to Inactive. Nothing is
 * deleted, so past orders stay intact. Prices edited in the system are
 * replaced, so update this file too when the printed menu changes.
 */
class MenuSeeder extends Seeder
{
    private const MILKTEA_ADD_ONS = ['Pearl' => 15, 'Nata' => 15, 'Crushed Oreo' => 15];

    private const MATCHA_ADD_ONS = ['Oat Milk' => 30];

    /** Records that are on the printed menu. */
    private array $menuItemIds = [];

    private array $itemIds = [];

    public function run(): void
    {
        DB::transaction(function () {
            $this->menuItemIds = [];
            $this->itemIds = [];

            $this->cafeMenu();
            $this->laundryMenu();
            $this->deactivateOthers();
        });
    }

    private function deactivateOthers(): void
    {
        $others = SellableItem::whereNotIn('item_id', $this->itemIds)->where('is_active', true);
        $names = (clone $others)->pluck('item_name');

        $others->update(['is_active' => false]);
        MenuItem::whereNotIn('menu_item_id', $this->menuItemIds)->update(['is_active' => false]);

        // The printed menu has no compulsory choices besides the drink itself.
        ModifierGroup::whereIn('item_id', $this->itemIds)->update(['is_required' => false]);

        if ($names->isNotEmpty()) {
            $this->command?->warn('Set to Inactive (not on the printed menu): ' . $names->implode(', '));
        }
    }

    private function cafeMenu(): void
    {
        // Coffee: [Hot, Iced]. Null means that choice is not on the menu.
        $coffee = [
            'Instant Coffee' => [25, null],
            'Green Tea' => [60, null],
            'Brewed Coffee' => [70, null],
            'Americano' => [80, 95],
            'Cafe Latte' => [90, 105],
            'Cappuccino' => [90, 105],
            'Spanish Latte' => [100, 115],
            'Biscoff Latte' => [null, 150],
        ];

        foreach ($coffee as $name => [$hot, $iced]) {
            $this->product($name, 'Coffee', ['Hot' => $hot, 'Iced' => $iced]);
        }

        $matcha = [
            'Uji Matcha' => 135,
            'Matcha Latte' => 145,
            'Strawberry Matcha' => 155,
            'Dirty Matcha' => 165,
        ];

        foreach ($matcha as $name => $price) {
            $this->product($name, 'Iced Matcha', ['' => $price], addOns: self::MATCHA_ADD_ONS);
        }

        foreach (['Brown Sugar', 'Dark Chocolate', 'Red Velvet', 'Strawberry'] as $flavor) {
            $this->product("{$flavor} Milk Latte", 'Milk Latte', ['' => 90]);
        }

        $frappe = [
            'Biscoff' => 160,
            'Dark Chocolate' => 100,
            'Matcha' => 100,
            'Cookies & Cream' => 100,
            'Strawberry' => 100,
        ];

        foreach ($frappe as $flavor => $price) {
            $this->product("{$flavor} Frappe", 'Frappe', ['' => $price]);
        }

        foreach (['Strawberry', 'Green Apple', 'Blue Lemonade'] as $flavor) {
            $this->product("{$flavor} Soda Pop", 'Soda Pop', ['' => 60], '16oz');
        }

        // Milktea: [Local, Taiwan], both 16oz.
        $milktea = [
            'Classic Pearl' => [null, 100],
            'Mango' => [55, null],
            'Wintermelon' => [55, null],
            'Okinawa' => [55, 100],
            'Taro' => [55, 100],
            'Chocolate' => [60, 100],
            'Cookies & Cream' => [60, 100],
            'Red Velvet' => [60, 100],
            'Matcha' => [60, 100],
            'Dark Chocolate' => [60, 100],
        ];

        foreach ($milktea as $flavor => [$local, $taiwan]) {
            $this->product(
                "{$flavor} Milktea",
                'Milktea',
                ['Local' => $local, 'Taiwan' => $taiwan],
                '16oz',
                self::MILKTEA_ADD_ONS
            );
        }

        // Add-ons sold from their own category on the Point of Sale.
        foreach ([...self::MILKTEA_ADD_ONS, ...self::MATCHA_ADD_ONS] as $name => $price) {
            $this->product($name, 'Add Ons', ['' => $price]);
        }

        foreach (['Fries' => 100, 'Chicken Burger' => 130, 'Beef Burger' => 125] as $name => $price) {
            $this->product($name, 'Food B1T1', ['' => $price], 'Buy 1 Take 1');
        }
    }

    /**
     * One product card. Each priced choice becomes a sellable item,
     * e.g. "Americano Hot" and "Americano Iced".
     */
    private function product(
        string $name,
        string $category,
        array $choices,
        ?string $description = null,
        array $addOns = []
    ): void {
        $menuItem = MenuItem::firstOrNew(['menu_item_name' => $name]);
        $menuItem->category = $category;
        $menuItem->description = $description ?? $menuItem->description;
        $menuItem->is_active = true;
        $menuItem->save();

        $this->menuItemIds[] = $menuItem->menu_item_id;

        foreach ($choices as $choice => $price) {
            if ($price === null) {
                continue;
            }

            $item = SellableItem::updateOrCreate(
                ['item_name' => trim("{$name} {$choice}"), 'item_type' => 'cafe'],
                [
                    'menu_item_id' => $menuItem->menu_item_id,
                    'current_price' => $price,
                    'counts_as_load' => false,
                    'counts_as_piece' => false,
                    'is_active' => true,
                ]
            );

            $this->itemIds[] = $item->item_id;

            if ($addOns === []) {
                continue;
            }

            $group = ModifierGroup::firstOrCreate(
                ['item_id' => $item->item_id, 'group_name' => 'Add Ons'],
                ['is_required' => false]
            );

            foreach ($addOns as $option => $additionalPrice) {
                ModifierOption::updateOrCreate(
                    ['modifier_group_id' => $group->modifier_group_id, 'option_name' => $option],
                    ['additional_price' => $additionalPrice]
                );
            }
        }
    }

    private function laundryMenu(): void
    {
        // [name, price, counts as load, counts as piece]
        $services = [
            ['Full Service - Regular', 185, true, false],
            ['Full Service - Bedsheet', 220, true, false],
            ['Full Service - Comforter Single', 185, false, true],
            ['Full Service - Comforter Double', 185, false, true],
            ['Full Service - Comforter Queen', 220, false, true],
            ['Full Service - Comforter King', 220, false, true],

            // A load is counted at the wash, so wash and dry is one load.
            ['Self Service - Wash', 65, true, false],
            ['Self Service - Dry', 65, false, false],
            ['Self Service - Bedsheet Wash', 70, true, false],
            ['Self Service - Bedsheet Dry', 85, false, false],

            ['Self Add On - Regular Dryer 10 Mins', 25, false, false],
            ['Self Add On - Regular Dryer 15 Mins', 30, false, false],
            ['Self Add On - Bedsheet Dryer 15 Mins', 30, false, false],
            ['Self Add On - Fold Per Load', 55, false, false],
            ['Self Add On - Super Wash Per Load', 40, false, false],

            ['Add On - Detergent', 12, false, false],
            ['Add On - Fabcon', 10, false, false],
            ['Add On - Bleach', 10, false, false],
        ];

        foreach ($services as [$name, $price, $load, $piece]) {
            $item = SellableItem::updateOrCreate(
                ['item_name' => $name, 'item_type' => 'laundry'],
                [
                    'menu_item_id' => null,
                    'current_price' => $price,
                    'counts_as_load' => $load,
                    'counts_as_piece' => $piece,
                    'is_active' => true,
                ]
            );

            $this->itemIds[] = $item->item_id;
        }
    }
}