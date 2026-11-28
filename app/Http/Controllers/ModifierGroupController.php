<?php

namespace App\Http\Controllers;

use App\Models\ModifierGroup;
use App\Models\SellableItem;
use App\Http\Requests\StoreModifierGroupRequest;
use App\Http\Requests\UpdateModifierGroupRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ModifierGroupController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'item_id' => ['nullable', 'integer'],
            'required' => ['nullable', 'in:0,1'],
        ]);

        $query = ModifierGroup::with('sellableItem')
            ->withCount('options')
            ->whereHas('sellableItem', function ($query) {
                $query->where('item_type', 'cafe');
            });

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($query) use ($search) {
                $query->where(
                    'group_name',
                    'like',
                    "%{$search}%"
                )->orWhereHas(
                    'sellableItem',
                    function ($query) use ($search) {
                        $query->where(
                            'item_name',
                            'like',
                            "%{$search}%"
                        );
                    }
                );
            });
        }

        if ($request->filled('item_id')) {
            $query->where('item_id', $request->item_id);
        }

        if ($request->filled('required')) {
            $query->where(
                'is_required',
                $request->required
            );
        }

        $groups = $query
            ->orderBy('group_name')
            ->paginate(15)
            ->withQueryString();

        $products = $this->getProducts();

        return view(
            'inventory.modifier-groups.index',
            compact('groups', 'products')
        );
    }

    public function create(Request $request)
    {
        $products = $this->getProducts();

        $selectedItemId = $request->query('item_id');

        return view(
            'inventory.modifier-groups.create',
            compact('products', 'selectedItemId')
        );
    }

    public function store(StoreModifierGroupRequest $request)
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $product = SellableItem::lockForUpdate()
                ->findOrFail($data['item_id']);

            abort_unless(
                $product->item_type === 'cafe',
                404
            );

            $this->ensureUniqueName(
                $product->item_id,
                $data['group_name']
            );

            ModifierGroup::create($data);
        });

        return redirect()
            ->route('inventory.modifier-groups.index')
            ->with('success', 'Modifier group created.');
    }

    public function edit(ModifierGroup $modifier_group)
    {
        $modifier_group->load('sellableItem');

        abort_unless(
            $modifier_group->sellableItem?->item_type
                === 'cafe',
            404
        );

        return view(
            'inventory.modifier-groups.edit',
            ['group' => $modifier_group]
        );
    }

    public function update(
        UpdateModifierGroupRequest $request,
        ModifierGroup $modifier_group
    ) {
        $data = $request->validated();

        DB::transaction(function () use (
            $modifier_group,
            $data
        ) {
            $product = SellableItem::lockForUpdate()
                ->findOrFail($modifier_group->item_id);

            abort_unless(
                $product->item_type === 'cafe',
                404
            );

            $group = ModifierGroup::lockForUpdate()
                ->findOrFail(
                    $modifier_group->modifier_group_id
                );

            $this->ensureUniqueName(
                $product->item_id,
                $data['group_name'],
                $group->modifier_group_id
            );

            $group->update($data);
        });

        return redirect()
            ->route('inventory.modifier-groups.index')
            ->with('success', 'Modifier group updated.');
    }

    public function destroy(ModifierGroup $modifier_group)
    {
        DB::transaction(function () use ($modifier_group) {
            $product = SellableItem::lockForUpdate()
                ->findOrFail($modifier_group->item_id);

            abort_unless(
                $product->item_type === 'cafe',
                404
            );

            $group = ModifierGroup::lockForUpdate()
                ->findOrFail(
                    $modifier_group->modifier_group_id
                );

            if ($group->options()->exists()) {
                throw ValidationException::withMessages([
                    'group' =>
                    'Cannot delete a group containing options.',
                ]);
            }

            $group->delete();
        });

        return redirect()
            ->route('inventory.modifier-groups.index')
            ->with('success', 'Modifier group deleted.');
    }

    private function getProducts()
    {
        return SellableItem::where('item_type', 'cafe')
            ->orderBy('item_name')
            ->get();
    }

    private function ensureUniqueName(
        int $itemId,
        string $name,
        ?int $exceptId = null
    ): void {
        $query = ModifierGroup::where('item_id', $itemId)
            ->where('group_name', $name);

        if ($exceptId !== null) {
            $query->where(
                'modifier_group_id',
                '!=',
                $exceptId
            );
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'group_name' =>
                'This product already has a group with this name.',
            ]);
        }
    }
}
