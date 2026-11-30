<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            ['Northstar Coffee Supply', '+63 917 555 0101', 'Quezon City'],
            ['Fresh Dairy Trading', '+63 917 555 0102', 'Makati City'],
            ['CleanWave Laundry Supplies', '+63 917 555 0103', 'Pasig City'],
            ['Everyday Packaging Co.', '+63 917 555 0104', 'Manila'],
        ] as [$name, $phone, $address]) {
            Supplier::firstOrCreate(
                ['supplier_name' => $name],
                ['contact_number' => $phone, 'address' => $address]
            );
        }
    }
}
