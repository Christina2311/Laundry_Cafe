<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\ModifierOptionIngredient;
use App\Models\SellableItem;
use App\Services\UnitConversionService;
use App\Http\Requests\StoreModifierIngredientRequest;
use App\Http\Requests\UpdateModifierIngredientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Collection;

class ModifierIngredientController extends Controller
{
    public function __construct(
        private UnitConversionService $conversionService
    ) {}

    public function index(ModifierOption $modifier_option)
    {
        $this->ensureCafeOption($modifier_option);

        $ingredients = $modifier_option->ingredients()
            ->with([
                'inventoryItem.baseUnit',
                'unit',
            ])
            ->orderBy('modifier_ingredient_id')
            ->get();

        $inventoryItems = InventoryItem::where('is_active', true)
            ->with([
                'baseUnit',
                'unitConversions.fromUnit',
            ])
            ->orderBy('item_name')
            ->get();

        return view('inventory.modifier-ingredients.index', [
            'option' => $modifier_option,
            'ingredients' => $ingredients,
            'inventoryItems' => $inventoryItems,
            'unitMap' => $this->buildUnitMap($inventoryItems),
        ]);
    }

    public function store(
        StoreModifierIngredientRequest $request,
        ModifierOption $modifier_option
    ) {
        $data = $request->validated();

        DB::transaction(function () use (
            $modifier_option,
            $data
        ) {
            $option = $this->lockOption($modifier_option);

            $item = InventoryItem::lockForUpdate()
                ->findOrFail($data['inventory_item_id']);

            if (
                $option->ingredients()
                ->where(
                    'inventory_item_id',
                    $item->inventory_item_id
                )
                ->exists()
            ) {
                throw ValidationException::withMessages([
                    'inventory_item_id' =>
                    'This ingredient is already configured.',
                ]);
            }

            $this->conversionService->convertToBase(
                $item,
                (int) $data['unit_id'],
                (string) $data['quantity_required']
            );

            $option->ingredients()->create($data);
        });

        return redirect()
            ->route(
                'inventory.modifier-options.ingredients.index',
                $modifier_option
            )
            ->with('success', 'Modifier ingredient added.');
    }

    public function edit(
        ModifierOption $modifier_option,
        ModifierOptionIngredient $modifier_ingredient
    ) {
        $this->ensureCafeOption($modifier_option);

        $ingredient = $modifier_option->ingredients()
            ->with([
                'inventoryItem.baseUnit',
                'inventoryItem.unitConversions.fromUnit',
                'unit',
            ])
            ->findOrFail(
                $modifier_ingredient->modifier_ingredient_id
            );

        $inventoryItems = collect([
            $ingredient->inventoryItem,
        ]);

        return view('inventory.modifier-ingredients.edit', [
            'option' => $modifier_option,
            'ingredient' => $ingredient,
            'inventoryItems' => $inventoryItems,
            'unitMap' => $this->buildUnitMap($inventoryItems),
        ]);
    }

    public function update(
        UpdateModifierIngredientRequest $request,
        ModifierOption $modifier_option,
        ModifierOptionIngredient $modifier_ingredient
    ) {
        $data = $request->validated();

        DB::transaction(function () use (
            $modifier_option,
            $modifier_ingredient,
            $data
        ) {
            $option = $this->lockOption($modifier_option);

            $ingredient = $option->ingredients()
                ->lockForUpdate()
                ->findOrFail(
                    $modifier_ingredient->modifier_ingredient_id
                );

            $item = InventoryItem::lockForUpdate()
                ->findOrFail($ingredient->inventory_item_id);

            $this->conversionService->convertToBase(
                $item,
                (int) $data['unit_id'],
                (string) $data['quantity_required']
            );

            $ingredient->update($data);
        });

        return redirect()
            ->route(
                'inventory.modifier-options.ingredients.index',
                $modifier_option
            )
            ->with('success', 'Modifier ingredient updated.');
    }

    public function destroy(
        ModifierOption $modifier_option,
        ModifierOptionIngredient $modifier_ingredient
    ) {
        DB::transaction(function () use (
            $modifier_option,
            $modifier_ingredient
        ) {
            $option = $this->lockOption($modifier_option);

            $ingredient = $option->ingredients()
                ->lockForUpdate()
                ->findOrFail(
                    $modifier_ingredient->modifier_ingredient_id
                );

            $ingredient->delete();
        });

        return redirect()
            ->route(
                'inventory.modifier-options.ingredients.index',
                $modifier_option
            )
            ->with('success', 'Modifier ingredient removed.');
    }

    private function ensureCafeOption(
        ModifierOption $option
    ): void {
        $option->loadMissing('modifierGroup.sellableItem');

        abort_unless(
            $option->modifierGroup?->sellableItem?->item_type
                === 'cafe',
            404
        );
    }

    private function lockOption(
        ModifierOption $option
    ): ModifierOption {
        $option->loadMissing('modifierGroup');

        $product = SellableItem::lockForUpdate()
            ->findOrFail($option->modifierGroup->item_id);

        abort_unless(
            $product->item_type === 'cafe',
            404
        );

        $group = ModifierGroup::where(
            'item_id',
            $product->item_id
        )
            ->lockForUpdate()
            ->findOrFail($option->modifier_group_id);

        return $group->options()
            ->lockForUpdate()
            ->findOrFail($option->modifier_option_id);
    }

    private function buildUnitMap(Collection $inventoryItems): array
    {
        $map = [];

        foreach ($inventoryItems as $item) {
            $units = [
                [
                    'id' => (string) $item->base_unit_id,
                    'label' => $item->baseUnit->unit_name
                        . ' (' . $item->baseUnit->abbreviation . ')',
                ],
            ];

            foreach ($item->unitConversions as $conversion) {
                if (
                    (int) $conversion->to_unit_id
                    !== (int) $item->base_unit_id
                ) {
                    continue;
                }

                $units[] = [
                    'id' => (string) $conversion->from_unit_id,
                    'label' => $conversion->fromUnit->unit_name
                        . ' (' . $conversion->fromUnit->abbreviation . ')',
                ];
            }

            $map[(string) $item->inventory_item_id] = $units;
        }

        return $map;
    }
}
