<?php

namespace App\Http\Controllers;

use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\SellableItem;
use App\Http\Requests\StoreModifierOptionRequest;
use App\Http\Requests\UpdateModifierOptionRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ModifierOptionController extends Controller
{
    public function index(ModifierGroup $modifier_group)
    {
        $this->ensureCafeGroup($modifier_group);

        $options = $modifier_group->options()
            ->withCount([
                'ingredients',
                'orderDetailModifiers',
            ])
            ->orderBy('option_name')
            ->paginate(15);

        return view(
            'inventory.modifier-options.index',
            [
                'group' => $modifier_group,
                'options' => $options,
            ]
        );
    }

    public function store(
        StoreModifierOptionRequest $request,
        ModifierGroup $modifier_group
    ) {
        $data = $request->validated();

        DB::transaction(function () use (
            $modifier_group,
            $data
        ) {
            $group = $this->lockGroup($modifier_group);

            $this->ensureUniqueName(
                $group,
                $data['option_name']
            );

            $group->options()->create($data);
        });

        return redirect()
            ->route(
                'inventory.modifier-groups.options.index',
                $modifier_group
            )
            ->with('success', 'Modifier option created.');
    }

    public function edit(
        ModifierGroup $modifier_group,
        ModifierOption $modifier_option
    ) {
        $this->ensureCafeGroup($modifier_group);

        $this->ensureBelongsToGroup(
            $modifier_group,
            $modifier_option
        );

        return view(
            'inventory.modifier-options.edit',
            [
                'group' => $modifier_group,
                'option' => $modifier_option,
            ]
        );
    }

    public function update(
        UpdateModifierOptionRequest $request,
        ModifierGroup $modifier_group,
        ModifierOption $modifier_option
    ) {
        $data = $request->validated();

        DB::transaction(function () use (
            $modifier_group,
            $modifier_option,
            $data
        ) {
            $group = $this->lockGroup($modifier_group);

            $option = $this->lockOption(
                $group,
                $modifier_option
            );

            $this->ensureUniqueName(
                $group,
                $data['option_name'],
                $option->modifier_option_id
            );

            // Preserve names referenced by historical sales.
            if (
                $option->option_name !== $data['option_name']
                && $option->orderDetailModifiers()->exists()
            ) {
                throw ValidationException::withMessages([
                    'option_name' =>
                    'Cannot rename an option used in existing orders.',
                ]);
            }

            $option->update($data);
        });

        return redirect()
            ->route(
                'inventory.modifier-groups.options.index',
                $modifier_group
            )
            ->with('success', 'Modifier option updated.');
    }

    public function destroy(
        ModifierGroup $modifier_group,
        ModifierOption $modifier_option
    ) {
        DB::transaction(function () use (
            $modifier_group,
            $modifier_option
        ) {
            $group = $this->lockGroup($modifier_group);

            $option = $this->lockOption(
                $group,
                $modifier_option
            );

            if ($option->orderDetailModifiers()->exists()) {
                throw ValidationException::withMessages([
                    'option' =>
                    'Cannot delete an option used in existing orders.',
                ]);
            }

            if ($option->ingredients()->exists()) {
                throw ValidationException::withMessages([
                    'option' =>
                    'Remove the configured ingredients before deleting this option.',
                ]);
            }

            $option->delete();
        });

        return redirect()
            ->route(
                'inventory.modifier-groups.options.index',
                $modifier_group
            )
            ->with('success', 'Modifier option deleted.');
    }

    private function ensureCafeGroup(
        ModifierGroup $group
    ): void {
        $group->loadMissing('sellableItem');

        abort_unless(
            $group->sellableItem?->item_type === 'cafe',
            404
        );
    }

    private function ensureBelongsToGroup(
        ModifierGroup $group,
        ModifierOption $option
    ): void {
        abort_unless(
            (int) $option->modifier_group_id
                === (int) $group->modifier_group_id,
            404
        );
    }

    private function lockGroup(
        ModifierGroup $group
    ): ModifierGroup {
        $product = SellableItem::lockForUpdate()
            ->findOrFail($group->item_id);

        abort_unless(
            $product->item_type === 'cafe',
            404
        );

        return ModifierGroup::where(
            'item_id',
            $product->item_id
        )
            ->lockForUpdate()
            ->findOrFail($group->modifier_group_id);
    }

    private function lockOption(
        ModifierGroup $group,
        ModifierOption $option
    ): ModifierOption {
        return $group->options()
            ->lockForUpdate()
            ->findOrFail($option->modifier_option_id);
    }

    private function ensureUniqueName(
        ModifierGroup $group,
        string $name,
        ?int $exceptId = null
    ): void {
        $query = $group->options()
            ->where('option_name', $name);

        if ($exceptId !== null) {
            $query->where(
                'modifier_option_id',
                '!=',
                $exceptId
            );
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'option_name' =>
                'This group already has an option with this name.',
            ]);
        }
    }
}
