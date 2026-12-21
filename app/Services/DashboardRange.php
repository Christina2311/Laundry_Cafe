<?php

namespace App\Services;

use App\Models\Payment;
use Carbon\Carbon;

/**
 * The date range picked at the top of the dashboard. Every sales and finance
 * figure on the page uses the same range.
 */
class DashboardRange
{
    public const OPTIONS = [
        'today' => 'Today',
        'week' => '7 Days',
        'month' => 'This Month',
        'year' => 'This Year',
        'all' => 'All Time',
    ];

    public const DEFAULT = 'today';

    private function __construct(
        public readonly string $key,
        public readonly ?Carbon $start,
        public readonly ?Carbon $end,
        public readonly ?Carbon $previousStart = null,
        public readonly ?Carbon $previousEnd = null,
    ) {
    }

    /** An unknown range falls back to Today. */
    public static function from(mixed $key): self
    {
        $key = is_string($key) && isset(self::OPTIONS[$key]) ? $key : self::DEFAULT;
        $now = now();

        return match ($key) {
            'today' => new self(
                $key,
                $now->copy()->startOfDay(),
                $now->copy()->endOfDay(),
                $now->copy()->subDay()->startOfDay(),
                $now->copy()->subDay()->endOfDay(),
            ),
            'week' => new self(
                $key,
                $now->copy()->subDays(6)->startOfDay(),
                $now->copy()->endOfDay(),
                $now->copy()->subDays(13)->startOfDay(),
                $now->copy()->subDays(7)->endOfDay(),
            ),
            // Compared with the same days of the month or year before.
            'month' => new self(
                $key,
                $now->copy()->startOfMonth(),
                $now->copy()->endOfMonth(),
                $now->copy()->subMonthNoOverflow()->startOfMonth(),
                $now->copy()->subMonthNoOverflow()->endOfDay(),
            ),
            'year' => new self(
                $key,
                $now->copy()->startOfYear(),
                $now->copy()->endOfYear(),
                $now->copy()->subYearNoOverflow()->startOfYear(),
                $now->copy()->subYearNoOverflow()->endOfDay(),
            ),
            'all' => new self($key, null, null),
        };
    }

    /** The same range as Finance Report filters. */
    public function filters(): array
    {
        return $this->start
            ? ['from' => $this->start->toDateString(), 'to' => $this->end->toDateString()]
            : [];
    }

    public function previousFilters(): ?array
    {
        return $this->previousStart
            ? ['from' => $this->previousStart->toDateString(), 'to' => $this->previousEnd->toDateString()]
            : null;
    }

    /** "Last 7 days", used inside the cards. */
    public function name(): string
    {
        return match ($this->key) {
            'today' => 'Today',
            'week' => 'Last 7 days',
            'month' => 'This month',
            'year' => 'This year',
            'all' => 'All time',
        };
    }

    /** "Dec 16 – 22, 2026", the dates behind the name. */
    public function dates(): string
    {
        return match ($this->key) {
            'today' => $this->start->format('M j, Y'),
            'week' => self::span($this->start, $this->end),
            'month' => $this->start->format('F Y'),
            'year' => 'January – ' . now()->format('F Y'),
            'all' => 'All recorded sales',
        };
    }

    public function previousDates(): ?string
    {
        if (! $this->previousStart) {
            return null;
        }

        return $this->key === 'today'
            ? 'yesterday'
            : self::span($this->previousStart, $this->previousEnd);
    }

    /** First day with a paid sale, for the All Time chart. */
    public static function firstSale(): ?Carbon
    {
        $first = Payment::query()
            ->join('orders', 'orders.order_id', '=', 'payments.order_id')
            ->where('orders.order_status', '!=', 'cancelled')
            ->where('payments.payment_status', 'verified')
            ->min('payments.payment_date');

        return $first ? Carbon::parse($first) : null;
    }

    private static function span(Carbon $start, Carbon $end): string
    {
        if ($start->isSameDay($end)) {
            return $start->format('M j, Y');
        }

        return match (true) {
            $start->year !== $end->year => $start->format('M j, Y') . ' – ' . $end->format('M j, Y'),
            $start->month !== $end->month => $start->format('M j') . ' – ' . $end->format('M j, Y'),
            default => $start->format('M j') . ' – ' . $end->format('j, Y'),
        };
    }
}
