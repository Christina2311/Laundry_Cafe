<div class="jlc-form-stack">

    <div class="jlc-form-grid">
        {{-- Parent Menu Item --}}
        <div class="jlc-field is-full">
            <label for="menu_item_id" class="jlc-field-label">
                <span>Parent Menu Item @empty($item)<span class="is-req">*</span>@endempty</span>
            </label>

            @isset($item)
            <div class="jlc-readonly">
                <span>{{ $item->menuItem->menu_item_name ?? 'Unavailable' }}</span>
                <span class="jlc-lock-pill">Locked</span>
            </div>

            <p class="jlc-field-hint">
                The parent menu item cannot be changed after creation.
            </p>
            @else
            <select
                id="menu_item_id"
                name="menu_item_id"
                class="jlc-control"
                required>

                <option value="">Select Menu Item</option>

                @foreach ($menuItems as $menuItem)
                <option
                    value="{{ $menuItem->menu_item_id }}"
                    @selected(old('menu_item_id')==$menuItem->menu_item_id)>
                    {{ $menuItem->menu_item_name }} — {{ $menuItem->category }}
                </option>
                @endforeach

            </select>
            @endisset

            @error('menu_item_id')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Product Name --}}
        <div class="jlc-field">
            <label for="item_name" class="jlc-field-label">
                <span>Product Name <span class="is-req">*</span></span>
            </label>

            <input
                id="item_name"
                name="item_name"
                type="text"
                class="jlc-control"
                value="{{ old('item_name', $item->item_name ?? '') }}"
                placeholder="e.g. Iced Americano - Regular"
                maxlength="150"
                required>

            @error('item_name')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Selling Price --}}
        <div class="jlc-field">
            <label for="current_price" class="jlc-field-label">
                <span>Selling Price (₱) <span class="is-req">*</span></span>
            </label>

            <input
                id="current_price"
                name="current_price"
                type="number"
                step="0.01"
                min="0.01"
                max="9999999999.99"
                class="jlc-control"
                value="{{ old('current_price', $item->current_price ?? '') }}"
                placeholder="0.00"
                required>

            @error('current_price')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Information --}}
    <div class="jlc-info-box">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
        <div>
            This product requires an active and valid recipe before it can be purchased through the POS. Creating or editing this product will not change inventory stock.
        </div>
    </div>

    <div class="jlc-form-actions">
        <a href="{{ route('inventory.sellable-items.index') }}" class="jlc-btn-secondary">
            Cancel
        </a>
        <button type="submit" class="jlc-btn-primary">
            {{ $buttonText ?? 'Save Product' }}
        </button>
    </div>

</div>
