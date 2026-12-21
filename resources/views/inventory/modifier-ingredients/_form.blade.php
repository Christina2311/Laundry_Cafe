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
    class="jlc-form-stack"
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

    <div class="{{ $editing ? 'jlc-form-grid' : 'jlc-form-stack' }}">
        {{-- Inventory Item --}}
        <div class="jlc-field {{ $editing ? 'is-full' : '' }}">
            <label for="inventory_item_id" class="jlc-field-label">
                <span>Inventory Ingredient @unless($editing)<span class="is-req">*</span>@endunless</span>
            </label>

            @if ($editing)
            <div class="jlc-readonly">
                <span>{{ $ingredient->inventoryItem->item_name }}</span>
                <span class="jlc-lock-pill">Locked</span>
            </div>
            @else
            <select
                x-searchable
                id="inventory_item_id"
                name="inventory_item_id"
                x-model="itemId"
                @change="changeItem()"
                class="jlc-control"
                required>

                <option value="">Select inventory item</option>

                @foreach ($inventoryItems as $item)
                <option value="{{ $item->inventory_item_id }}">
                    {{ $item->item_name }} ({{ $item->baseUnit->abbreviation }})
                </option>
                @endforeach

            </select>
            @endif

            @error('inventory_item_id')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Quantity --}}
        <div class="jlc-field">
            <label for="quantity_required" class="jlc-field-label">
                <span>Quantity Required <span class="is-req">*</span></span>
            </label>

            <input
                id="quantity_required"
                name="quantity_required"
                type="number"
                class="jlc-control"
                value="{{ old('quantity_required', $ingredient->quantity_required ?? '') }}"
                min="0.0001"
                max="99999999999.9999"
                step="0.0001"
                required>

            <p class="jlc-field-hint">
                Additional ingredient consumption for one modifier.
            </p>

            @error('quantity_required')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Measurement Unit --}}
        <div class="jlc-field">
            <label for="unit_id" class="jlc-field-label">
                <span>Measurement Unit <span class="is-req">*</span></span>
            </label>

            <select
                id="unit_id"
                name="unit_id"
                x-model="unitId"
                class="jlc-control"
                :disabled="!itemId"
                required>

                <option value="">Select measurement unit</option>

                <template
                    x-for="unit in availableUnits"
                    :key="unit.id">
                    <option :value="unit.id" x-text="unit.label"></option>
                </template>

            </select>

            <p class="jlc-field-hint">
                Only the base unit and configured conversions are available.
            </p>

            @error('unit_id')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Actions --}}
    <div class="jlc-form-actions">
        @if ($editing)
        <a
            href="{{ route('inventory.modifier-options.ingredients.index', $option) }}"
            class="jlc-btn-secondary">
            Cancel
        </a>
        @endif

        <button type="submit" class="jlc-btn-primary">
            {{ $editing ? 'Update Ingredient' : 'Add Ingredient' }}
        </button>
    </div>

</div>
