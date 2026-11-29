<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">
            Modifier Groups
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

            @include('inventory._navigation')

            <div class="mt-6 rounded-lg bg-white p-6 shadow-sm">

                @if (session('success'))
                <div class="mb-4 rounded bg-green-100 p-3 text-green-800">
                    {{ session('success') }}
                </div>
                @endif

                @if ($errors->any())
                <div class="mb-4 rounded bg-red-100 p-3 text-red-800">
                    @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                    @endforeach
                </div>
                @endif

                <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold">
                            Product Modifier Groups
                        </h3>

                        <p class="text-sm text-gray-500">
                            Manage café product customization groups.
                        </p>
                    </div>

                    <a
                        href="{{ route('inventory.modifier-groups.create') }}"
                        class="rounded-md bg-gray-800 px-4 py-2 text-sm text-white">
                        Add Modifier Group
                    </a>
                </div>

                <form
                    method="GET"
                    class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
                    <x-text-input
                        name="search"
                        placeholder="Search groups..."
                        :value="request('search')" />

                    <select
                        name="item_id"
                        class="rounded-md border-gray-300">
                        <option value="">All Products</option>

                        @foreach ($products as $product)
                        <option
                            value="{{ $product->item_id }}"
                            @selected(
                            request('item_id')==$product->item_id
                            )
                            >
                            {{ $product->item_name }}
                        </option>
                        @endforeach
                    </select>

                    <select
                        name="required"
                        class="rounded-md border-gray-300">
                        <option value="">All Requirements</option>

                        <option
                            value="0"
                            @selected(request('required')==='0' )>
                            Optional
                        </option>

                        <option
                            value="1"
                            @selected(request('required')==='1' )>
                            Required
                        </option>
                    </select>

                    <div class="flex items-center gap-3">
                        <x-primary-button>
                            Filter
                        </x-primary-button>

                        <a
                            href="{{ route('inventory.modifier-groups.index') }}"
                            class="text-sm text-gray-600">
                            Reset
                        </a>
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">

                        <thead class="bg-gray-50">
                            <tr>
                                <th class="p-3">Group Name</th>
                                <th class="p-3">Product</th>
                                <th class="p-3">Requirement</th>
                                <th class="p-3">Options</th>
                                <th class="p-3">Actions</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y">

                            @forelse ($groups as $group)
                            <tr>
                                <td class="p-3 font-medium">
                                    {{ $group->group_name }}
                                </td>

                                <td class="p-3">
                                    {{ $group->sellableItem->item_name }}
                                </td>

                                <td class="p-3">
                                    @if ($group->is_required)
                                    <span class="rounded-full bg-blue-100 px-2 py-1 text-xs text-blue-800">
                                        Required
                                    </span>
                                    @else
                                    <span class="rounded-full bg-gray-100 px-2 py-1 text-xs text-gray-700">
                                        Optional
                                    </span>
                                    @endif
                                </td>

                                <td class="p-3">
                                    {{ $group->options_count }}
                                </td>

                                <td class="p-3">
                                    <div class="flex items-center gap-4">

                                        <a
                                            href="{{ route('inventory.modifier-groups.options.index', $group) }}"
                                            class="text-blue-600 hover:underline">
                                            Options
                                        </a>

                                        <a
                                            href="{{ route('inventory.modifier-groups.edit', $group) }}"
                                            class="text-blue-600 hover:underline">
                                            Edit
                                        </a>


                                        @if ($group->options_count === 0)
                                        <form
                                            method="POST"
                                            action="{{ route('inventory.modifier-groups.destroy', $group) }}"
                                            onsubmit="return confirm('Delete this modifier group?')">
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
                                    colspan="5"
                                    class="p-8 text-center text-gray-500">
                                    No modifier groups found.
                                </td>
                            </tr>
                            @endforelse

                        </tbody>
                    </table>
                </div>

                <div class="mt-6">
                    {{ $groups->links() }}
                </div>

            </div>
        </div>
    </div>
</x-app-layout>