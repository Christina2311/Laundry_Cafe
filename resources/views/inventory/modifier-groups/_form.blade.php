@php
$editing = isset($group);
@endphp

<div class="space-y-6">

    <div>
        <x-input-label
            for="item_id"
            value="Café Product" />

        @if ($editing)
        <x-text-input
            class="mt-1 block w-full bg-gray-100"
            :value="$group->sellableItem->item_name"
            disabled />
        @else
        <select
            id="item_id"
            name="item_id"
            required
            class="mt-1 block w-full rounded-md border-gray-300">
            <option value="">Select product</option>

            @foreach ($products as $product)
            <option
                value="{{ $product->item_id }}"
                @selected(
                old('item_id', $selectedItemId ?? '' )==$product->item_id
                )
                >
                {{ $product->item_name }}

                {{ !$product->is_active ? '(Inactive)' : '' }}
            </option>
            @endforeach
        </select>
        @endif

        <x-input-error
            :messages="$errors->get('item_id')"
            class="mt-2" />
    </div>

    <div>
        <x-input-label
            for="group_name"
            value="Modifier Group Name" />

        <x-text-input
            id="group_name"
            name="group_name"
            type="text"
            class="mt-1 block w-full"
            :value="old('group_name', $group->group_name ?? '')"
            placeholder="e.g. Extra Shots"
            maxlength="100"
            required />

        <x-input-error
            :messages="$errors->get('group_name')"
            class="mt-2" />
    </div>

    <div>
        <x-input-label
            for="is_required"
            value="Selection Requirement" />

        <select
            id="is_required"
            name="is_required"
            class="mt-1 block w-full rounded-md border-gray-300"
            required>
            <option
                value="0"
                @selected(
                old('is_required', $group->is_required ?? 0) == 0
                )
                >
                Optional
            </option>

            <option
                value="1"
                @selected(
                old('is_required', $group->is_required ?? 0) == 1
                )
                >
                Required
            </option>
        </select>

        <p class="mt-2 text-sm text-gray-500">
            Required groups must have at least one option
            selected during checkout.
        </p>

        <x-input-error
            :messages="$errors->get('is_required')"
            class="mt-2" />
    </div>

    <div class="flex items-center gap-4">
        <x-primary-button>
            {{ $editing ? 'Update Group' : 'Create Group' }}
        </x-primary-button>

        <a
            href="{{ route('inventory.modifier-groups.index') }}"
            class="text-sm text-gray-600 hover:underline">
            Cancel
        </a>
    </div>

</div>