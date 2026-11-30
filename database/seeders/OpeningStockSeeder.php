<?php

namespace Database\Seeders;

use App\Models\InventoryItem;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OpeningStockSeeder extends Seeder
{
    private const MARKER = 'DEMO-OPENING-STOCK-V1';

    public function run(): void
    {
        DB::transaction(function (): void {
            if (Purchase::where('source_name', self::MARKER)->exists()) {
                return;
            }

            $owner = User::whereHas('role', fn ($query) => $query->where('role_name', 'Owner'))
                ->where('is_active', true)
                ->firstOrFail();

            $purchase = Purchase::create([
                'supplier_id' => null,
                'recorded_by' => $owner->id,
                'source_type' => 'store',
                'source_name' => self::MARKER,
                'purchase_date' => now(),
                'purchase_status' => 'received',
                'total_amount' => '0.00',
            ]);

            $quantities = [
                'Coffee Beans' => ['5000', '0.50'],
                'Fresh Milk' => ['12000', '0.12'],
                'Oat Milk' => ['4000', '0.18'],
                'Vanilla Syrup' => ['2000', '0.20'],
                'Chocolate Powder' => ['2000', '0.15'],
                'Matcha Powder' => ['1000', '0.65'],
                'Croissant' => ['40', '45.00'],
                'Chocolate Chip Cookie' => ['60', '25.00'],
                'Detergent Powder' => ['10000', '0.08'],
                'Fabric Softener' => ['5000', '0.10'],
                'Stain Remover' => ['2000', '0.15'],
                'Plastic Cups' => ['300', '2.00'],
                'Cup Lids' => ['300', '1.00'],
                'Paper Straws' => ['300', '0.50'],
                'Laundry Bags' => ['100', '2.00'],
                'Surface Sanitizer' => ['2000', '0.10'],
            ];

            $totalCents = 0;
            $details = [];
            foreach ($quantities as $name => [$quantity, $unitCost]) {
                $item = InventoryItem::where('item_name', $name)->firstOrFail();
                $lineCents = (int) round((float) $quantity * (float) $unitCost * 100);
                $totalCents += $lineCents;
                $detail = PurchaseDetail::create([
                    'purchase_id' => $purchase->purchase_id,
                    'inventory_item_id' => $item->inventory_item_id,
                    'quantity_purchased' => $quantity,
                    'purchase_unit_id' => $item->base_unit_id,
                    'conversion_factor' => '1.00000000',
                    'base_quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'line_total' => number_format($lineCents / 100, 2, '.', ''),
                ]);
                $details[] = [$item, $detail, $quantity];
            }

            $purchase->update(['total_amount' => number_format($totalCents / 100, 2, '.', '')]);

            $inventory = app(InventoryService::class);
            foreach ($details as [$item, $detail, $quantity]) {
                $inventory->stockIn(
                    $item->inventory_item_id,
                    $quantity,
                    $owner->id,
                    'purchase',
                    ['purchase_detail_id' => $detail->purchase_detail_id],
                    'Demo opening stock'
                );
            }
        });
    }
}
