<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Refund;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Figures for the dashboard, for the date range picked at the top of the page.
 *
 * A "sale" is an order that is not cancelled and has a verified payment
 * dated within the range.
 */
class DashboardService
{
    public const LIST_ROWS = 4;

    /**
     * Net revenue and paid orders for the bar chart. The bars are hours for
     * Today, days for 7 Days and This Month, and months for This Year. All Time
     * uses months, or years once there is more than a year of sales.
     *
     * @return array{bars: array<int, array<string, mixed>>, unit: string, average: float, max: float, best: ?array<string, mixed>}
     */
    public function revenueTrend(DashboardRange $range): array
    {
        [$unit, $start, $end] = $this->chartScale($range);

        // Dates are grouped here, not in SQL, so MySQL and SQLite act the same.
        [$keyFormat, $step] = match ($unit) {
            'hour' => ['Y-m-d H', 'addHour'],
            'day' => ['Y-m-d', 'addDay'],
            'month' => ['Y-m', 'addMonth'],
            'year' => ['Y', 'addYear'],
        };

        $revenue = [];
        $orders = [];

        $this->salesPoints($start, $end, $unit === 'hour')->each(function ($row) use (&$revenue, &$orders, $keyFormat) {
            $key = Carbon::parse($row->at)->format($keyFormat);
            $revenue[$key] = ($revenue[$key] ?? 0.0) + (float) $row->revenue;
            $orders[$key] = ($orders[$key] ?? 0) + (int) $row->order_count;
        });

        $this->refundPoints($start, $end, $unit === 'hour')->each(function ($row) use (&$revenue, $keyFormat) {
            $key = Carbon::parse($row->at)->format($keyFormat);
            $revenue[$key] = ($revenue[$key] ?? 0.0) - (float) $row->refunded;
        });

        if ($unit === 'hour') {
            // Usual shop hours, wider when there were sales outside them.
            $hours = collect(array_keys($revenue))->map(fn ($key) => (int) substr($key, -2))->push(8, 19, now()->hour);
            $start = $start->copy()->setTime($hours->min(), 0);
            $end = $end->copy()->setTime($hours->max(), 0);
        }

        // The average starts at the first sale ever, so months before the shop
        // used this system do not pull it down.
        $firstKey = (DashboardRange::firstSale() ?? now())->format($keyFormat);

        $bars = [];
        $elapsed = 0;
        $total = 0.0;

        for ($at = $start->copy(), $i = 0; $at->lessThanOrEqualTo($end); $at->{$step}(), $i++) {
            $key = $at->format($keyFormat);
            $net = round($revenue[$key] ?? 0.0, 2);

            if ($at->lessThanOrEqualTo(now()) && $key >= $firstKey) {
                $elapsed++;
                $total += $net;
            }

            $bars[] = $this->barLabels($unit, $range, $at, $i) + [
                'date' => $key,
                'revenue' => $net,
                'orders' => $orders[$key] ?? 0,
                'isCurrent' => $key === now()->format($keyFormat),
                'isFuture' => $at->isFuture(),
            ];
        }

        $best = collect($bars)->sortByDesc('revenue')->first();

        return [
            'bars' => $bars,
            'unit' => $unit,
            'average' => $elapsed > 0 ? round($total / $elapsed, 2) : 0.0,
            'max' => max(0.0, (float) ($best['revenue'] ?? 0.0)),
            'best' => $best && $best['revenue'] > 0 ? $best : null,
        ];
    }

    /** @return array{0: string, 1: Carbon, 2: Carbon} */
    private function chartScale(DashboardRange $range): array
    {
        if ($range->key !== 'all') {
            $unit = match ($range->key) {
                'today' => 'hour',
                'week', 'month' => 'day',
                'year' => 'month',
            };

            return [$unit, $range->start, $range->end];
        }

        $first = DashboardRange::firstSale() ?? now();
        $end = now()->endOfMonth();

        if ($first->copy()->startOfMonth()->lessThan(now()->startOfMonth()->subMonths(11))) {
            return ['year', $first->copy()->startOfYear(), now()->endOfYear()];
        }

        // Show at least 6 months, so a new shop does not see a single bar.
        return ['month', $first->copy()->startOfMonth()->min(now()->startOfMonth()->subMonths(5)), $end];
    }

