<div class="space-y-6">

    {{-- Supplier Name --}}
    <div>
        <x-input-label
            for="supplier_name"
            value="Supplier Name" />

        <x-text-input
            id="supplier_name"
            name="supplier_name"
            type="text"
            class="mt-1 block w-full"
            :value="old('supplier_name', $supplier->supplier_name ?? '')"
            maxlength="150"
            required
            autofocus />

        <x-input-error
            :messages="$errors->get('supplier_name')"
            class="mt-2" />
    </div>

    {{-- Contact Number --}}
    <div>
        <x-input-label
            for="contact_number"
            value="Contact Number" />

        <x-text-input
            id="contact_number"
            name="contact_number"
            type="tel"
            class="mt-1 block w-full"
            :value="old('contact_number', $supplier->contact_number ?? '')"
            maxlength="30" />

        <x-input-error
            :messages="$errors->get('contact_number')"
            class="mt-2" />
    </div>

    {{-- Address --}}
    <div>
        <x-input-label
            for="address"
            value="Address" />

        <textarea
            id="address"
            name="address"
            rows="4"
            maxlength="2000"
            class="mt-1 block w-full border-gray-300
                   focus:border-indigo-500 focus:ring-indigo-500
                   rounded-md shadow-sm">{{ old('address', $supplier->address ?? '') }}</textarea>

        <x-input-error
            :messages="$errors->get('address')"
            class="mt-2" />
    </div>

    {{-- Actions --}}
    <div class="flex items-center gap-4">

        <x-primary-button>
            {{ $buttonText ?? 'Save Supplier' }}
        </x-primary-button>

        <a href="{{ route('purchases.suppliers.index') }}"
            class="text-sm text-gray-600 hover:underline">
            Cancel
        </a>

    </div>

</div>