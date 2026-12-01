<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    /** Made-up suppliers for testing. Replace with the real ones. */
    public const SUPPLIERS = [
        'coffee' => ['Sample Coffee Trading', '0900 000 0001', 'Sample Address 1'],
        'beverage' => ['Sample Beverage Supply', '0900 000 0002', 'Sample Address 2'],
        'food' => ['Sample Frozen Foods', '0900 000 0003', 'Sample Address 3'],
        'laundry' => ['Sample Laundry Depot', '0900 000 0004', 'Sample Address 4'],
        'packaging' => ['Sample Packaging Center', '0900 000 0005', 'Sample Address 5'],
    ];

    public function run(): void
    {
        foreach (self::SUPPLIERS as [$name, $contact, $address]) {
            Supplier::firstOrCreate(
                ['supplier_name' => $name],
                ['contact_number' => $contact, 'address' => $address]
            );
        }
    }
}
