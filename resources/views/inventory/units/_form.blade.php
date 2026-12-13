@php
$isEditing = isset($unit);
@endphp

<div class="jlc-form-stack">

    <div class="jlc-form-grid">
        {{-- Unit Name --}}
        <div class="jlc-field">
            <label for="unit_name" class="jlc-field-label">
                <span>Unit Name <span class="is-req">*</span></span>
            </label>

            <input
                id="unit_name"
                name="unit_name"
                type="text"
                class="jlc-control"
                value="{{ old('unit_name', $unit->unit_name ?? '') }}"
                maxlength="50"
                placeholder="e.g. Kilogram"
                required
                autofocus>

            @error('unit_name')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Abbreviation --}}
        <div class="jlc-field">
            <label for="abbreviation" class="jlc-field-label">
                <span>Abbreviation <span class="is-req">*</span></span>
            </label>

            <input
                id="abbreviation"
                name="abbreviation"
                type="text"
                class="jlc-control"
                value="{{ old('abbreviation', $unit->abbreviation ?? '') }}"
                maxlength="20"
                placeholder="e.g. kg"
                required>

            @error('abbreviation')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Actions --}}
    <div class="jlc-form-actions">
        <a href="{{ route('inventory.units.index') }}" class="jlc-btn-secondary">
            Cancel
        </a>
        <button type="submit" class="jlc-btn-primary">
            {{ $isEditing ? 'Save Changes' : 'Create Unit' }}
        </button>
    </div>

</div>
