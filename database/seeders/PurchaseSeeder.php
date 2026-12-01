<?php

namespace Database\Seeders;

use App\Models\Purchase;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class PurchaseSeeder extends Seeder
{
    /**
     * key => [days ago, source type, supplier key or source name, final status]
     * StockMovementSeeder applies the final status.
     */
    public const PURCHASES = [
        'coffee' => [30, 'supplier', 'coffee', 'received'],
        'beverage' => [29, 'supplier', 'beverage', 'received'],
        'food' => [28, 'supplier', 'food', 'received'],
        'laundry' => [27, 'supplier', 'laundry', 'received'],
        'packaging' => [26, 'supplier', 'packaging', 'received'],
        'cleaning' => [20, 'store', 'Sample Grocery Store', 'received'],
        'restock' => [7, 'supplier', 'beverage', 'received'],
        'wrong' => [5, 'other', 'Sample Online Seller', 'cancelled'],
        'incoming' => [1, 'supplier', 'packaging', 'pending'],
    ];

    public function run(): void
    {
        if (Purchase::exists()) {
            $this->command?->warn('Sample purchases skipped: purchases already exist.');

            return;
        }

        $owner = self::owner();

        foreach (self::PURCHASES as [$daysAgo, $sourceType, $source, $status]) {
            $supplier = $sourceType === 'supplier'
                ? Supplier::where('supplier_name', SupplierSeeder::SUPPLIERS[$source][0])->firstOrFail()
                : null;

            Purchase::create([
                'supplier_id' => $supplier?->supplier_id,
                'recorded_by' => $owner->id,
                'source_type' => $sourceType,
                'source_name' => $supplier ? null : $source,
                'purchase_date' => self::date($daysAgo),
                'purchase_status' => 'pending',
                'total_amount' => '0.00',
            ]);
        }
    }

    /** The sample purchase for one key, if it exists. */
    public static function find(string $key): ?Purchase
    {
        [$daysAgo, $sourceType] = self::PURCHASES[$key];

        return Purchase::where('purchase_date', self::date($daysAgo))
            ->where('source_type', $sourceType)
            ->first();
    }

    public static function owner(): User
    {
        $role = Role::where('role_name', 'Owner')->firstOrFail();

        return User::where('role_id', $role->role_id)
            ->where('is_active', true)
            ->orderBy('id')
            ->firstOrFail();
    }

    private static function date(int $daysAgo): Carbon
    {
        // Midnight to 6 AM is before the shop's sample orders of the same day.
        return Carbon::today()->subDays($daysAgo)->setTime(6, 0);
    }
}
