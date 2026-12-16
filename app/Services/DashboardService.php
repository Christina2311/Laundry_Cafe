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
                COALESCE(SUM(CASE WHEN payments.payment_method = 'maya' THEN orders.total_amount ELSE 0 END), 0) AS maya,
                COALESCE(SUM(CASE WHEN payments.payment_method = 'bank_transfer' THEN orders.total_amount ELSE 0 END), 0) AS bank_transfer,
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
        $refundsTotal = (float) $refunds->sum();

        return [
            'order_count' => $count,
            'revenue' => max(0.0, (float) $row->revenue - $refundsTotal),
            'cash' => max(0.0, (float) $row->cash - (float) $refunds->get('cash', 0)),
            'gcash' => max(0.0, (float) $row->gcash - (float) $refunds->get('gcash', 0)),
            'maya' => max(0.0, (float) $row->maya - (float) $refunds->get('maya', 0)),
            'bank_transfer' => max(0.0, (float) $row->bank_transfer - (float) $refunds->get('bank_transfer', 0)),
            'refunds_total' => $refundsTotal,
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

        return $this->excludeFullyRefunded($this->onlyTodaysSales($query))
            ->groupBy('sellable_items.item_id', 'sellable_items.item_name')
            ->selectRaw('sellable_items.item_name, SUM(order_details.quantity) AS sold')
            ->orderByDesc('sold')
            ->orderBy('sellable_items.item_name')
            ->limit(self::LIST_ROWS)
            ->get();
    }

    /**
     * Daily net revenue and order counts for the past N days (including today).
     *
     * @return array{days: array<int, array<string, mixed>>, total: float, average: float, max: float}
     */
    public function revenueTrend(int $days = 7): array
    {
        $start = now()->subDays($days - 1)->startOfDay();
        $end = now()->endOfDay();

        $salesByDay = Order::query()
            ->join('payments', 'payments.order_id', '=', 'orders.order_id')
            ->where('orders.order_status', '!=', 'cancelled')
            ->where('payments.payment_status', 'verified')
            ->whereBetween('payments.payment_date', [$start, $end])
            ->selectRaw('DATE(payments.payment_date) AS day, COUNT(*) AS order_count, COALESCE(SUM(orders.total_amount), 0) AS revenue')
            ->groupByRaw('DATE(payments.payment_date)')
            ->get()
            ->keyBy('day');

        $refundsByDay = Refund::query()
            ->join('payments', 'payments.payment_id', '=', 'refunds.payment_id')
            ->join('orders', 'orders.order_id', '=', 'payments.order_id')
            ->where('orders.order_status', '!=', 'cancelled')
            ->where('payments.payment_status', 'verified')
            ->whereBetween('refunds.refund_date', [$start, $end])
            ->selectRaw('DATE(refunds.refund_date) AS day, COALESCE(SUM(refunds.refund_amount), 0) AS refunded')
            ->groupByRaw('DATE(refunds.refund_date)')
            ->pluck('refunded', 'day');

        $series = [];
        $total = 0.0;
        $max = 0.0;

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $key = $date->toDateString();
            $saleRow = $salesByDay->get($key);
            $gross = $saleRow ? (float) $saleRow->revenue : 0.0;
            $refunded = (float) $refundsByDay->get($key, 0);
            $net = max(0.0, $gross - $refunded);
            $orders = $saleRow ? (int) $saleRow->order_count : 0;

            $total += $net;
            $max = max($max, $net);

            $series[] = [
                'date' => $key,
                'short' => $i === 0 ? 'Today' : $date->format('D'),
                'label' => $date->format('M j'),
                'revenue' => round($net, 2),
                'orders' => $orders,
                'isToday' => $i === 0,
            ];
        }

        return [
            'days' => $series,
            'total' => round($total, 2),
            'average' => $days > 0 ? round($total / $days, 2) : 0.0,
            'max' => round($max, 2),
        ];
    }

    /**
     * All-time monthly net revenue trend and overall total/average.
     *
     * @return array{months: array<int, array<string, mixed>>, total: float, average: float, max: float, orders: int}
     */
    public function allTimeRevenueTrend(): array
    {
        $salesByDay = Order::query()
            ->join('payments', 'payments.order_id', '=', 'orders.order_id')
            ->where('orders.order_status', '!=', 'cancelled')
            ->where('payments.payment_status', 'verified')
            ->selectRaw('DATE(payments.payment_date) AS day, COUNT(*) AS order_count, COALESCE(SUM(orders.total_amount), 0) AS revenue')
            ->groupByRaw('DATE(payments.payment_date)')
            ->get();

        $refundsByDay = Refund::query()
            ->join('payments', 'payments.payment_id', '=', 'refunds.payment_id')
            ->join('orders', 'orders.order_id', '=', 'payments.order_id')
            ->where('orders.order_status', '!=', 'cancelled')
            ->where('payments.payment_status', 'verified')
            ->selectRaw('DATE(refunds.refund_date) AS day, COALESCE(SUM(refunds.refund_amount), 0) AS refunded')
            ->groupByRaw('DATE(refunds.refund_date)')
            ->get();

        $monthlyRevenue = [];
        $monthlyOrders = [];
        $totalGross = 0.0;
        $totalRefunds = 0.0;
        $totalOrders = 0;
        $firstDay = null;

        foreach ($salesByDay as $row) {
            $day = (string) $row->day;
            $ym = substr($day, 0, 7);
            $rev = (float) $row->revenue;
            $cnt = (int) $row->order_count;

            $monthlyRevenue[$ym] = ($monthlyRevenue[$ym] ?? 0.0) + $rev;
            $monthlyOrders[$ym] = ($monthlyOrders[$ym] ?? 0) + $cnt;
            $totalGross += $rev;
            $totalOrders += $cnt;

            if ($firstDay === null || $day < $firstDay) {
                $firstDay = $day;
            }
        }

        foreach ($refundsByDay as $row) {
            $ym = substr((string) $row->day, 0, 7);
            $ref = (float) $row->refunded;
            $monthlyRevenue[$ym] = ($monthlyRevenue[$ym] ?? 0.0) - $ref;
            $totalRefunds += $ref;
        }

        $allTimeTotal = max(0.0, $totalGross - $totalRefunds);

        $endMonth = now()->startOfMonth();
        $defaultStart = $endMonth->copy()->subMonths(5);
        $firstMonth = $firstDay
            ? \Carbon\Carbon::parse($firstDay)->startOfMonth()
            : $defaultStart;

        $startMonth = $firstMonth->lessThan($defaultStart) ? $firstMonth : $defaultStart;
        $earliestAllowed = $endMonth->copy()->subMonths(11);
        if ($startMonth->lessThan($earliestAllowed)) {
            $startMonth = $earliestAllowed;
        }

        $series = [];
        $max = 0.0;
        $seriesTotal = 0.0;
        $seriesOrders = 0;
        $activeMonths = 0;
        $cursor = $startMonth->copy();

        while ($cursor->lessThanOrEqualTo($endMonth)) {
            $ym = $cursor->format('Y-m');
            $net = round(max(0.0, (float) ($monthlyRevenue[$ym] ?? 0.0)), 2);
            $orders = (int) ($monthlyOrders[$ym] ?? 0);
            $max = max($max, $net);
            $seriesTotal += $net;
            $seriesOrders += $orders;
            if ($net > 0) {
                $activeMonths++;
            }

            $series[] = [
                'date' => $ym,
                'short' => $cursor->format('M'),
                'label' => $cursor->format('M Y'),
                'revenue' => $net,
                'orders' => $orders,
                'isToday' => $cursor->isSameMonth($endMonth),
            ];

            $cursor->addMonth();
        }

        $activeMonths = max(1, $activeMonths);

        return [
            'months' => $series,
            'total' => round($seriesTotal, 2),
            'average' => round($seriesTotal / $activeMonths, 2),
            'max' => round($max, 2),
            'orders' => $seriesOrders,
        ];
    }

    /**
     * Product sales share for pie/donut chart over the last N days (1 = today, null = all time).
     *
     * @return array{items: array<int, array<string, mixed>>, total_sold: float, total_sold_label: string, total_revenue: float}
     */
    public function topProductsShare(?int $days = 1, int $limit = 5): array
    {
        $query = $this->excludeFullyRefunded(
            OrderDetail::query()
                ->join('orders', 'orders.order_id', '=', 'order_details.order_id')
                ->join('payments', 'payments.order_id', '=', 'orders.order_id')
                ->join('sellable_items', 'sellable_items.item_id', '=', 'order_details.item_id')
                ->where('orders.order_status', '!=', 'cancelled')
                ->where('payments.payment_status', 'verified')
        );

        if ($days !== null) {
            $start = now()->subDays(max(0, $days - 1))->startOfDay();
            $end = now()->endOfDay();
            $query->whereBetween('payments.payment_date', [$start, $end]);
        }

        $rows = $query
            ->groupBy('sellable_items.item_id', 'sellable_items.item_name')
            ->selectRaw('sellable_items.item_name, SUM(order_details.quantity) AS sold, SUM(order_details.line_total) AS revenue')
            ->orderByDesc('sold')
            ->orderBy('sellable_items.item_name')
            ->get();

        $totalSold = (float) $rows->sum('sold');
        $totalRevenue = (float) $rows->sum('revenue');
        $palette = ['#19374b', '#9b3a20', '#0ea5e9', '#10b981', '#f59e0b', '#64748b'];

        $top = $rows->take($limit);
        $rest = $rows->slice($limit);

        $items = [];
        foreach ($top->values() as $index => $row) {
            $sold = (float) $row->sold;
            $items[] = [
                'name' => $row->item_name,
                'sold' => $sold,
                'sold_label' => self::quantity($sold),
                'revenue' => round((float) $row->revenue, 2),
                'percent' => $totalSold > 0 ? round(($sold / $totalSold) * 100, 1) : 0.0,
                'color' => $palette[$index % count($palette)],
            ];
        }

        if ($rest->isNotEmpty()) {
            $otherSold = (float) $rest->sum('sold');
            $otherRev = (float) $rest->sum('revenue');
            $items[] = [
                'name' => 'Other Items (' . $rest->count() . ')',
                'sold' => $otherSold,
                'sold_label' => self::quantity($otherSold),
                'revenue' => round($otherRev, 2),
                'percent' => $totalSold > 0 ? round(($otherSold / $totalSold) * 100, 1) : 0.0,
                'color' => $palette[5],
            ];
        }

        return [
            'items' => $items,
            'total_sold' => $totalSold,
            'total_sold_label' => self::quantity($totalSold),
            'total_revenue' => round($totalRevenue, 2),
        ];
    }

    /**
     * Today's gross line sales split between Café and Laundry items.
     *
     * @return array{cafe: float, laundry: float, total: float, cafe_pct: float, laundry_pct: float}
     */
    public function channelBreakdown(): array
    {
        $rows = $this->excludeFullyRefunded(
            OrderDetail::query()
                ->join('orders', 'orders.order_id', '=', 'order_details.order_id')
                ->join('payments', 'payments.order_id', '=', 'orders.order_id')
                ->join('sellable_items', 'sellable_items.item_id', '=', 'order_details.item_id')
                ->where('orders.order_status', '!=', 'cancelled')
                ->where('payments.payment_status', 'verified')
                ->whereBetween('payments.payment_date', $this->today())
        )
            ->groupBy('sellable_items.item_type')
            ->selectRaw('sellable_items.item_type, COALESCE(SUM(order_details.line_total), 0) AS total')
            ->pluck('total', 'item_type');

        $cafe = (float) $rows->get('cafe', 0);
        $laundry = (float) $rows->get('laundry', 0);
        $total = $cafe + $laundry;

        return [
            'cafe' => round($cafe, 2),
            'laundry' => round($laundry, 2),
            'total' => round($total, 2),
            'cafe_pct' => $total > 0 ? round(($cafe / $total) * 100, 1) : 0.0,
            'laundry_pct' => $total > 0 ? round(($laundry / $total) * 100, 1) : 0.0,
        ];
    }

    public function inventory(): LengthAwarePaginator
    {
        return InventoryItem::with('baseUnit')
            ->where('is_active', true)
            ->orderBy('item_name')
            ->paginate(self::LIST_ROWS, ['*'], 'inventory_page')
            ->withQueryString()
            ->fragment('inventory-panel');
    }

    public function lowStock(): LengthAwarePaginator
    {
        return InventoryItem::with('baseUnit')
            ->where('is_active', true)
            ->whereColumn('current_stock', '<=', 'reorder_level')
            ->orderBy('current_stock')
            ->orderBy('item_name')
            ->paginate(self::LIST_ROWS, ['*'], 'stock_page')
            ->withQueryString()
            ->fragment('low-stock-panel');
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
            ->withQueryString()
            ->fragment('sales-log-panel');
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

    private function excludeFullyRefunded(Builder $query): Builder
    {
        return $query->whereRaw(
            'orders.total_amount > COALESCE((SELECT SUM(r.refund_amount) FROM refunds r WHERE r.payment_id = payments.payment_id), 0)'
        );
    }

    private function today(): array
    {
        return [now()->startOfDay(), now()->endOfDay()];
    }
}
