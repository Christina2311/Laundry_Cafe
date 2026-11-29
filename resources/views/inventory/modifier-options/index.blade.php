<x-app-layout>

    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">
            Modifier Options
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

            @include('inventory._navigation')

            <div class="mt-6">

                <a
                    href="{{ route('inventory.modifier-groups.index') }}"
                    class="text-sm text-blue-600 hover:underline">
                    &larr; Back to Modifier Groups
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

            <div class="mt-6 rounded-lg bg-white p-6 shadow-sm">

                <h3 class="text-lg font-semibold">
                    {{ $group->group_name }}
                </h3>

                <p class="mt-1 text-sm text-gray-600">
                    Product:
                    {{ $group->sellableItem->item_name }}
                </p>

                <p class="mt-1 text-sm text-gray-600">
                    Base Price:
                    ₱{{ number_format($group->sellableItem->current_price, 2) }}
                </p>

                <p class="mt-1 text-sm text-gray-600">
                    Requirement:
                    {{ $group->is_required ? 'Required' : 'Optional' }}
                </p>

            </div>

            <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">

                {{-- Create Option --}}

                <div class="rounded-lg bg-white p-6 shadow-sm">

                    <h3 class="mb-5 text-lg font-semibold">
                        Add Modifier Option
                    </h3>

                    <form
                        method="POST"
                        action="{{ route('inventory.modifier-groups.options.store', $group) }}">
                        @csrf

                        @include('inventory.modifier-options._form')
                    </form>

                </div>

                {{-- Options List --}}

                <div class="rounded-lg bg-white p-6 shadow-sm lg:col-span-2">

                    <h3 class="mb-5 text-lg font-semibold">
                        Configured Options
                    </h3>

                    <div class="overflow-x-auto">

                        <table class="w-full text-left text-sm">

                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="p-3">Option</th>
                                    <th class="p-3">Additional Price</th>
                                    <th class="p-3">Ingredients</th>
                                    <th class="p-3">Actions</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y">

                                @forelse ($options as $option)

                                <tr>
                                    <td class="p-3 font-medium">
                                        {{ $option->option_name }}
                                    </td>

                                    <td class="p-3">
                                        @if ($option->additional_price == 0)
                                        Free
                                        @else
                                        +₱{{ number_format($option->additional_price, 2) }}
                                        @endif
                                    </td>

                                    <td class="p-3">
                                        {{ $option->ingredients_count }}
                                    </td>

                                    <td class="p-3">

                                        <div class="flex items-center gap-3">
                                            <a
                                                href="{{ route('inventory.modifier-options.ingredients.index', $option) }}"
                                                class="text-blue-600 hover:underline">
                                                Ingredients
                                            </a>
                                            <a
                                                href="{{ route('inventory.modifier-groups.options.edit', [$group, $option]) }}"
                                                class="text-blue-600 hover:underline">
                                                Edit
                                            </a>

                                            @if (
                                            $option->ingredients_count == 0
                                            && $option->order_detail_modifiers_count == 0
                                            )

                                            <form
                                                method="POST"
                                                action="{{ route('inventory.modifier-groups.options.destroy', [$group, $option]) }}"
                                                onsubmit="return confirm('Delete this modifier option?')">
                                                @csrf
                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="text-red-600 hover:underline">
                                                    Delete
                                                </button>

                                            </form>

                                            @endif

                                        </div>

                                    </td>
                                </tr>

                                @empty

                                <tr>
                                    <td
                                        colspan="4"
                                        class="p-8 text-center text-gray-500">
                                        No modifier options configured.
                                    </td>
                                </tr>

                                @endforelse

                            </tbody>

                        </table>

                    </div>

                    <div class="mt-6">
                        {{ $options->links() }}
                    </div>

                </div>

            </div>

        </div>
    </div>

</x-app-layout>