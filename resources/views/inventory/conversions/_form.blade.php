@php
$isEditing = isset($conversion);

$itemOptions = $isEditing
? collect([$conversion->inventoryItem])
: $items;

$unitOptions = $isEditing
? collect([$conversion->fromUnit])
: $units;

$itemOptions->each(fn ($item) => $item->loadMissing('baseUnit'));

$itemData = $itemOptions->mapWithKeys(fn ($item) => [
$item->inventory_item_id => [
'name' => $item->item_name,
'baseUnitId' => (string) $item->base_unit_id,
'baseUnit' => $item->baseUnit->abbreviation,
],
]);

$unitData = $unitOptions->mapWithKeys(fn ($unit) => [
$unit->unit_id => $unit->abbreviation,
]);
@endphp

<div class="jlc-form-stack"
    x-data="{
        items: @js($itemData),
        units: @js($unitData),

        itemId: @js((string) ($isEditing
            ? $conversion->inventory_item_id
            : old('inventory_item_id', ''))),

        fromUnitId: @js((string) ($isEditing
            ? $conversion->from_unit_id
            : old('from_unit_id', ''))),

        factor: @js((string) old(
            'conversion_factor',
            $conversion->conversion_factor ?? ''
        )),

        get baseUnit() {
            return this.items[this.itemId]?.baseUnit || '';
        },

        get sourceUnit() {
            return this.units[this.fromUnitId] || '';
        },

        get sameUnit() {
            return this.itemId
                && this.fromUnitId
                && this.items[this.itemId]?.baseUnitId === this.fromUnitId;
        }
    }">

    <div class="jlc-form-grid">
        {{-- Inventory Item --}}
        <div class="jlc-field is-full">
            <label for="inventory_item_id" class="jlc-field-label">
                <span>Inventory Item @unless($isEditing)<span class="is-req">*</span>@endunless</span>
            </label>

            @if ($isEditing)
            <div class="jlc-readonly">
                <span>{{ $conversion->inventoryItem->item_name }}</span>
                <span class="jlc-lock-pill">Locked</span>
            </div>
            @else
            <select
                x-searchable
                id="inventory_item_id"
                name="inventory_item_id"
                x-model="itemId"
                class="jlc-control"
                required>

                <option value="">Select Inventory Item</option>

                @foreach ($items as $item)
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

        {{-- Source Unit --}}
        <div class="jlc-field">
            <label for="from_unit_id" class="jlc-field-label">
                <span>From Measurement Unit @unless($isEditing)<span class="is-req">*</span>@endunless</span>
            </label>

            @if ($isEditing)
            <div class="jlc-readonly">
                <span>{{ $conversion->fromUnit->unit_name }} ({{ $conversion->fromUnit->abbreviation }})</span>
                <span class="jlc-lock-pill">Locked</span>
            </div>
            @else
            <select
                id="from_unit_id"
                name="from_unit_id"
                x-model="fromUnitId"
                class="jlc-control"
                required>

                <option value="">Select Source Unit</option>

                @foreach ($units as $unit)
                <option value="{{ $unit->unit_id }}">
                    {{ $unit->unit_name }} ({{ $unit->abbreviation }})
                </option>
                @endforeach

            </select>
            @endif

            <p class="jlc-field-hint">
                The unit used when purchasing or measuring the item.
            </p>

            @error('from_unit_id')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror

            <p x-show="sameUnit" class="jlc-field-error">
                The source unit cannot be the same as the base unit.
            </p>
        </div>

        {{-- Destination Base Unit --}}
        <div class="jlc-field">
            <label class="jlc-field-label">Destination Base Unit</label>

            <div class="jlc-readonly">
                <span x-text="baseUnit || 'Select an inventory item first'"></span>
                <span class="jlc-lock-pill">Auto</span>
            </div>

            <p class="jlc-field-hint">
                Automatically determined from the selected inventory item.
            </p>
        </div>

        {{-- Conversion Factor --}}
        <div class="jlc-field is-full">
            <label for="conversion_factor" class="jlc-field-label">
                <span>Conversion Factor <span class="is-req">*</span></span>
            </label>

            <input
                id="conversion_factor"
                name="conversion_factor"
                type="number"
                min="0.00000001"
                max="9999999999.99999999"
                step="0.00000001"
                x-model="factor"
                class="jlc-control"
                placeholder="e.g. 5000"
                required>

            <p class="jlc-field-hint">
                The quantity of base units contained in one source unit.
            </p>

            @error('conversion_factor')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Live Conversion Preview --}}
    <div class="jlc-info-box">
        <svg viewBox="0 0 24 24"><path d="m17 2 4 4-4 4"/><path d="M3 11v-1a4 4 0 0 1 4-4h14"/><path d="m7 22-4-4 4-4"/><path d="M21 13v1a4 4 0 0 1-4 4H3"/></svg>
        <div>
            <p class="jlc-info-title">Conversion Preview</p>

            <div x-show="itemId && fromUnitId && Number(factor) > 0 && !sameUnit"
                class="jlc-info-value">
                1 <span x-text="sourceUnit"></span>
                =
                <span x-text="factor"></span>
                <span x-text="baseUnit"></span>
            </div>

            <p x-show="!itemId || !fromUnitId || !(Number(factor) > 0) || sameUnit"
                class="jlc-field-hint mt-1">
                Complete the fields to preview the conversion.
            </p>

            <p class="jlc-field-hint mt-1">
                Creating or editing a conversion does not increase or decrease inventory stock.
            </p>
        </div>
    </div>

    {{-- Actions --}}
    <div class="jlc-form-actions">
        <a href="{{ route('inventory.conversions.index') }}" class="jlc-btn-secondary">
            Cancel
        </a>
        <button
            type="submit"
            x-bind:disabled="sameUnit"
            class="jlc-btn-primary">
            {{ $isEditing ? 'Save Changes' : 'Create Conversion' }}
        </button>
    </div>

</div>
