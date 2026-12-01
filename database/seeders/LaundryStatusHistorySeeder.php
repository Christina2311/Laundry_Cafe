<?php

namespace Database\Seeders;

use App\Models\LaundryOrder;
use App\Models\LaundryStatusHistory;
use App\Models\Order;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LaundryStatusHistorySeeder extends Seeder
{
    private const STEPS = ['pending', 'washing', 'drying', 'folding', 'ready_for_pickup', 'claimed'];

    public function run(): void
    {
        $owner = PurchaseSeeder::owner();
        $orderIds = Order::where('notes', OrderSeeder::MARKER)->pluck('order_id');

        // Only sample laundry that has not moved since it was created.
        $loads = LaundryOrder::whereIn('order_id', $orderIds)
            ->where('laundry_status', 'pending')
            ->orderBy('laundry_order_id')
            ->get();

        DB::transaction(function () use ($loads, $owner) {
            $today = 0;

            foreach ($loads as $load) {
                $start = Order::where('order_id', $load->order_id)->firstOrFail()->order_datetime;
                $daysAgo = (int) $start->copy()->startOfDay()->diffInDays(Carbon::today());

                // Older loads are further along. Today's are spread out.
                $last = match (true) {
                    $daysAgo >= 3 => 5,
                    $daysAgo === 2 => 4,
                    $daysAgo === 1 => 3,
                    default => $today++ % 3,
                };

                if ($last === 0) {
                    continue;
                }

                // Space the changes between the order time and now.
                $seconds = min(1800, intdiv((int) abs($start->diffInSeconds(Carbon::now())), $last + 1));

                for ($step = 1; $step <= $last; $step++) {
                    LaundryStatusHistory::create([
                        'laundry_order_id' => $load->laundry_order_id,
                        'changed_by' => $owner->id,
                        'previous_status' => self::STEPS[$step - 1],
                        'new_status' => self::STEPS[$step],
                        'changed_at' => $start->copy()->addSeconds($seconds * $step),
                        'remarks' => 'Sample status update',
                    ]);
                }

                $load->update(['laundry_status' => self::STEPS[$last]]);
            }
        });
    }
}
