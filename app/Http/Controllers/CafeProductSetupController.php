<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCafeProductSetupRequest;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use App\Models\MenuItem;
use App\Models\Recipe;
use App\Models\SellableItem;
use App\Services\UnitConversionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CafeProductSetupController extends Controller
{
    public function create()
    {
        $menuItems = MenuItem::where('is_active', true)
            ->orderBy('menu_item_name')
            ->get();

        $menuCategories = MenuItem::query()
            ->select('category')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $inventoryItems = InventoryItem::where('is_active', true)
            ->with(['baseUnit', 'unitConversions.fromUnit'])
            ->orderBy('item_name')
            ->get();

        $inventoryOptions = $inventoryItems->map(fn ($item) => [
            'id' => $item->inventory_item_id,
            'name' => $item->item_name,
            'units' => UnitConversionService::unitOptions($item),
        ])->values();

        $inventoryCategories = InventoryCategory::orderBy('category_name')->get();
        $measurementUnits = MeasurementUnit::orderBy('unit_name')->get();

        return view('inventory.product-setup.create', [
            'menuItems' => $menuItems,
            'menuCategories' => $menuCategories,
            'inventoryOptions' => $inventoryOptions,
            'inventoryCategories' => $inventoryCategories,
            'measurementUnits' => $measurementUnits,
        ]);
    }

    public function store(
        StoreCafeProductSetupRequest $request,
        UnitConversionService $conversionService
    ) {
        $data = $request->validated();

        $result = DB::transaction(function () use ($data, $conversionService) {
            if ($data['menu_mode'] === 'existing') {
                $menuItem = MenuItem::whereKey($data['menu_item_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!$menuItem->is_active) {
                    throw ValidationException::withMessages([
                        'menu_item_id' => 'The selected menu item is inactive.',
                    ]);
                }
            } else {
                $menuItem = MenuItem::create([
                    'menu_item_name' => $data['menu_item_name'],
                    'category' => $data['category'],
                    'description' => $data['description'] ?? null,
                    'is_active' => true,
                ]);
            }

            $productCount = 0;
            $activeRecipeCount = 0;

            foreach ($data['variants'] as $vIndex => $variant) {
                $includeRecipe = (bool) ($variant['include_recipe'] ?? false);
                $ingredients = array_values($variant['ingredients'] ?? []);

                if ($includeRecipe && count($ingredients) === 0) {
                    throw ValidationException::withMessages([
                        "variants.{$vIndex}.ingredients" =>
                        "Add at least one ingredient for {$variant['item_name']}, or uncheck 'Include & activate recipe now'.",
                    ]);
                }

                $product = SellableItem::create([
                    'menu_item_id' => $menuItem->menu_item_id,
                    'item_name' => $variant['item_name'],
                    'item_type' => 'cafe',
                    'current_price' => $variant['current_price'],
                    'counts_as_load' => false,
                    'counts_as_piece' => false,
                    'is_active' => true,
                ]);
                $productCount++;

                if (!$includeRecipe) {
                    continue;
                }

                $seenInventoryIds = [];
                $validatedIngredients = [];

                foreach ($ingredients as $iIndex => $ingredient) {
                    $inventoryId = (int) $ingredient['inventory_item_id'];

                    if (in_array($inventoryId, $seenInventoryIds, true)) {
                        throw ValidationException::withMessages([
                            "variants.{$vIndex}.ingredients.{$iIndex}.inventory_item_id" =>
                            'Duplicate ingredient in the same recipe.',
                        ]);
                    }
                    $seenInventoryIds[] = $inventoryId;

                    $inventoryItem = InventoryItem::whereKey($inventoryId)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if (!$inventoryItem->is_active) {
                        throw ValidationException::withMessages([
                            "variants.{$vIndex}.ingredients.{$iIndex}.inventory_item_id" =>
                            "{$inventoryItem->item_name} is inactive.",
                        ]);
                    }

                    try {
                        $conversionService->convertToBase(
                            $inventoryItem,
                            (int) $ingredient['unit_id'],
                            $ingredient['quantity_required']
                        );
                    } catch (\InvalidArgumentException | \DomainException $e) {
                        throw ValidationException::withMessages([
                            "variants.{$vIndex}.ingredients.{$iIndex}.quantity_required" =>
                            $e->getMessage(),
                        ]);
                    }

                    $validatedIngredients[] = [
                        'inventory_item_id' => $inventoryItem->inventory_item_id,
                        'quantity_required' => $ingredient['quantity_required'],
                        'unit_id' => (int) $ingredient['unit_id'],
                    ];
                }

                $recipe = Recipe::create([
                    'item_id' => $product->item_id,
                    'recipe_name' => $variant['recipe_name'],
                    'is_active' => true,
                ]);

                $recipe->ingredients()->createMany($validatedIngredients);
                $activeRecipeCount++;
            }

            return [
                'menu_name' => $menuItem->menu_item_name,
                'products' => $productCount,
                'recipes' => $activeRecipeCount,
            ];
        });

        $recipePart = $result['recipes'] > 0
            ? " with {$result['recipes']} active recipe(s) — ready for POS."
            : ' (configure recipes when ready).';

        return redirect()
            ->route('inventory.sellable-items.index')
            ->with(
                'success',
                "Saved \"{$result['menu_name']}\" ({$result['products']} café product(s)){$recipePart}"
            );
    }
}
