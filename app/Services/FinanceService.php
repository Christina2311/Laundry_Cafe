<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Order;
use App\Models\Purchase;
use App\Models\Refund;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Figures for the Finance Report.
 *
 * A "sale" is counted the same way as on the dashboard: an order that is
 * not cancelled and has a verified payment.
 *
 * Expenses are the recorded expenses plus received inventory purchases.
 */
class FinanceService
{
    public const ROWS = 5;

    public const STATUSES = [
        'completed' => 'Completed',
        'pending' => 'Pending',
        'refunded' => 'Refunded',
        'rejected' => 'Rejected',
        'cancelled' => 'Cancelled',
    ];

    /** A sale is dated by its payment, or by the order if still unpaid. */
    private const SALE_DATE = 'COALESCE(payments.payment_date, orders.order_datetime)';

    /** Totals for the summary cards. The status filter does not apply here. */
    public function summary(array $filters): array
    {
        $sales = Order::query()
            ->join('payments', 'payments.order_id', '=', 'orders.order_id')
            ->where('orders.order_status', '!=', 'cancelled')
            ->where('payments.payment_status', 'verified');

        $row = $this->period($sales, 'payments.payment_date', $filters)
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

        // Refunds are deducted in the period they were given.
        $refundQuery = Refund::query()
            ->join('payments', 'payments.payment_id', '=', 'refunds.payment_id')
            ->join('orders', 'orders.order_id', '=', 'payments.order_id')
            ->where('orders.order_status', '!=', 'cancelled')
            ->where('payments.payment_status', 'verified');

        $refunds = $this->period($refundQuery, 'refunds.refund_date', $filters)
            ->groupBy('payments.payment_method')
            ->selectRaw('payments.payment_method, SUM(refunds.refund_amount) AS refunded')
            ->pluck('refunded', 'payment_method');

        $refundsTotal = (float) $refunds->sum();

        return [
            'order_count' => (int) $row->order_count,
            'revenue' => (float) $row->revenue - $refundsTotal,
            'cash' => (float) $row->cash - (float) $refunds->get('cash', 0),
            'gcash' => (float) $row->gcash - (float) $refunds->get('gcash', 0),
            'maya' => (float) $row->maya - (float) $refunds->get('maya', 0),
            'bank_transfer' => (float) $row->bank_transfer - (float) $refunds->get('bank_transfer', 0),
            'refunds_total' => $refundsTotal,
            'discounts' => (float) $row->discounts,
        ];
    }

    /**
     * How Total Revenue is made up: café and laundry sales, less discounts and
     * refunds. The total always equals the "revenue" figure of summary().
     *
     * @return array{cafe: float, laundry: float, discounts: float, refunds: float, total: float}
     */
    public function revenueBreakdown(array $filters, array $summary): array
    {
        $lines = Order::query()
            ->join('payments', 'payments.order_id', '=', 'orders.order_id')
            ->join('order_details', 'order_details.order_id', '=', 'orders.order_id')
            ->join('sellable_items', 'sellable_items.item_id', '=', 'order_details.item_id')
            ->where('orders.order_status', '!=', 'cancelled')
            ->where('payments.payment_status', 'verified');

        $sales = $this->period($lines, 'payments.payment_date', $filters)
            ->groupBy('sellable_items.item_type')
            ->selectRaw('sellable_items.item_type, COALESCE(SUM(order_details.line_total), 0) AS total')
            ->pluck('total', 'item_type');

        return [
            'cafe' => (float) $sales->get('cafe', 0),
            'laundry' => (float) $sales->get('laundry', 0),
            'discounts' => $summary['discounts'],
            'refunds' => $summary['refunds_total'],
            'total' => $summary['revenue'],
        ];
    }

    /** Expense totals per category, biggest first. */
    public function expensesByCategory(array $filters): Collection
    {
        return $this->expenses($filters)
            ->reorder()
            ->groupBy('category')
            ->selectRaw('category, SUM(amount) AS total, COUNT(*) AS entries')
            ->orderByDesc('total')
            ->orderBy('category')
            ->get();
    }

    /**
     * Revenue, expenses and net cash flow only. The dashboard uses this, so
     * its figures always match the Finance Report.
     *
     * @return array{revenue: float, expenses: float, net: float, order_count: int}
     */
    public function snapshot(array $filters): array
    {
        $summary = $this->summary($filters);
        $expenses = (float) $this->expenses($filters)->reorder()->sum('amount');

        return [
            'revenue' => $summary['revenue'],
            'expenses' => $expenses,
            'net' => $summary['revenue'] - $expenses,
            'order_count' => $summary['order_count'],
        ];
    }

    /** "Café", "Laundry" or "Café + Laundry". The logs show this, not the item names. */
    public static function service(Order $order): string
    {
        return $order->orderDetails
            ->map(fn ($detail) => $detail->sellableItem?->item_type === 'laundry' ? 'Laundry' : 'Café')
            ->unique()
            ->sort()
            ->implode(' + ') ?: '—';
    }

