@php
$editing = isset($ingredient);

$selectedItem = (string) old(
'inventory_item_id',
$ingredient->inventory_item_id ?? ''
);

if ($editing) {
$selectedItem = (string) $ingredient->inventory_item_id;
}

$selectedUnit = (string) old(
'unit_id',
$ingredient->unit_id ?? ''
);
@endphp

<div
    class="space-y-5"
    x-data="{
        itemId: @js($selectedItem),
        unitId: @js($selectedUnit),
        unitMap: @js($unitMap),

        get availableUnits() {
            return this.unitMap[this.itemId] || [];
        },

        changeItem() {
            this.unitId = this.availableUnits[0]?.id || '';
        }
    }">

    {{-- Inventory Item --}}

    <div>

        <x-input-label
            for="inventory_item_id"
            value="Inventory Ingredient" />

        @if ($editing)

        <x-text-input
            type="text"
            class="mt-1 block w-full bg-gray-100"
            :value="$ingredient->inventoryItem->item_name"
            disabled />

        @else

        <select
            id="inventory_item_id"
            name="inventory_item_id"
            x-searchable
            x-model="itemId"
            @change="changeItem()"
            class="mt-1 block w-full rounded-md border-gray-300"
            required>

            <option value="">
                Select inventory item
            </option>

            @foreach ($inventoryItems as $item)

            <option value="{{ $item->inventory_item_id }}">
                {{ $item->item_name }}
                ({{ $item->baseUnit->abbreviation }})
            </option>

            @endforeach

        </select>

        @endif

        <x-input-error
            :messages="$errors->get('inventory_item_id')"
            class="mt-2" />

    </div>

    {{-- Quantity --}}

    <div>

        <x-input-label
            for="quantity_required"
            value="Quantity Required" />

        <x-text-input
            id="quantity_required"
            name="quantity_required"
            type="number"
            class="mt-1 block w-full"
            :value="old('quantity_required', $ingredient->quantity_required ?? '')"
            min="0.0001"
            max="99999999999.9999"
            step="0.0001"
            required />

        <p class="mt-2 text-sm text-gray-500">
            Additional ingredient consumption for one modifier.
        </p>

        <x-input-error
            :messages="$errors->get('quantity_required')"
            class="mt-2" />

    </div>

    {{-- Measurement Unit --}}

    <div>

        <x-input-label
            for="unit_id"
            value="Measurement Unit" />

        <select
            id="unit_id"
            name="unit_id"
            x-model="unitId"
            class="mt-1 block w-full rounded-md border-gray-300"
            :disabled="!itemId"
            required>

            <option value="">
                Select measurement unit
            </option>

            <template
                x-for="unit in availableUnits"
                :key="unit.id">

                <option
                    :value="unit.id"
                    x-text="unit.label"></option>

            </template>

        </select>

        <p class="mt-2 text-sm text-gray-500">
            Only the base unit and configured conversions are available.
        </p>

        <x-input-error
            :messages="$errors->get('unit_id')"
            class="mt-2" />

    </div>

    {{-- Actions --}}

    <div class="flex items-center gap-4">

        <x-primary-button>
            {{ $editing ? 'Update Ingredient' : 'Add Ingredient' }}
        </x-primary-button>

        @if ($editing)

        <a
            href="{{ route('inventory.modifier-options.ingredients.index', $option) }}"
            class="text-sm text-gray-600 hover:underline">
            Cancel
        </a>

        @endif

    </div>

</div>