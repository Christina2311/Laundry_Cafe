<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * The order_details table is filled by OrderSeeder.
 * They are saved by the Point of Sale checkout, so the
 * prices and totals always match their order.
 */
class OrderDetailSeeder extends Seeder
{
    public function run(): void
    {
        // Nothing to add here. See OrderSeeder.
    }
}
