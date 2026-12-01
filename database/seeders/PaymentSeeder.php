<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * The payments table is filled by OrderSeeder.
 * Each order has exactly one payment, saved by the Point of
 * Sale checkout.
 */
class PaymentSeeder extends Seeder
{
    public function run(): void
    {
        // Nothing to add here. See OrderSeeder.
    }
}
