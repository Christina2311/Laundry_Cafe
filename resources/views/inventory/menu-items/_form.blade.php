@php
$categories = collect($categories ?? []);
$selectedCategory = (string) old('category', $menuItem->category ?? '');
$isCustomCategory = $selectedCategory !== '' && !$categories->contains($selectedCategory);
@endphp

<div class="jlc-form-stack">

    <div class="jlc-form-grid">
        {{-- Menu Item Name --}}
        <div class="jlc-field">
            <label for="menu_item_name" class="jlc-field-label">
                <span>Menu Item Name <span class="is-req">*</span></span>
            </label>

            <input
                id="menu_item_name"
                name="menu_item_name"
                type="text"
                class="jlc-control"
                value="{{ old('menu_item_name', $menuItem->menu_item_name ?? '') }}"
                placeholder="e.g. Iced Latte"
                maxlength="150"
                required>

            @error('menu_item_name')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Category --}}
        <div class="jlc-field"
            x-data="{
                selected: @js($isCustomCategory ? '__custom__' : $selectedCategory),
                customCategory: @js($isCustomCategory ? $selectedCategory : ''),
                get finalCategory() {
                    return this.selected === '__custom__' ? this.customCategory : this.selected;
                }
            }">
            <label for="category_select" class="jlc-field-label">
                <span>Category <span class="is-req">*</span></span>
            </label>

            <input type="hidden" name="category" :value="finalCategory">

            <select
                id="category_select"
                x-model="selected"
                class="jlc-control"
                :required="selected !== '__custom__'">

                <option value="">Select Category</option>

                @foreach ($categories as $categoryOption)
                <option value="{{ $categoryOption }}">
                    {{ $categoryOption }}
                </option>
                @endforeach

                <option value="__custom__">+ Add new category...</option>
            </select>

            <div x-show="selected === '__custom__'" x-cloak>
                <input
                    type="text"
                    x-model="customCategory"
                    class="jlc-control"
                    placeholder="Enter new category name (e.g. Snacks)"
                    maxlength="100"
                    :required="selected === '__custom__'">
                <p class="jlc-field-hint mt-1">
                    Type a new category name or pick an existing one above.
                </p>
            </div>

            @error('category')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Description --}}
        <div class="jlc-field is-full">
            <label for="description" class="jlc-field-label">
                <span>Description</span>
                <span class="jlc-field-hint">Optional</span>
            </label>

            <textarea
                id="description"
                name="description"
                rows="4"
                maxlength="2000"
                class="jlc-control"
                placeholder="Enter a short product description...">{{ old('description', $menuItem->description ?? '') }}</textarea>

            @error('description')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="jlc-info-box">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
        <div>
            Product prices, variants, and ingredient recipes are configured separately under <strong>Café Products</strong> and <strong>Recipes</strong>.
        </div>
    </div>

    <div class="jlc-form-actions">
        <a href="{{ route('inventory.menu-items.index') }}" class="jlc-btn-secondary">
            Cancel
        </a>
        <button type="submit" class="jlc-btn-primary">
            {{ $buttonText ?? 'Save Menu Item' }}
        </button>
    </div>

</div>
