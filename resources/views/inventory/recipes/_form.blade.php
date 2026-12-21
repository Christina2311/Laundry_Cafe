<div class="jlc-form-stack">

    <div class="jlc-form-grid">
        {{-- Sellable Product --}}
        <div class="jlc-field">
            <label for="item_id" class="jlc-field-label">
                <span>Café Product @empty($recipe)<span class="is-req">*</span>@endempty</span>
            </label>

            @isset($recipe)
            <div class="jlc-readonly">
                <span>{{ $recipe->sellableItem->item_name }}</span>
                <span class="jlc-lock-pill">Locked</span>
            </div>

            <p class="jlc-field-hint">
                The associated product cannot be changed.
            </p>
            @else
            <select
                id="item_id"
                name="item_id"
                class="jlc-control"
                required>

                <option value="">Select Café Product</option>

                @foreach ($products as $product)
                <option
                    value="{{ $product->item_id }}"
                    @selected(old('item_id', request('item_id'))==$product->item_id)>
                    {{ $product->item_name }} {{ !$product->is_active ? '(Inactive)' : '' }}
                </option>
                @endforeach

            </select>
            @endisset

            @error('item_id')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Recipe Name --}}
        <div class="jlc-field">
            <label for="recipe_name" class="jlc-field-label">
                <span>Recipe Name <span class="is-req">*</span></span>
            </label>

            <input
                id="recipe_name"
                name="recipe_name"
                type="text"
                class="jlc-control"
                value="{{ old('recipe_name', $recipe->recipe_name ?? '') }}"
                placeholder="e.g. Standard Recipe"
                maxlength="150"
                required>

            @error('recipe_name')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="jlc-info-box">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
        <div>
            New recipes are inactive by default. Configure the required ingredients before activating a recipe—only one recipe can be active per product.
        </div>
    </div>

    <div class="jlc-form-actions">
        <a href="{{ route('inventory.recipes.index') }}" class="jlc-btn-secondary">
            Cancel
        </a>
        <button type="submit" class="jlc-btn-primary">
            {{ $buttonText ?? 'Save Recipe' }}
        </button>
    </div>

</div>
