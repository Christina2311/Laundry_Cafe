@php
$editing = isset($group);
@endphp

<div class="jlc-form-stack">

    <div class="jlc-form-grid">
        <div class="jlc-field is-full">
            <label for="item_id" class="jlc-field-label">
                <span>Café Product @unless($editing)<span class="is-req">*</span>@endunless</span>
            </label>

            @if ($editing)
            <div class="jlc-readonly">
                <span>{{ $group->sellableItem->item_name }}</span>
                <span class="jlc-lock-pill">Locked</span>
            </div>
            @else
            <select
                id="item_id"
                name="item_id"
                required
                class="jlc-control">
                <option value="">Select product</option>

                @foreach ($products as $product)
                <option
                    value="{{ $product->item_id }}"
                    @selected(old('item_id', $selectedItemId ?? '' )==$product->item_id)>
                    {{ $product->item_name }} {{ !$product->is_active ? '(Inactive)' : '' }}
                </option>
                @endforeach
            </select>
            @endif

            @error('item_id')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="jlc-field">
            <label for="group_name" class="jlc-field-label">
                <span>Modifier Group Name <span class="is-req">*</span></span>
            </label>

            <input
                id="group_name"
                name="group_name"
                type="text"
                class="jlc-control"
                value="{{ old('group_name', $group->group_name ?? '') }}"
                placeholder="e.g. Extra Shots"
                maxlength="100"
                required>

            @error('group_name')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="jlc-field">
            <label for="is_required" class="jlc-field-label">
                <span>Selection Requirement <span class="is-req">*</span></span>
            </label>

            <select
                id="is_required"
                name="is_required"
                class="jlc-control"
                required>
                <option
                    value="0"
                    @selected(old('is_required', $group->is_required ?? 0) == 0)>
                    Optional
                </option>

                <option
                    value="1"
                    @selected(old('is_required', $group->is_required ?? 0) == 1)>
                    Required
                </option>
            </select>

            <p class="jlc-field-hint">
                Required groups must have an option selected at checkout.
            </p>

            @error('is_required')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="jlc-form-actions">
        <a
            href="{{ route('inventory.modifier-groups.index') }}"
            class="jlc-btn-secondary">
            Cancel
        </a>
        <button type="submit" class="jlc-btn-primary">
            {{ $editing ? 'Update Group' : 'Create Group' }}
        </button>
    </div>

</div>
