@php
$isEditing = isset($item);
$unitMeta = $units->mapWithKeys(fn ($u) => [
    (string) $u->unit_id => [
        'name' => $u->unit_name,
        'abbr' => $u->abbreviation,
    ],
]);
@endphp

<div class="jlc-form-stack"
    x-data="{
        unitMeta: @js($unitMeta),
        baseUnitId: @js((string) old('base_unit_id', $item->base_unit_id ?? '')),
        hasConversion: @js((bool) old('has_conversion', false)),
        buyingUnitId: @js((string) old('buying_unit_id', '')),
        factor: @js((string) old('conversion_factor', '')),
        bulkAbbrs: ['btl', 'pack', 'box', 'gal', 'roll', 'bag', 'kg', 'L'],
        get baseAbbr() {
            return this.unitMeta[this.baseUnitId]?.abbr || 'unit';
        },
        get buyingLabel() {
            const u = this.unitMeta[this.buyingUnitId];
            return u ? `${u.name} (${u.abbr})` : 'container';
        },
        get isBulkBase() {
            return this.bulkAbbrs.includes(this.unitMeta[this.baseUnitId]?.abbr || '');
        },
    }">

    <div class="jlc-form-grid">
        {{-- Item Name --}}
        <div class="jlc-field is-full">
            <label for="item_name" class="jlc-field-label">
                <span>Inventory Item Name <span class="is-req">*</span></span>
            </label>

            <input
                id="item_name"
                name="item_name"
                type="text"
                class="jlc-control"
                value="{{ old('item_name', $item->item_name ?? '') }}"
                placeholder="e.g. Caramel Syrup"
                maxlength="150"
                required
                autofocus>

            @error('item_name')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Category --}}
        <div class="jlc-field">
            <label for="category_id" class="jlc-field-label">
                <span>Inventory Category <span class="is-req">*</span></span>
            </label>

            <select
                id="category_id"
                name="category_id"
                class="jlc-control"
                required>

                <option value="">Select Category</option>

                @foreach ($categories as $category)
                <option value="{{ $category->category_id }}"
                    @selected(old('category_id', $item->category_id ?? '') == $category->category_id)>
                    {{ $category->category_name }}
                </option>
                @endforeach

            </select>

            @error('category_id')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Base Measurement Unit --}}
        <div class="jlc-field">
            <label for="base_unit_id" class="jlc-field-label">
                <span>Base Measurement Unit <span class="is-req">*</span></span>
            </label>

            <select
                id="base_unit_id"
                name="base_unit_id"
                x-model="baseUnitId"
                class="jlc-control"
                required>

                <option value="">Select Base Unit</option>

                @foreach ($units as $unit)
                <option value="{{ $unit->unit_id }}"
                    @selected(old('base_unit_id', $item->base_unit_id ?? '') == $unit->unit_id)>
                    {{ $unit->unit_name }} ({{ $unit->abbreviation }})
                </option>
                @endforeach

            </select>

            <p class="jlc-field-hint">
                Pick the smallest unit used in recipes (e.g. <strong>mL</strong>, <strong>g</strong>, or <strong>pcs</strong>). Restricted once in use.
            </p>

            @if (!$isEditing)
                <div x-show="isBulkBase" x-cloak class="jlc-alert-warn mt-2 text-xs">
                    <strong>Tip:</strong> Selecting <strong x-text="baseAbbr"></strong> as the Base Unit tracks stock in whole containers (recipes cannot deduct mL or g). For syrups, milk, or powders, pick <strong>mL</strong> or <strong>g</strong> here and add Bottle/Pack below.
                </div>
            @endif

            @error('base_unit_id')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Reorder Level --}}
        <div class="jlc-field is-full">
            <label for="reorder_level" class="jlc-field-label">
                <span>Reorder Level <span class="is-req">*</span></span>
            </label>

            <input
                id="reorder_level"
                name="reorder_level"
                type="number"
                min="0"
                max="99999999999.9999"
                step="0.0001"
                class="jlc-control"
                value="{{ old('reorder_level', $item->reorder_level ?? 0) }}"
                required>

            <p class="jlc-field-hint">
                Marked as low stock when stock reaches or falls below this level in its base unit (<span x-text="baseAbbr"></span>).
            </p>

            @error('reorder_level')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        @if (!$isEditing)
            {{-- Optional Buying / Container Unit Conversion --}}
            <div class="jlc-field is-full">
                <div class="jlc-setup-ingredients">
                    <label class="jlc-setup-toggle">
                        <input type="hidden" name="has_conversion" :value="hasConversion ? 1 : 0">
                        <input type="checkbox" x-model="hasConversion">
                        <span>Also bought in larger containers or packs? (e.g., 1 Bottle = 750 mL)</span>
                    </label>

                    <div x-show="hasConversion" x-cloak class="jlc-form-grid">
                        <div class="jlc-field">
                            <label for="buying_unit_id" class="jlc-field-label">
                                <span>Buying / Container Unit <span class="is-req">*</span></span>
                            </label>
                            <select id="buying_unit_id" name="buying_unit_id" x-model="buyingUnitId"
                                :disabled="!hasConversion" :required="hasConversion" class="jlc-control">
                                <option value="">Select Buying Unit</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->unit_id }}" :disabled="String('{{ $unit->unit_id }}') === String(baseUnitId)">
                                        {{ $unit->unit_name }} ({{ $unit->abbreviation }})
                                    </option>
                                @endforeach
                            </select>
                            @error('buying_unit_id')
                                <p class="jlc-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="jlc-field">
                            <label for="conversion_factor" class="jlc-field-label">
                                <span>Contents per 1 Container (<span x-text="baseAbbr"></span>) <span class="is-req">*</span></span>
                            </label>
                            <input id="conversion_factor" name="conversion_factor" type="number" x-model="factor"
                                min="0.00000001" max="9999999999.99999999" step="0.00000001"
                                :disabled="!hasConversion" :required="hasConversion"
                                placeholder="e.g. 750" class="jlc-control">
                            @error('conversion_factor')
                                <p class="jlc-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="jlc-field is-full" x-show="buyingUnitId && factor > 0">
                            <p class="text-sm font-semibold text-slate-700">
                                Preview: <strong>1 <span x-text="buyingLabel"></span> = <span x-text="factor"></span> <span x-text="baseAbbr"></span></strong> added to stock when received.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Current Stock Information --}}
    <div class="jlc-info-box">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
        <div>
            <p class="jlc-info-title">Current Stock</p>
            @if ($isEditing)
            <p class="jlc-info-value">
                {{ rtrim(rtrim($item->current_stock, '0'), '.') }}
                {{ $item->baseUnit->abbreviation }}
            </p>
            @else
            <p class="jlc-info-value">0</p>
            @endif
            <p class="jlc-field-hint mt-1">
                Stock quantities cannot be manually edited here. Stock updates through authorized inventory transactions.
            </p>
        </div>
    </div>

    {{-- Actions --}}
    <div class="jlc-form-actions">
        <a href="{{ route('inventory.items.index') }}" class="jlc-btn-secondary">
            Cancel
        </a>
        <button type="submit" class="jlc-btn-primary">
            {{ $isEditing ? 'Save Changes' : 'Create Inventory Item' }}
        </button>
    </div>

</div>
