<?php

namespace App\Services;

use App\Models\AreaBudget;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class BudgetService
{
    public const AREAS = ['cafe', 'laundry'];

    /**
     * Start and end of the budget period that contains $now.
     * Weekly runs Monday to Sunday; monthly runs the calendar month.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function period(string $period, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();

        return $period === 'weekly'
            ? [$now->startOfWeek(CarbonImmutable::MONDAY), $now->endOfWeek(CarbonImmutable::SUNDAY)]
            : [$now->startOfMonth(), $now->endOfMonth()];
    }

    /**
     * Money spent in an area during [$from, $to]: line totals of RECEIVED
     * purchases, by purchase date, for items whose category belongs to the area.
     */
    public function used(string $area, CarbonImmutable $from, CarbonImmutable $to): string
    {
        $total = DB::table('purchase_details as pd')
            ->join('purchases as p', 'p.purchase_id', '=', 'pd.purchase_id')
            ->join('inventory_items as i', 'i.inventory_item_id', '=', 'pd.inventory_item_id')
            ->join('inventory_categories as c', 'c.category_id', '=', 'i.category_id')
            ->where('p.purchase_status', 'received')
            ->where('c.area', $area)
            ->whereBetween('p.purchase_date', [$from, $to])
            ->sum('pd.line_total');

        return number_format((float) $total, 2, '.', '');
    }

    /**
     * One entry per area: budget, period dates, used, and left (negative when over).
     *
     * @return array<string, array<string, mixed>>
     */
    public function summary(?CarbonImmutable $now = null): array
    {
        $summary = [];

        foreach (AreaBudget::orderBy('budget_id')->get() as $budget) {
            [$from, $to] = $this->period($budget->period, $now);

            $used = (float) $this->used($budget->area, $from, $to);
            $amount = (float) $budget->amount;

            $summary[$budget->area] = [
                'area' => $budget->area,
                'label' => $budget->area === 'cafe' ? 'Café' : ucfirst($budget->area),
                'period' => $budget->period,
                'period_label' => $budget->period === 'weekly'
                    ? 'Weekly · ' . $from->format('M j') . ' – ' . $to->format('M j')
                    : 'Monthly · ' . $from->format('F Y'),
                'amount' => $amount,
                'used' => $used,
                'left' => round($amount - $used, 2),
                'percent' => $amount > 0
                    ? min(100, round($used / $amount * 100, 1))
                    : 0,
                'is_over' => $amount > 0 && $used > $amount,
                'is_set' => $amount > 0,
            ];
        }

        return $summary;
    }
}