    /** Recorded expenses and received purchases as one list. */
    public function expenses(array $filters): QueryBuilder
    {
        $expenses = Expense::query()
            ->join('expense_categories', 'expense_categories.expense_category_id', '=', 'expenses.expense_category_id')
            ->selectRaw("
                expenses.expense_date AS entry_date,
                expenses.expense_description AS description,
                NULL AS purchase_id,
                expenses.expense_id AS expense_id,
                expenses.expense_category_id AS expense_category_id,
                expense_categories.category_name AS category,
                NULL AS source,
                expenses.amount AS amount
            ");

        $purchases = Purchase::query()
            ->leftJoin('suppliers', 'suppliers.supplier_id', '=', 'purchases.supplier_id')
            ->where('purchases.purchase_status', 'received')
            ->selectRaw("
                purchases.purchase_date AS entry_date,
                NULL AS description,
                purchases.purchase_id AS purchase_id,
                NULL AS expense_id,
                NULL AS expense_category_id,
                'Inventory Purchase' AS category,
                COALESCE(suppliers.supplier_name, purchases.source_name) AS source,
                purchases.total_amount AS amount
            ");

        $this->period($expenses, 'expenses.expense_date', $filters);
        $this->period($purchases, 'purchases.purchase_date', $filters);

        return DB::query()
            ->fromSub($expenses->toBase()->unionAll($purchases->toBase()), 'entries')
            ->orderByDesc('entry_date');
    }

    public function sales(array $filters): EloquentBuilder
    {
        $query = Order::query()
            ->select('orders.*')
            ->leftJoin('payments', 'payments.order_id', '=', 'orders.order_id')
            ->with(['payment.refunds', 'discount', 'orderDetails.sellableItem']);

        $this->period($query, DB::raw(self::SALE_DATE), $filters);

        $hasRefund = fn ($refund) => $refund->selectRaw('1')
            ->from('refunds')
            ->whereColumn('refunds.payment_id', 'payments.payment_id');

        match ($filters['status'] ?? null) {
            'completed' => $query->where('orders.order_status', '!=', 'cancelled')
                ->where('payments.payment_status', 'verified')
                ->whereNotExists($hasRefund),
            'refunded' => $query->where('orders.order_status', '!=', 'cancelled')
                ->whereExists($hasRefund),
            'pending' => $query->where('orders.order_status', '!=', 'cancelled')
                ->where(fn ($q) => $q->whereNull('payments.payment_status')
                    ->orWhere('payments.payment_status', 'pending')),
            'rejected' => $query->where('orders.order_status', '!=', 'cancelled')
                ->where('payments.payment_status', 'rejected'),
            'cancelled' => $query->where('orders.order_status', 'cancelled'),
            default => null,
        };

        return $query
            ->orderByRaw(self::SALE_DATE . ' DESC')
            ->orderByDesc('orders.order_id');
    }

    /**
     * Discount log: every order that was given a discount, with who rang it up.
     * Uses the same date filters as the sales log.
     */
    public function discounts(array $filters): EloquentBuilder
    {
        $query = Order::query()
            ->select('orders.*')
            ->leftJoin('payments', 'payments.order_id', '=', 'orders.order_id')
            ->with(['payment.refunds', 'processedBy'])
            ->where('orders.discount_amount', '>', 0);

        $this->period($query, DB::raw(self::SALE_DATE), $filters);

        return $query
            ->orderByRaw(self::SALE_DATE . ' DESC')
            ->orderByDesc('orders.order_id');
    }

    /** The label shown in the Status column. */
    public static function status(Order $order): string
    {
        if ($order->order_status === 'cancelled') {
            return 'Cancelled';
        }

        $payment = $order->payment;

        if (! $payment || $payment->payment_status === 'pending') {
            return 'Pending';
        }

        if ($payment->payment_status === 'rejected') {
            return 'Rejected';
        }

        $refunded = (float) $payment->refunds->sum('refund_amount');

        if ($refunded <= 0) {
            return 'Completed';
        }

        return $refunded >= (float) $order->total_amount ? 'Refunded' : 'Partly Refunded';
    }

    /** The reason typed when the order was cancelled. It is kept in the order notes. */
    public static function cancelReason(Order $order): ?string
    {
        if ($order->order_status !== 'cancelled') {
            return null;
        }

        return preg_match('/.*\[Cancelled: (.+)\]\s*$/su', (string) $order->notes, $match) ? $match[1] : null;
    }

    /** Years that have records, newest first. */
    public function years(): array
    {
        $first = collect([
            Order::min('order_datetime'),
            Expense::min('expense_date'),
            Purchase::min('purchase_date'),
        ])->filter()->map(fn ($date) => Carbon::parse($date)->year)->min();

        $last = collect([
            Order::max('order_datetime'),
            Expense::max('expense_date'),
            Purchase::max('purchase_date'),
        ])->filter()->map(fn ($date) => Carbon::parse($date)->year)->max();

        return range(max($last ?? now()->year, now()->year), min($first ?? now()->year, now()->year));
    }

    /** Applies the year, month and date range filters. */
    private function period(EloquentBuilder $query, mixed $column, array $filters): EloquentBuilder
    {
        return $query
            ->when($filters['year'] ?? null, fn ($q, $year) => $q->whereYear($column, $year))
            ->when($filters['month'] ?? null, fn ($q, $month) => $q->whereMonth($column, $month))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate($column, '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate($column, '<=', $to));
    }
}