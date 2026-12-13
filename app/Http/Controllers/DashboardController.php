<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(DashboardService $dashboard): View
    {
        $hour = now()->hour;

        $greeting = match (true) {
            $hour < 12 => 'Good Morning',
            $hour < 18 => 'Good Afternoon',
            default => 'Good Evening',
        };

        try {
            $data = [
                'summary' => $dashboard->summary(),
                'revenueTrend' => $dashboard->revenueTrend(7),
                'allTimeRevenue' => $dashboard->allTimeRevenueTrend(),
                'topProductsToday' => $dashboard->topProductsShare(1, 5),
                'topProductsWeek' => $dashboard->topProductsShare(7, 5),
                'topProductsAllTime' => $dashboard->topProductsShare(null, 5),
                'channelSplit' => $dashboard->channelBreakdown(),
                'bestSellers' => $dashboard->bestSellers(),
                'inventory' => $dashboard->inventory(),
                'lowStock' => $dashboard->lowStock(),
                'outOfStock' => $dashboard->outOfStockCount(),
                'salesLog' => $dashboard->salesLog(),
                'loadError' => false,
            ];
        } catch (QueryException $e) {
            report($e);

            $data = [
                'summary' => array_fill_keys(
                    ['order_count', 'revenue', 'cash', 'gcash', 'maya', 'bank_transfer', 'refunds_total', 'discounts', 'average'],
                    0.0
                ),
                'revenueTrend' => ['days' => [], 'total' => 0.0, 'average' => 0.0, 'max' => 0.0],
                'allTimeRevenue' => ['months' => [], 'total' => 0.0, 'average' => 0.0, 'max' => 0.0, 'orders' => 0],
                'topProductsToday' => ['items' => [], 'total_sold' => 0, 'total_sold_label' => '0', 'total_revenue' => 0.0],
                'topProductsWeek' => ['items' => [], 'total_sold' => 0, 'total_sold_label' => '0', 'total_revenue' => 0.0],
                'topProductsAllTime' => ['items' => [], 'total_sold' => 0, 'total_sold_label' => '0', 'total_revenue' => 0.0],
                'channelSplit' => ['cafe' => 0.0, 'laundry' => 0.0, 'total' => 0.0, 'cafe_pct' => 0.0, 'laundry_pct' => 0.0],
                'bestSellers' => collect(),
                'inventory' => new LengthAwarePaginator([], 0, DashboardService::LIST_ROWS),
                'lowStock' => new LengthAwarePaginator([], 0, DashboardService::LIST_ROWS),
                'outOfStock' => 0,
                'salesLog' => new LengthAwarePaginator([], 0, DashboardService::LOG_ROWS),
                'loadError' => true,
            ];
        }

        return view('dashboard', $data + ['greeting' => $greeting]);
    }
}
