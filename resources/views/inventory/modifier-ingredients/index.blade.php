<x-app-layout>

    <x-slot name="header">

        <h2 class="text-xl font-semibold text-gray-800">
            Modifier Ingredients
        </h2>

    </x-slot>

    <div class="py-8">

        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

            @include('inventory._navigation')

            <div class="mt-6">

                <a
                    href="{{ route('inventory.modifier-groups.options.index', $option->modifierGroup) }}"
                    class="text-sm text-blue-600 hover:underline">
                    &larr; Back to Modifier Options
                </a>

            </div>

            @if (session('success'))

            <div class="mt-4 rounded bg-green-100 p-3 text-green-800">
                {{ session('success') }}
            </div>

            @endif

            @if ($errors->any())

            <div class="mt-4 rounded bg-red-100 p-3 text-red-800">

                @foreach ($errors->all() as $error)

                <p>{{ $error }}</p>

                @endforeach

            </div>

            @endif

            {{-- Modifier Information --}}

            <div class="mt-6 rounded-lg bg-white p-6 shadow-sm">

                <h3 class="text-lg font-semibold">
                    {{ $option->option_name }}
                </h3>

                <p class="mt-1 text-sm text-gray-600">
                    Product:
                    {{ $option->modifierGroup->sellableItem->item_name }}
                </p>

                <p class="mt-1 text-sm text-gray-600">
                    Modifier Group:
                    {{ $option->modifierGroup->group_name }}
                </p>

                <p class="mt-1 text-sm text-gray-600">
                    Additional Price:
                    ₱{{ number_format($option->additional_price, 2) }}
                </p>

            </div>

            <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">

                {{-- Add Ingredient --}}

                <div class="rounded-lg bg-white p-6 shadow-sm">

                    <h3 class="mb-5 text-lg font-semibold">
                        Add Ingredient
                    </h3>

                    <form
                        method="POST"
                        action="{{ route('inventory.modifier-options.ingredients.store', $option) }}">

                        @csrf

                        @include('inventory.modifier-ingredients._form')

                    </form>

                </div>

                {{-- Ingredient List --}}

                <div class="rounded-lg bg-white p-6 shadow-sm lg:col-span-2">

                    <h3 class="mb-5 text-lg font-semibold">
                        Configured Ingredients
                    </h3>

                    <div class="overflow-x-auto">

                        <table class="w-full text-left text-sm">

                            <thead class="bg-gray-50">

                                <tr>

                                    <th class="p-3">Ingredient</th>
                                    <th class="p-3">Quantity</th>
                                    <th class="p-3">Unit</th>
                                    <th class="p-3">Actions</th>

                                </tr>

                            </thead>

                            <tbody class="divide-y">

                                @forelse ($ingredients as $row)

                                <tr>

                                    <td class="p-3 font-medium">

                                        {{ $row->inventoryItem->item_name }}

                                        @unless ($row->inventoryItem->is_active)

                                        <span class="text-xs text-red-600">
                                            Inactive
                                        </span>

                                        @endunless

                                    </td>

                                    <td class="p-3">

                                        {{ rtrim(rtrim($row->quantity_required, '0'), '.') }}

                                    </td>

                                    <td class="p-3">
                                        {{ $row->unit->abbreviation }}
                                    </td>

                                    <td class="p-3">

                                        <div class="flex items-center gap-3">

                                            <a
                                                href="{{ route('inventory.modifier-options.ingredients.edit', [$option, $row]) }}"
                                                class="text-blue-600 hover:underline">
                                                Edit
                                            </a>

                                            <form
                                                method="POST"
                                                action="{{ route('inventory.modifier-options.ingredients.destroy', [$option, $row]) }}"
                                                onsubmit="return confirm('Remove this ingredient?')">

                                                @csrf
                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="text-red-600 hover:underline">
                                                    Remove
                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                                @empty

                                <tr>

                                    <td
                                        colspan="4"
                                        class="p-8 text-center text-gray-500">
                                        No additional ingredients configured.
                                    </td>

                                </tr>

                                @endforelse

                            </tbody>

                        </table>

                    </div>

                    <p class="mt-5 text-sm text-gray-500">
                        Configuring ingredients does not change current
                        inventory balances.
                    </p>

                </div>

            </div>

        </div>

    </div>

</x-app-layout>