<div class="space-y-6">

    <div>
        <x-input-label
            for="item_name"
            value="Service Name" />

        <x-text-input
            id="item_name"
            name="item_name"
            type="text"
            class="mt-1 block w-full"
            :value="old('item_name', $service->item_name ?? '')"
            required
            maxlength="150" />

        <x-input-error
            :messages="$errors->get('item_name')"
            class="mt-2" />
    </div>

    <div>
        <x-input-label
            for="current_price"
            value="Service Price (PHP)" />

        <x-text-input
            id="current_price"
            name="current_price"
            type="number"
            step="0.01"
            min="0.01"
            class="mt-1 block w-full"
            :value="old('current_price', $service->current_price ?? '')"
            required />

        <x-input-error
            :messages="$errors->get('current_price')"
            class="mt-2" />
    </div>

    <div>
        <x-input-label value="Service Classification" />

        <div class="mt-3 space-y-3">

            <input
                type="hidden"
                name="counts_as_load"
                value="0">

            <label class="flex items-center gap-2">
                <input
                    type="checkbox"
                    name="counts_as_load"
                    value="1"
                    class="rounded border-gray-300"
                    @checked(old('counts_as_load', $service->counts_as_load ?? false))
                >

                <span class="text-sm text-gray-700">
                    Count as laundry load
                </span>
            </label>

            <input
                type="hidden"
                name="counts_as_piece"
                value="0">

            <label class="flex items-center gap-2">
                <input
                    type="checkbox"
                    name="counts_as_piece"
                    value="1"
                    class="rounded border-gray-300"
                    @checked(old('counts_as_piece', $service->counts_as_piece ?? false))
                >

                <span class="text-sm text-gray-700">
                    Count as individual piece
                </span>
            </label>

        </div>

        <p class="mt-2 text-sm text-gray-500">
            Select only one classification. Leave both
            unchecked for additional services.
        </p>

        <x-input-error
            :messages="$errors->get('counts_as_load')"
            class="mt-2" />

        <x-input-error
            :messages="$errors->get('counts_as_piece')"
            class="mt-2" />
    </div>

    <div class="flex items-center gap-4">
        <x-primary-button>
            {{ isset($service) ? 'Save Changes' : 'Create Service' }}
        </x-primary-button>

        <a
            href="{{ route('inventory.laundry-services.index') }}"
            class="text-sm text-gray-600 hover:underline">
            Cancel
        </a>
    </div>

</div>