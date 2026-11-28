@php
$editing = isset($option);
@endphp

<div class="space-y-5">

    <div>
        <x-input-label
            for="option_name"
            value="Option Name" />

        <x-text-input
            id="option_name"
            name="option_name"
            type="text"
            class="mt-1 block w-full"
            :value="old('option_name', $option->option_name ?? '')"
            placeholder="e.g. Single Shot"
            maxlength="100"
            required />

        <x-input-error
            :messages="$errors->get('option_name')"
            class="mt-2" />
    </div>

    <div>
        <x-input-label
            for="additional_price"
            value="Additional Price (₱)" />

        <x-text-input
            id="additional_price"
            name="additional_price"
            type="number"
            class="mt-1 block w-full"
            :value="old('additional_price', $option->additional_price ?? '0.00')"
            min="0"
            max="9999999999.99"
            step="0.01"
            required />

        <p class="mt-2 text-sm text-gray-500">
            Enter 0 for free customization options.
        </p>

        <x-input-error
            :messages="$errors->get('additional_price')"
            class="mt-2" />
    </div>

    <div class="flex items-center gap-4">

        <x-primary-button>
            {{ $editing ? 'Update Option' : 'Add Option' }}
        </x-primary-button>

        @if ($editing)
        <a
            href="{{ route('inventory.modifier-groups.options.index', $group) }}"
            class="text-sm text-gray-600 hover:underline">
            Cancel
        </a>
        @endif

    </div>

</div>