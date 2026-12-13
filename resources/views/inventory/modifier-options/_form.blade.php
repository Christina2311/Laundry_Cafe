@php
$editing = isset($option);
@endphp

<div class="jlc-form-stack">

    <div class="{{ $editing ? 'jlc-form-grid' : 'jlc-form-stack' }}">
        <div class="jlc-field">
            <label for="option_name" class="jlc-field-label">
                <span>Option Name <span class="is-req">*</span></span>
            </label>

            <input
                id="option_name"
                name="option_name"
                type="text"
                class="jlc-control"
                value="{{ old('option_name', $option->option_name ?? '') }}"
                placeholder="e.g. Single Shot"
                maxlength="100"
                required>

            @error('option_name')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="jlc-field">
            <label for="additional_price" class="jlc-field-label">
                <span>Additional Price (₱) <span class="is-req">*</span></span>
            </label>

            <input
                id="additional_price"
                name="additional_price"
                type="number"
                class="jlc-control"
                value="{{ old('additional_price', $option->additional_price ?? '0.00') }}"
                min="0"
                max="9999999999.99"
                step="0.01"
                required>

            <p class="jlc-field-hint">
                Enter 0 for free customization options.
            </p>

            @error('additional_price')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="jlc-form-actions">
        @if ($editing)
        <a
            href="{{ route('inventory.modifier-groups.options.index', $group) }}"
            class="jlc-btn-secondary">
            Cancel
        </a>
        @endif

        <button type="submit" class="jlc-btn-primary">
            {{ $editing ? 'Update Option' : 'Add Option' }}
        </button>
    </div>

</div>
