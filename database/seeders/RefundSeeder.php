<?php

namespace Database\Seeders;

use App\Models\LaundryOrder;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class RefundSeeder extends Seeder
{
    public function run(): void
    {
        if (Refund::exists()) {
            $this->command?->warn('Sample refunds skipped: refunds already exist.');

            return;
        }

        $owner = PurchaseSeeder::owner();

        // Past café-only sample orders, newest first.
        $laundry = LaundryOrder::pluck('order_id');

        $orders = Order::where('notes', OrderSeeder::MARKER)
            ->whereNotIn('order_id', $laundry)
            ->where('order_datetime', '<', Carbon::today())
            ->orderByDesc('order_datetime')
            ->get();

        // [which order, share of the payment returned, reason]
        $samples = [
            [0, 0.5, 'Sample: one item was not available'],
            [2, 1.0, 'Sample: wrong order was prepared'],
        ];

        foreach ($samples as [$position, $share, $reason]) {
            $order = $orders->get($position);

            if (!$order) {
                continue;
            }

            $payment = Payment::where('order_id', $order->order_id)
                ->where('payment_status', 'verified')
                ->first();

            if (!$payment) {
                continue;
            }

            Refund::create([
                'payment_id' => $payment->payment_id,
                'processed_by' => $owner->id,
                'refund_amount' => number_format($payment->amount_paid * $share, 2, '.', ''),
                'refund_reason' => $reason,
                'refund_date' => $payment->payment_date->copy()->addMinutes(20),
            ]);
        }
    }
}
