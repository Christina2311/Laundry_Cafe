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
                    ['revenue', 'cash', 'gcash', 'discounts', 'average'],
                    0.0
                ),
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