    /** "short" and "sub" go under the bar, "label" in its tooltip. */
    private function barLabels(string $unit, DashboardRange $range, Carbon $at, int $index): array
    {
        return match (true) {
            $unit === 'hour' => [
                'short' => $index % 2 === 0 ? $at->format('g A') : '',
                'sub' => '',
                'label' => $at->format('g A') . ' – ' . $at->copy()->addHour()->format('g A'),
            ],
            $range->key === 'week' => [
                'short' => $at->isToday() ? 'Today' : $at->format('D'),
                'sub' => $at->format('M j'),
                'label' => $at->format('M j'),
            ],
            $unit === 'day' => [
                'short' => $at->day === 1 || $at->day % 5 === 0 ? $at->format('j') : '',
                'sub' => '',
                'label' => $at->format('M j'),
            ],
            $unit === 'month' => [
                'short' => $at->format('M'),
                'sub' => $at->format('Y'),
                'label' => $at->format('F Y'),
            ],
            default => ['short' => $at->format('Y'), 'sub' => '', 'label' => $at->format('Y')],
        };
    }

    /** Paid sales per day, or per payment when the chart shows hours. */
    private function salesPoints(Carbon $start, Carbon $end, bool $exact): Collection
    {
        $query = $this->onlySales(
            Order::query()->join('payments', 'payments.order_id', '=', 'orders.order_id')
        )->whereBetween('payments.payment_date', [$start, $end]);

        return $exact
            ? $query->selectRaw('payments.payment_date AS at, 1 AS order_count, orders.total_amount AS revenue')->toBase()->get()
            : $query->selectRaw('DATE(payments.payment_date) AS at, COUNT(*) AS order_count, SUM(orders.total_amount) AS revenue')
                ->groupByRaw('DATE(payments.payment_date)')->toBase()->get();
    }

    private function refundPoints(Carbon $start, Carbon $end, bool $exact): Collection
    {
        $query = $this->onlySales(
            Refund::query()
                ->join('payments', 'payments.payment_id', '=', 'refunds.payment_id')
                ->join('orders', 'orders.order_id', '=', 'payments.order_id')
        )->whereBetween('refunds.refund_date', [$start, $end]);

        return $exact
            ? $query->selectRaw('refunds.refund_date AS at, refunds.refund_amount AS refunded')->toBase()->get()
            : $query->selectRaw('DATE(refunds.refund_date) AS at, SUM(refunds.refund_amount) AS refunded')
                ->groupByRaw('DATE(refunds.refund_date)')->toBase()->get();
    }

    /**
     * Best sellers for the donut chart and ranking table in the range.
     *
     * @return array{items: array<int, array<string, mixed>>, total_sold: float, total_sold_label: string, total_revenue: float}
     */
    public function topProductsShare(DashboardRange $range, int $limit = 5): array
    {
        $query = $this->excludeFullyRefunded(
            OrderDetail::query()
                ->join('orders', 'orders.order_id', '=', 'order_details.order_id')
                ->join('payments', 'payments.order_id', '=', 'orders.order_id')
                ->join('sellable_items', 'sellable_items.item_id', '=', 'order_details.item_id')
                ->where('orders.order_status', '!=', 'cancelled')
                ->where('payments.payment_status', 'verified')
        );

        if ($range->start) {
            $query->whereBetween('payments.payment_date', [$range->start, $range->end]);
        }

        $rows = $query
            ->groupBy('sellable_items.item_id', 'sellable_items.item_name', 'sellable_items.item_type')
            ->selectRaw('sellable_items.item_name, sellable_items.item_type, SUM(order_details.quantity) AS sold, SUM(order_details.line_total) AS revenue')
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
                'type' => $row->item_type === 'laundry' ? 'Laundry' : 'Café',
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
                'type' => null,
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
     * Gross line sales split between Café and Laundry items.
     *
     * @return array{cafe: float, laundry: float, total: float, cafe_pct: float, laundry_pct: float}
     */
    public function channelBreakdown(DashboardRange $range): array
    {
        $rows = $this->excludeFullyRefunded(
            OrderDetail::query()
                ->join('orders', 'orders.order_id', '=', 'order_details.order_id')
                ->join('payments', 'payments.order_id', '=', 'orders.order_id')
                ->join('sellable_items', 'sellable_items.item_id', '=', 'order_details.item_id')
                ->where('orders.order_status', '!=', 'cancelled')
                ->where('payments.payment_status', 'verified')
                ->when($range->start, fn ($query) => $query->whereBetween('payments.payment_date', [$range->start, $range->end]))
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

    /** Shows 5.0000 as "5" and 2.5000 as "2.5". */
    public static function quantity(string|int|float $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 4), '0'), '.');
    }

    /** The query must already include the orders and payments tables. */
    private function onlySales(Builder $query): Builder
    {
        return $query->where('orders.order_status', '!=', 'cancelled')
            ->where('payments.payment_status', 'verified');
    }

    private function excludeFullyRefunded(Builder $query): Builder
    {
        return $query->whereRaw(
            'orders.total_amount > COALESCE((SELECT SUM(r.refund_amount) FROM refunds r WHERE r.payment_id = payments.payment_id), 0)'
        );
    }
}
