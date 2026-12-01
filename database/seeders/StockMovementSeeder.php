<?php

namespace Database\Seeders;

use App\Services\PurchaseCancellationService;
use App\Services\PurchaseReceivingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Sample stock movements. Stock is never typed in directly: purchases are
 * received (stock in) and one is cancelled (reversal). The sales stock-outs
 * are added later by OrderSeeder through the Point of Sale.
 */
class StockMovementSeeder extends Seeder
{
    public function run(): void
    {
        $receiving = app(PurchaseReceivingService::class);
        $cancellation = app(PurchaseCancellationService::class);
        $owner = PurchaseSeeder::owner();

        // Look them all up first: their dates are counted from the real today.
        $purchases = [];

        foreach (PurchaseSeeder::PURCHASES as $key => [, , , $status]) {
            $purchase = PurchaseSeeder::find($key);

            if ($status !== 'pending' && $purchase?->purchase_status === 'pending') {
                $purchases[] = [$purchase, $status];
            }
        }

        try {
            DB::transaction(function () use ($receiving, $cancellation, $owner, $purchases) {
                foreach ($purchases as [$purchase, $status]) {
                    // The movement is dated on the day of the purchase.
                    Carbon::setTestNow($purchase->purchase_date->copy()->addMinutes(30));
                    $receiving->receive($purchase->purchase_id, $owner->id);

                    if ($status === 'cancelled') {
                        Carbon::setTestNow($purchase->purchase_date->copy()->addHour());
                        $cancellation->cancel($purchase->purchase_id, $owner->id);
                    }
                }
            });
        } finally {
            Carbon::setTestNow();
        }
    }
}
