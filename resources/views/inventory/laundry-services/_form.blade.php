@php
    $rawName = (string) old('item_name', $service->item_name ?? '');
    $detectedGroup = match (true) {
        str_starts_with($rawName, 'Self Add On - ') => 'self_extra',
        str_starts_with($rawName, 'Self Service - ') => 'self_service',
        str_starts_with($rawName, 'Add On - ') => 'add_on',
        default => 'drop_off',
    };
    $selectedGroup = old('service_group', $detectedGroup);
    $displayServiceName = preg_replace('/^(Full Service|Self Service|Self Add On|Add On)\s*-\s*/i', '', $rawName) ?? $rawName;
    $maxKg = rtrim(rtrim(number_format((float) \App\Models\AppSetting::getValue('laundry_max_kg_per_load', 8), 2, '.', ''), '0'), '.');
@endphp

<div class="jlc-form-stack">

    <div class="jlc-form-grid">
        <div class="jlc-field">
            <label for="service_group" class="jlc-field-label">
                <span>POS Section / Mode <span class="is-req">*</span></span>
            </label>

            <select id="service_group" name="service_group" class="jlc-control" required>
                <option value="drop_off" @selected($selectedGroup === 'drop_off')>Drop Off (Full Service)</option>
                <option value="self_service" @selected($selectedGroup === 'self_service')>Self Service</option>
                <option value="add_on" @selected($selectedGroup === 'add_on')>Add On (Drop Off &amp; Self Service)</option>
                <option value="self_extra" @selected($selectedGroup === 'self_extra')>Self Service Extra / Add-On</option>
            </select>

            <p class="jlc-field-hint">Determines which section this service appears under on POS.</p>

            @error('service_group')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="jlc-field">
            <label for="item_name" class="jlc-field-label">
                <span>Service Name <span class="is-req">*</span></span>
            </label>

            <input
                id="item_name"
                name="item_name"
                type="text"
                class="jlc-control"
                value="{{ $displayServiceName }}"
                placeholder="e.g. Regular Wash & Fold"
                required
                maxlength="135">

            @error('item_name')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="jlc-field is-full">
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
                        <small>Billed per machine load (up to {{ $maxKg }} kg per load).</small>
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
