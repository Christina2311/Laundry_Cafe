<div class="jlc-form-stack">

    <div class="jlc-form-grid">
        {{-- Supplier Name --}}
        <div class="jlc-field">
            <label for="supplier_name" class="jlc-field-label">
                <span>Supplier Name <span class="is-req">*</span></span>
            </label>

            <input
                id="supplier_name"
                name="supplier_name"
                type="text"
                class="jlc-control"
                value="{{ old('supplier_name', $supplier->supplier_name ?? '') }}"
                placeholder="e.g. Metro Bean Supply Co."
                maxlength="150"
                required
                autofocus>

            @error('supplier_name')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Contact Number --}}
        <div class="jlc-field">
            <label for="contact_number" class="jlc-field-label">
                <span>Contact Number</span>
                <span class="jlc-field-hint">Optional · Digits only</span>
            </label>

            <input
                id="contact_number"
                name="contact_number"
                type="tel"
                inputmode="tel"
                pattern="[0-9+\-\s()]{7,30}"
                title="Enter 7 to 30 digits (e.g. 0917 123 4567)"
                class="jlc-control"
                value="{{ old('contact_number', $supplier->contact_number ?? '') }}"
                placeholder="e.g. 0917 123 4567"
                maxlength="30"
                x-on:input="$el.value = $el.value.replace(/[^0-9+\-\s()]/g, '')">

            @error('contact_number')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Address --}}
        <div class="jlc-field is-full">
            <label for="address" class="jlc-field-label">
                <span>Address</span>
                <span class="jlc-field-hint">Optional</span>
            </label>

            <textarea
                id="address"
                name="address"
                rows="4"
                maxlength="2000"
                placeholder="Enter supplier store or warehouse address..."
                class="jlc-control">{{ old('address', $supplier->address ?? '') }}</textarea>

            @error('address')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Actions --}}
    <div class="jlc-form-actions">
        <a href="{{ route('purchases.suppliers.index') }}" class="jlc-btn-secondary">
            Cancel
        </a>
        <button type="submit" class="jlc-btn-primary">
            {{ $buttonText ?? 'Save Supplier' }}
        </button>
    </div>

</div>
