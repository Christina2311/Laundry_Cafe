<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Refund;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Today's figures for the dashboard.
 *
 * A "sale" is an order that is not cancelled and has a verified payment
 * dated today.
 */
class DashboardService
{
    public const LIST_ROWS = 4;
    public const LOG_ROWS = 5;

    public function summary(): array
    {
        $sales = Order::query()
            ->join('payments', 'payments.order_id', '=', 'orders.order_id');

        $row = $this->onlyTodaysSales($sales)
            ->selectRaw("
                COUNT(*) AS order_count,
                COALESCE(SUM(orders.total_amount), 0) AS revenue,
                COALESCE(SUM(CASE WHEN payments.payment_method = 'cash' THEN orders.total_amount ELSE 0 END), 0) AS cash,
                COALESCE(SUM(CASE WHEN payments.payment_method = 'gcash' THEN orders.total_amount ELSE 0 END), 0) AS gcash,
                COALESCE(SUM(orders.discount_amount), 0) AS discounts
            ")
            ->first();

        // Refunds given today are deducted from the method originally used.
        $refunds = Refund::query()
            ->join('payments', 'payments.payment_id', '=', 'refunds.payment_id')
            ->join('orders', 'orders.order_id', '=', 'payments.order_id')
            ->where('orders.order_status', '!=', 'cancelled')
            ->where('payments.payment_status', 'verified')
            ->whereBetween('refunds.refund_date', $this->today())
            ->groupBy('payments.payment_method')
            ->selectRaw('payments.payment_method, SUM(refunds.refund_amount) AS refunded')
            ->pluck('refunded', 'payment_method');

        $count = (int) $row->order_count;

        return [
            'revenue' => (float) $row->revenue - (float) $refunds->sum(),
            'cash' => (float) $row->cash - (float) $refunds->get('cash', 0),
            'gcash' => (float) $row->gcash - (float) $refunds->get('gcash', 0),
            'discounts' => (float) $row->discounts,
            // Average order size, before refunds.
            'average' => $count > 0 ? (float) $row->revenue / $count : 0.0,
        ];
    }

    public function bestSellers(): Collection
    {
        $query = OrderDetail::query()
            ->join('orders', 'orders.order_id', '=', 'order_details.order_id')
            ->join('payments', 'payments.order_id', '=', 'orders.order_id')
            ->join('sellable_items', 'sellable_items.item_id', '=', 'order_details.item_id');

        return $this->onlyTodaysSales($query)
            ->groupBy('sellable_items.item_id', 'sellable_items.item_name')
            ->selectRaw('sellable_items.item_name, SUM(order_details.quantity) AS sold')
            ->orderByDesc('sold')
            ->orderBy('sellable_items.item_name')
            ->limit(self::LIST_ROWS)
            ->get();
    }

    public function inventory(): LengthAwarePaginator
    {
        return InventoryItem::with('baseUnit')
            ->where('is_active', true)
            ->orderBy('item_name')
            ->paginate(self::LIST_ROWS, ['*'], 'inventory_page')
            ->withQueryString();
    }

    public function lowStock(): LengthAwarePaginator
    {
        return InventoryItem::with('baseUnit')
            ->where('is_active', true)
            ->whereColumn('current_stock', '<=', 'reorder_level')
            ->orderBy('current_stock')
            ->orderBy('item_name')
            ->paginate(self::LIST_ROWS, ['*'], 'stock_page')
            ->withQueryString();
    }

    public function outOfStockCount(): int
    {
        return InventoryItem::where('is_active', true)
            ->where('current_stock', '<=', 0)
            ->count();
    }

    public function salesLog(): LengthAwarePaginator
    {
        $query = Order::query()
            ->select('orders.*')
            ->join('payments', 'payments.order_id', '=', 'orders.order_id');

        return $this->onlyTodaysSales($query)
            ->with(['payment.refunds', 'discount', 'orderDetails.sellableItem'])
            ->orderByDesc('payments.payment_date')
            ->orderByDesc('orders.order_id')
            ->paginate(self::LOG_ROWS, ['*'], 'sales_page')
            ->onEachSide(1)
            ->withQueryString();
    }

    /** Shows 5.0000 as "5" and 2.5000 as "2.5". */
    public static function quantity(string|int|float $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 4), '0'), '.');
    }

    /** The query must already include the orders and payments tables. */
    private function onlyTodaysSales(Builder $query): Builder
    {
        return $query->where('orders.order_status', '!=', 'cancelled')
            ->where('payments.payment_status', 'verified')
            ->whereBetween('payments.payment_date', $this->today());
    }

    private function today(): array
    {
        return [now()->startOfDay(), now()->endOfDay()];
    }
}
