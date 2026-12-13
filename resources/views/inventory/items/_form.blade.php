@php
$isEditing = isset($item);
@endphp

<div class="jlc-form-stack">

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
                placeholder="e.g. Detergent Powder"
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
                Standard unit for tracking stock. Restricted once the item is in use.
            </p>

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
                Marked as low stock when stock reaches or falls below this level in its base unit.
            </p>

            @error('reorder_level')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>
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
