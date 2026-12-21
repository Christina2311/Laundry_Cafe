<?php

namespace App\Http\Controllers;

use App\Services\DashboardRange;
use App\Services\DashboardService;
use App\Services\FinanceService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $dashboard, FinanceService $finance): View
    {
        $hour = now()->hour;

        $greeting = match (true) {
            $hour < 12 => 'Good Morning',
            $hour < 18 => 'Good Afternoon',
            default => 'Good Evening',
        };

        // One date range for the whole page. The Finance Report links use it too.
        $range = DashboardRange::from($request->query('range'));

        try {
            $data = [
                'summary' => $finance->summary($range->filters()),
                'finance' => $finance->snapshot($range->filters()),
                'financeBefore' => $range->previousFilters() ? $finance->snapshot($range->previousFilters()) : null,
                'revenueTrend' => $dashboard->revenueTrend($range),
                'topProducts' => $dashboard->topProductsShare($range),
                'channelSplit' => $dashboard->channelBreakdown($range),
                'inventory' => $dashboard->inventory(),
                'lowStock' => $dashboard->lowStock(),
                'outOfStock' => $dashboard->outOfStockCount(),
                'loadError' => false,
            ];
        } catch (QueryException $e) {
            report($e);

            $data = [
                'summary' => array_fill_keys(
                    ['order_count', 'revenue', 'cash', 'gcash', 'maya', 'bank_transfer', 'refunds_total', 'discounts'],
                    0.0
                ),
                'finance' => ['revenue' => 0.0, 'expenses' => 0.0, 'net' => 0.0, 'order_count' => 0],
                'financeBefore' => null,
                'revenueTrend' => ['bars' => [], 'unit' => 'day', 'average' => 0.0, 'max' => 0.0, 'best' => null],
                'topProducts' => ['items' => [], 'total_sold' => 0, 'total_sold_label' => '0', 'total_revenue' => 0.0],
                'channelSplit' => ['cafe' => 0.0, 'laundry' => 0.0, 'total' => 0.0, 'cafe_pct' => 0.0, 'laundry_pct' => 0.0],
                'inventory' => new LengthAwarePaginator([], 0, DashboardService::LIST_ROWS),
                'lowStock' => new LengthAwarePaginator([], 0, DashboardService::LIST_ROWS),
                'outOfStock' => 0,
                'loadError' => true,
            ];
        }

        return view('dashboard', $data + [
            'greeting' => $greeting,
            'range' => $range,
        ]);
    }
}
