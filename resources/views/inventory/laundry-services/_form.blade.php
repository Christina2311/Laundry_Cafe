<div class="jlc-form-stack">

    <div class="jlc-form-grid">
        <div class="jlc-field">
            <label for="item_name" class="jlc-field-label">
                <span>Service Name <span class="is-req">*</span></span>
            </label>

            <input
                id="item_name"
                name="item_name"
                type="text"
                class="jlc-control"
                value="{{ old('item_name', $service->item_name ?? '') }}"
                placeholder="e.g. Regular Wash & Fold"
                required
                maxlength="150">

            @error('item_name')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="jlc-field">
            <label for="current_price" class="jlc-field-label">
                <span>Service Price (₱) <span class="is-req">*</span></span>
            </label>

            <input
                id="current_price"
                name="current_price"
                type="number"
                step="0.01"
                min="0.01"
                class="jlc-control"
                value="{{ old('current_price', $service->current_price ?? '') }}"
                placeholder="0.00"
                required>

            @error('current_price')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="jlc-field is-full">
            <span class="jlc-field-label">Service Classification</span>

            <div class="jlc-choice-grid">
                <input type="hidden" name="counts_as_load" value="0">
                <label class="jlc-choice-card">
                    <input
                        type="checkbox"
                        name="counts_as_load"
                        value="1"
                        @checked(old('counts_as_load', $service->counts_as_load ?? false))>
                    <span>
                        <strong>Count as laundry load</strong>
                        <small>Billed per machine load (up to 8 kg per load).</small>
                    </span>
                </label>

                <input type="hidden" name="counts_as_piece" value="0">
                <label class="jlc-choice-card">
                    <input
                        type="checkbox"
                        name="counts_as_piece"
                        value="1"
                        @checked(old('counts_as_piece', $service->counts_as_piece ?? false))>
                    <span>
                        <strong>Count as individual piece</strong>
                        <small>Billed per item or comforter piece.</small>
                    </span>
                </label>
            </div>

            <p class="jlc-field-hint">
                Select only one classification. Leave both unchecked for additional add-on services.
            </p>

            @error('counts_as_load')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror

            @error('counts_as_piece')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="jlc-form-actions">
        <a
            href="{{ route('inventory.laundry-services.index') }}"
            class="jlc-btn-secondary">
            Cancel
        </a>
        <button type="submit" class="jlc-btn-primary">
            {{ isset($service) ? 'Save Changes' : 'Create Service' }}
        </button>
    </div>

</div>
