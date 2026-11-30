<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use App\Models\InventoryItem;
use App\Models\InventoryCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LowStockController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'category_id' => [
                'nullable',
                'integer',
                'exists:inventory_categories,category_id',
            ],
            'stock_status' => [
                'nullable',
                Rule::in(['out', 'low', 'sufficient']),
            ],
        ]);

        $baseQuery = InventoryItem::where('is_active', true);

        // Overall stock summary.
        $summary = [
            'total' => (clone $baseQuery)->count(),

            'out' => (clone $baseQuery)
                ->where('current_stock', 0)
                ->count(),

            'low' => (clone $baseQuery)
                ->where('current_stock', '>', 0)
                ->whereColumn('current_stock', '<=', 'reorder_level')
                ->count(),

            'sufficient' => (clone $baseQuery)
                ->whereColumn('current_stock', '>', 'reorder_level')
                ->count(),
        ];

        $query = (clone $baseQuery)->with([
            'category',
            'baseUnit',
        ]);

        // Search by inventory item.
        if (!empty($filters['search'])) {
            $query->where(
                'item_name',
                'like',
                '%' . $filters['search'] . '%'
            );
        }

        // Filter by category.
        if (!empty($filters['category_id'])) {
            $query->where(
                'category_id',
                $filters['category_id']
            );
        }

        // Filter by stock status.
        switch ($filters['stock_status'] ?? null) {
            case 'out':
                $query->where('current_stock', 0);
                break;

            case 'low':
                $query->where('current_stock', '>', 0)
                    ->whereColumn(
                        'current_stock',
                        '<=',
                        'reorder_level'
                    );
                break;

            case 'sufficient':
                $query->whereColumn(
                    'current_stock',
                    '>',
                    'reorder_level'
                );
                break;
        }

        // Download PDF: every matching row, urgent items first.
        if ($request->routeIs('inventory.low-stock.print')) {
            $quantity = fn ($value, $item) => DashboardService::quantity($value) . ' ' . $item->baseUnit->abbreviation;

            return view('inventory.print', [
                'title' => 'Low Stock Monitoring',
                'applied' => [
                    'Search' => $filters['search'] ?? null,
                    'Category' => InventoryCategory::find($filters['category_id'] ?? null)?->category_name,
                    'Stock status' => [
                        'out' => 'Out of Stock',
                        'low' => 'Low Stock',
                        'sufficient' => 'Sufficient Stock',
                    ][$filters['stock_status'] ?? ''] ?? null,
                ],
                'cards' => [
                    'Active Items' => $summary['total'],
                    'Out of Stock' => $summary['out'],
                    'Low Stock' => $summary['low'],
                    'Sufficient Stock' => $summary['sufficient'],
                ],
                'columns' => ['Inventory Item', 'Category', 'Current Stock', 'Reorder Level', 'Stock Status'],
                'rows' => $query
                    ->orderByRaw('CASE WHEN current_stock = 0 THEN 1 WHEN current_stock <= reorder_level THEN 2 ELSE 3 END')
                    ->orderBy('item_name')
                    ->get()
                    ->map(fn ($item) => [
                        $item->item_name,
                        $item->category->category_name,
                        $quantity($item->current_stock, $item),
                        $quantity($item->reorder_level, $item),
                        $item->current_stock == 0 ? 'Out of Stock' : ($item->isLowStock() ? 'Low Stock' : 'Sufficient Stock'),
                    ]),
            ]);
        }

        // Prioritize items requiring replenishment.
        $items = $query->orderByRaw("
            CASE
                WHEN current_stock = 0 THEN 1
                WHEN current_stock <= reorder_level THEN 2
                ELSE 3
            END
        ")
            ->orderBy('item_name')
            ->paginate(15)
            ->withQueryString();

        $categories = InventoryCategory::orderBy(
            'category_name'
        )->get();

        return view('inventory.low-stock.index', [
            'items' => $items,
            'categories' => $categories,
            'summary' => $summary,
        ]);
    }
}
