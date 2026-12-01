<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * The sellable_items table is filled by MenuSeeder.
 * Adding products here would put items on the Point of Sale
 * that are not on the printed menu.
 */
class SellableItemSeeder extends Seeder
{
    public function run(): void
    {
        // Nothing to add here. See MenuSeeder.
    }
}
