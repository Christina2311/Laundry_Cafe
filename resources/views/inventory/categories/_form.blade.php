@php
$isEditing = isset($category);
@endphp

<div class="jlc-form-stack">

    <div class="jlc-form-grid">
        {{-- Category Name --}}
        <div class="jlc-field is-full">
            <label for="category_name" class="jlc-field-label">
                <span>Category Name <span class="is-req">*</span></span>
            </label>

            <input
                id="category_name"
                name="category_name"
                type="text"
                class="jlc-control"
                value="{{ old('category_name', $category->category_name ?? '') }}"
                maxlength="100"
                placeholder="e.g. Beverage Ingredients"
                required
                autofocus>

            @error('category_name')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Area --}}
        <div class="jlc-field is-full">
            <label for="area" class="jlc-field-label">
                <span>Area <span class="is-req">*</span></span>
                <span class="jlc-field-hint">Items in this category count toward this area's budget</span>
            </label>

            <select id="area" name="area" class="jlc-control" required>
                <option value="">Select Area</option>
                <option value="cafe" @selected(old('area', $category->area ?? '') === 'cafe')>Café</option>
                <option value="laundry" @selected(old('area', $category->area ?? '') === 'laundry')>Laundry</option>
            </select>

            @error('area')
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
                maxlength="1000"
                placeholder="Brief summary of items grouped in this category..."
                class="jlc-control">{{ old('description', $category->description ?? '') }}</textarea>

            @error('description')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Actions --}}
    <div class="jlc-form-actions">
        <a href="{{ route('inventory.categories.index') }}" class="jlc-btn-secondary">
            Cancel
        </a>
        <button type="submit" class="jlc-btn-primary">
            {{ $isEditing ? 'Save Changes' : 'Create Category' }}
        </button>
    </div>

</div>
