<?php

namespace App\Services;

use App\Models\LaundryOrder;
use App\Models\LaundryStatusHistory;
use App\Models\Order;
use App\Models\Refund;
use App\Models\StockMovement;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderActionService
{
    public function __construct(private InventoryService $inventory)
    {
    }

    /**
     * Cancels an open or mistaken order, marks any linked laundry order as
     * cancelled (freeing its basket tag and Pay Later reservation), and
     * optionally restores previously deducted inventory stock.
     */
    public function cancelOrder(
        User $user,
        Order $order,
        string $reason,
        bool $restoreStock = false
    ): Order {
        return DB::transaction(function () use ($user, $order, $reason, $restoreStock) {
            $locked = Order::query()
                ->with(['payment.refunds', 'laundryOrder', 'orderDetails'])
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->order_status === 'cancelled') {
                $this->fail('order', 'This order is already cancelled.');
            }

            if ($locked->laundryOrder && $locked->laundryOrder->laundry_status === 'claimed') {
                $this->fail('order', 'Claimed laundry orders cannot be cancelled. Record a refund instead.');
            }

            $isPaid = $locked->payment?->payment_status === 'verified';

            if ($isPaid && !$user->isOwner()) {
                abort(403, 'Only an Owner can cancel a paid order.');
            }

            if ($locked->payment && $locked->payment->refunds->isNotEmpty()) {
                $this->fail('order', 'Orders with recorded refunds cannot be cancelled. Record another refund if needed.');
            }

            // Every cancellation needs a reason, so the Owner can always see why.
            $cleanReason = trim($reason);

            if ($cleanReason === '') {
                $this->fail('reason', 'Enter a reason for cancelling this order.');
            }

            // Long order notes are shortened, never the reason.
            $note = "[Cancelled: {$cleanReason}]";
            $notes = trim(mb_substr((string) $locked->notes, 0, 1999 - mb_strlen($note)) . "\n" . $note);

            $locked->update([
                'order_status' => 'cancelled',
                'notes' => $notes,
            ]);

            if ($locked->laundryOrder && $locked->laundryOrder->laundry_status !== 'cancelled') {
                $laundry = LaundryOrder::query()
                    ->whereKey($locked->laundryOrder->laundry_order_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $prevStatus = $laundry->laundry_status;
                $laundry->update(['laundry_status' => 'cancelled']);

                LaundryStatusHistory::create([
                    'laundry_order_id' => $laundry->laundry_order_id,
                    'changed_by' => $user->id,
                    'previous_status' => $prevStatus,
                    'new_status' => 'cancelled',
                    'changed_at' => now(),
                    'remarks' => "Cancelled: {$cleanReason}",
                ]);
            }

            if ($restoreStock) {
                $this->restoreDeductedStock($user, $locked, 'cancellation', "Cancelled order #{$locked->order_id}");
            }

            return $locked->fresh(['laundryOrder', 'payment']);
        });
    }

    /**
     * Records a full or partial refund against a verified paid order, and
     * optionally restores unused deducted stock to inventory.
     */
    public function refundOrder(
        User $user,
        Order $order,
        string|float $amount,
        string $reason,
        bool $restoreStock = false
    ): Refund {
        if (!$user->isOwner() || !$user->isActive()) {
            abort(403, 'Only an active Owner can record refunds.');
        }

        return DB::transaction(function () use ($user, $order, $amount, $reason, $restoreStock) {
            $locked = Order::query()
                ->with(['payment.refunds', 'orderDetails'])
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->order_status === 'cancelled') {
                $this->fail('refund_amount', 'Cancelled orders cannot be refunded.');
            }

            $payment = $locked->payment;

            if (!$payment || $payment->payment_status !== 'verified') {
                $this->fail('refund_amount', 'Only orders with a verified payment can be refunded.');
            }

            $alreadyRefunded = $payment->refunds->reduce(
                fn (BigDecimal $sum, Refund $r) => $sum->plus((string) $r->refund_amount),
                BigDecimal::of('0.00')
            );

            $refundable = BigDecimal::of((string) $locked->total_amount)->minus($alreadyRefunded);
            $requested = BigDecimal::of((string) $amount)->toScale(2, RoundingMode::HalfUp);

            if ($refundable->isLessThanOrEqualTo('0.00')) {
                $this->fail('refund_amount', 'This order has already been fully refunded.');
            }

            if ($requested->isLessThanOrEqualTo('0.00') || $requested->isGreaterThan($refundable)) {
                $this->fail(
                    'refund_amount',
                    'Refund amount must be between ₱0.01 and ₱' . number_format((float) (string) $refundable, 2) . '.'
                );
            }

            $refund = Refund::create([
                'payment_id' => $payment->payment_id,
                'processed_by' => $user->id,
                'refund_amount' => (string) $requested,
                'refund_reason' => trim($reason),
                'refund_date' => now(),
            ]);

            if ($restoreStock) {
                $this->restoreDeductedStock($user, $locked, 'refund', "Refunded order #{$locked->order_id}");
            }

            return $refund;
        });
    }

    private function restoreDeductedStock(User $user, Order $order, string $reason, string $remarks): void
    {
        $detailIds = $order->orderDetails->pluck('order_detail_id')->all();

        if ($detailIds === []) {
            return;
        }

        $deductions = StockMovement::query()
            ->whereIn('order_detail_id', $detailIds)
            ->where('movement_type', 'out')
            ->whereIn('movement_reason', ['sale', 'laundry_consumption'])
            ->orderBy('inventory_item_id')
            ->orderBy('order_detail_id')
            ->lockForUpdate()
            ->get();

        foreach ($deductions as $movement) {
            $alreadyRestored = StockMovement::query()
                ->where('order_detail_id', $movement->order_detail_id)
                ->where('inventory_item_id', $movement->inventory_item_id)
                ->where('movement_type', 'in')
                ->whereIn('movement_reason', ['cancellation', 'refund'])
                ->exists();

            if ($alreadyRestored) {
                continue;
            }

            $qty = (string) BigDecimal::of((string) $movement->quantity_change)->abs();

            $this->inventory->stockIn(
                $movement->inventory_item_id,
                $qty,
                $user->id,
                $reason,
                ['order_detail_id' => $movement->order_detail_id],
                $remarks
            );
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
