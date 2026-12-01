<?php

namespace Database\Seeders;

use App\Models\InventoryItem;
use App\Models\SellableItem;
use App\Models\ServiceConsumable;
use Illuminate\Database\Seeder;

class ServiceConsumableSeeder extends Seeder
{
    /**
     * Laundry service => [inventory item => quantity in its base unit].
     * Wash and dry alone use nothing: self service supplies are sold as add-ons.
     */
    public static function consumables(): array
    {
        $load = [
            'Detergent Sachet' => 1,
            'Fabric Conditioner Sachet' => 1,
            'Fabric Spray' => 10,
            'Laundry Plastic Bag' => 1,
        ];

        $bigComforter = [
            'Detergent Sachet' => 2,
            'Fabric Conditioner Sachet' => 2,
            'Fabric Spray' => 15,
            'Laundry Plastic Bag' => 1,
        ];

        return [
            'Full Service - Regular' => $load,
            'Full Service - Bedsheet' => $load,
            'Full Service - Comforter Single' => $load,
            'Full Service - Comforter Double' => $load,
            'Full Service - Comforter Queen' => $bigComforter,
            'Full Service - Comforter King' => $bigComforter,
            'Self Add On - Fold Per Load' => ['Laundry Plastic Bag' => 1],
            'Self Add On - Super Wash Per Load' => ['Detergent Sachet' => 1],
            'Add On - Detergent' => ['Detergent Sachet' => 1],
            'Add On - Fabcon' => ['Fabric Conditioner Sachet' => 1],
            'Add On - Bleach' => ['Bleach' => 60],
        ];
    }

    public function run(): void
    {
        foreach (self::consumables() as $serviceName => $consumables) {
            $service = SellableItem::where('item_type', 'laundry')
                ->where('item_name', $serviceName)
                ->first();

            // A service that is already set up is left alone.
            if (!$service || ServiceConsumable::where('item_id', $service->item_id)->exists()) {
                continue;
            }

            foreach ($consumables as $itemName => $quantity) {
                $item = InventoryItem::where('item_name', $itemName)->firstOrFail();

                ServiceConsumable::create([
                    'item_id' => $service->item_id,
                    'inventory_item_id' => $item->inventory_item_id,
                    'quantity_required' => $quantity,
                    'unit_id' => $item->base_unit_id,
                ]);
            }
        }
    }
}
