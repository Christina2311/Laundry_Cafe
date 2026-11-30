<?php

namespace Database\Seeders;

use App\Models\InventoryItem;
use App\Models\SellableItem;
use App\Models\ServiceConsumable;
use Illuminate\Database\Seeder;

class ServiceConsumableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $detergent = InventoryItem::where('item_name', 'Detergent Powder')->firstOrFail();
        $softener = InventoryItem::where('item_name', 'Fabric Softener')->firstOrFail();
        $bag = InventoryItem::where('item_name', 'Laundry Bags')->firstOrFail();

        foreach ([
            'Regular Wash and Fold' => [[$detergent, 50], [$softener, 20], [$bag, 1]],
            'Express Wash and Fold' => [[$detergent, 60], [$softener, 20], [$bag, 1]],
            'Blanket Cleaning' => [[$detergent, 100], [$softener, 40], [$bag, 1]],
            'Comforter Cleaning' => [[$detergent, 150], [$softener, 60], [$bag, 1]],
        ] as $serviceName => $consumables) {
            $service = SellableItem::where('item_name', $serviceName)->firstOrFail();

            foreach ($consumables as [$inventoryItem, $quantity]) {
                ServiceConsumable::updateOrCreate(
                    ['item_id' => $service->item_id, 'inventory_item_id' => $inventoryItem->inventory_item_id],
                    ['quantity_required' => $quantity, 'unit_id' => $inventoryItem->base_unit_id]
                );
            }
        }
    }
}
