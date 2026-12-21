<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use App\Services\UnitConversionService;
use App\Http\Requests\StoreInventoryItemRequest;
use App\Http\Requests\UpdateInventoryItemRequest;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use App\Models\UnitConversion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryItemController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'area' => ['nullable', 'in:cafe,laundry'],
            'category_id' => [
                'nullable',
                'integer',
                'exists:inventory_categories,category_id',
            ],
            'status' => ['nullable', 'in:0,1'],
            'stock' => ['nullable', 'in:low,available'],
        ]);

        $query = InventoryItem::with([
            'category',
            'baseUnit',
        ]);

        // Search inventory items.
        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where('item_name', 'like', "%{$search}%");
        }

        // Filter by category.
        if ($request->filled('category_id')) {
            $query->where(
                'category_id',
                $request->input('category_id')
            );
        }

        // Filter by area (taken from the item's category).
        if ($request->filled('area')) {
            $query->whereHas(
                'category',
                fn ($category) => $category->where('area', $request->input('area'))
            );
        }

        // Filter by active or inactive status.
        if ($request->filled('status')) {
            $query->where(
                'is_active',
                $request->input('status')
            );
        }

        // Filter by stock level.
        if ($request->input('stock') === 'low') {
            $query->whereColumn(
                'current_stock',
                '<=',
                'reorder_level'
            );
        }

        if ($request->input('stock') === 'available') {
            $query->whereColumn(
                'current_stock',
                '>',
                'reorder_level'
            );
        }

        // Download PDF: every matching row, using the same filters.
        if ($request->routeIs('inventory.items.print')) {
            $quantity = fn ($value, $item) => DashboardService::quantity($value) . ' ' . $item->baseUnit->abbreviation;

            return view('inventory.print', [
                'title' => 'Inventory Items',
                'applied' => [
                    'Search' => $request->input('search'),
                    'Area' => ['cafe' => 'Café', 'laundry' => 'Laundry'][$request->input('area')] ?? null,
                    'Category' => InventoryCategory::find($request->input('category_id'))?->category_name,
                    'Status' => ['1' => 'Active', '0' => 'Inactive'][$request->input('status')] ?? null,
                    'Stock level' => ['low' => 'Low Stock', 'available' => 'Above Reorder Level'][$request->input('stock')] ?? null,
                ],
                'columns' => ['Item Name', 'Area', 'Category', 'Current Stock', 'Reorder Level', 'Stock Level', 'Status'],
                'rows' => $query->orderBy('item_name')->get()->map(fn ($item) => [
                    $item->item_name,
                    $item->category->area === 'cafe' ? 'Café' : ucfirst($item->category->area),
                    $item->category->category_name,
                    $quantity($item->current_stock, $item),
                    $quantity($item->reorder_level, $item),
                    $item->current_stock == 0 ? 'Out of Stock' : ($item->isLowStock() ? 'Low Stock' : 'Sufficient'),
                    $item->is_active ? 'Active' : 'Inactive',
                ]),
            ]);
        }

        $items = $query
            ->orderBy('item_name')
            ->paginate(15)
            ->withQueryString();

        $categories = InventoryCategory::orderBy('category_name')
            ->get();

        return view(
            'inventory.items.index',
            compact('items', 'categories')
        );
    }

    public function create()
    {
        $categories = InventoryCategory::orderBy('category_name')
            ->get();

        $units = MeasurementUnit::orderBy('unit_name')
            ->get();

        return view(
            'inventory.items.create',
            compact('categories', 'units')
        );
    }

    public function store(StoreInventoryItemRequest $request)
    {
        $this->createItemWithOptionalConversion($request->validated());

        return redirect()
            ->route('inventory.items.index')
            ->with('success', 'Inventory item created successfully.');
    }

    public function quickStore(StoreInventoryItemRequest $request)
    {
        $item = $this->createItemWithOptionalConversion($request->validated());

        return response()->json([
            'id' => $item->inventory_item_id,
            'name' => $item->item_name,
            'units' => UnitConversionService::unitOptions($item),
        ], 201);
    }

    private function createItemWithOptionalConversion(array $validated): InventoryItem
    {
        return DB::transaction(function () use ($validated) {
            $item = new InventoryItem();

            $item->item_name = $validated['item_name'];
            $item->category_id = $validated['category_id'];
            $item->base_unit_id = $validated['base_unit_id'];
            $item->reorder_level = $validated['reorder_level'];

            // New inventory items always start at zero.
            $item->current_stock = 0;
            $item->is_active = true;

            $item->save();

            if (!empty($validated['has_conversion']) && !empty($validated['buying_unit_id']) && !empty($validated['conversion_factor'])) {
                UnitConversion::create([
                    'inventory_item_id' => $item->inventory_item_id,
                    'from_unit_id' => (int) $validated['buying_unit_id'],
                    'to_unit_id' => (int) $item->base_unit_id,
                    'conversion_factor' => $validated['conversion_factor'],
                ]);
            }

            return $item;
        });
    }

    public function edit(InventoryItem $inventory_item)
    {
        $item = $inventory_item;

        $categories = InventoryCategory::orderBy('category_name')
            ->get();

        $units = MeasurementUnit::orderBy('unit_name')
            ->get();

        return view(
            'inventory.items.edit',
            compact('item', 'categories', 'units')
        );
    }

    public function update(
        UpdateInventoryItemRequest $request,
        InventoryItem $inventory_item
    ) {
        $validated = $request->validated();

        DB::transaction(function () use ($inventory_item, $validated) {

            $item = InventoryItem::lockForUpdate()
                ->findOrFail($inventory_item->inventory_item_id);

            $baseUnitChanged = (int) $item->base_unit_id
                !== (int) $validated['base_unit_id'];

            // Protect the meaning of existing inventory quantities.
            if ($baseUnitChanged) {

                $references = [
                    'stock_movements',
                    'purchase_details',
                    'unit_conversions',
                    'recipe_ingredients',
                    'modifier_option_ingredients',
                    'service_consumables',
                ];

                if ($item->current_stock != 0) {
                    throw ValidationException::withMessages([
                        'base_unit_id' =>
                        'Cannot change the base unit while stock exists.',
                    ]);
                }

                foreach ($references as $table) {

                    if (DB::table($table)
                        ->where(
                            'inventory_item_id',
                            $item->inventory_item_id
                        )
                        ->exists()
                    ) {

                        throw ValidationException::withMessages([
                            'base_unit_id' =>
                            'This item is already in use. Its base unit cannot be changed.',
                        ]);
                    }
                }
            }

            $item->item_name = $validated['item_name'];
            $item->category_id = $validated['category_id'];
            $item->base_unit_id = $validated['base_unit_id'];
            $item->reorder_level = $validated['reorder_level'];

            $item->save();
        });

        return redirect()
            ->route('inventory.items.index')
            ->with('success', 'Inventory item updated successfully.');
    }

    public function updateStatus(
        Request $request,
        InventoryItem $inventory_item
    ) {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $isActive = (bool) $validated['is_active'];

        DB::transaction(function () use ($inventory_item, $isActive) {

            $item = InventoryItem::lockForUpdate()
                ->findOrFail($inventory_item->inventory_item_id);

            if (!$isActive && $item->current_stock != 0) {
                throw ValidationException::withMessages([
                    'is_active' =>
                    'Cannot deactivate an inventory item with remaining stock.',
                ]);
            }

            if (!$isActive) {
                $usedByRecipes = DB::table('recipe_ingredients as ri')
                    ->join('recipes as r', 'r.recipe_id', '=', 'ri.recipe_id')
                    ->join('sellable_items as s', 's.item_id', '=', 'r.item_id')
                    ->where('ri.inventory_item_id', $item->inventory_item_id)
                    ->where('r.is_active', true)
                    ->where('s.is_active', true)
                    ->pluck('s.item_name');

                $usedByModifiers = DB::table('modifier_option_ingredients as moi')
                    ->join('modifier_options as mo', 'mo.modifier_option_id', '=', 'moi.modifier_option_id')
                    ->join('modifier_groups as mg', 'mg.modifier_group_id', '=', 'mo.modifier_group_id')
                    ->join('sellable_items as s', 's.item_id', '=', 'mg.item_id')
                    ->where('moi.inventory_item_id', $item->inventory_item_id)
                    ->where('s.is_active', true)
                    ->pluck('s.item_name');

                $usedByServices = DB::table('service_consumables as sc')
                    ->join('sellable_items as s', 's.item_id', '=', 'sc.item_id')
                    ->where('sc.inventory_item_id', $item->inventory_item_id)
                    ->where('s.is_active', true)
                    ->pluck('s.item_name');

                $usedBy = $usedByRecipes
                    ->merge($usedByModifiers)
                    ->merge($usedByServices)
                    ->unique()
                    ->values();

                if ($usedBy->isNotEmpty()) {
                    $preview = $usedBy->take(3)->implode(', ') . ($usedBy->count() > 3 ? ' (+' . ($usedBy->count() - 3) . ' more)' : '');
                    throw ValidationException::withMessages([
                        'is_active' =>
                        "Cannot archive {$item->item_name} because it is used in active product(s): {$preview}. Deactivate or update those recipes/services first.",
                    ]);
                }
            }

            $item->is_active = $isActive;
            $item->save();
        });

        return redirect()
            ->route('inventory.items.index')
            ->with(
                'success',
                $isActive
                    ? 'Inventory item activated successfully.'
                    : 'Inventory item deactivated successfully.'
            );
    }
}
