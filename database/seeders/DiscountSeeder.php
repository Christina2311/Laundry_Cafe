<?php

namespace Database\Seeders;

use App\Models\Discount;
use Illuminate\Database\Seeder;

class DiscountSeeder extends Seeder
{
    public function run(): void
    {
        // Existing discounts with the same name are left unchanged.
        foreach (['Senior' => '20.00', 'PWD' => '20.00'] as $name => $percentage) {
            Discount::firstOrCreate(
                ['discount_name' => $name],
                ['discount_percentage' => $percentage, 'is_active' => true]
            );
        }
    }
}
