<x-app-layout>

    <x-slot name="header">
        <h1>Inventory Categories</h1>
        <p>Manage cafe and laundry supply categories.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            <div class="jlc-top-actions">
                <a href="{{ route('inventory.categories.create') }}"
                    class="jlc-add">
                    + Add Category
                </a>
            </div>

            @include('inventory._navigation')



            @if (session('success'))
            <div class="mb-4 rounded bg-green-100 p-4 text-green-700">
                {{ session('success') }}
            </div>
            @endif

            @if ($errors->any())
            <div class="mb-4 rounded bg-red-100 p-4 text-red-700">
                {{ $errors->first() }}
            </div>
            @endif

            {{-- Search --}}
            <form method="GET"
                action="{{ route('inventory.categories.index') }}"
                class="mb-6 flex flex-wrap items-center gap-3">

                <x-search-input placeholder="Search categories..." />

                <x-primary-button>Filter</x-primary-button>

                <a href="{{ route('inventory.categories.index') }}"
                    class="text-sm text-gray-600 hover:underline">
                    Reset
                </a>
            </form>

            {{-- Category Table --}}
            <div class="overflow-x-auto">

                <table class="w-full text-left text-sm">

                    <thead class="bg-gray-100">
                        <tr>
                            <th class="p-3">Category Name</th>
                            <th class="p-3">Area</th>
                            <th class="p-3">Description</th>
                            <th class="p-3">Total Items</th>
                            <th class="p-3">Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($categories as $category)

                        <tr class="border-b">

                            <td class="p-3 font-medium">
                                {{ $category->category_name }}
                            </td>

                            <td class="p-3">
                                <span @class([
                                    'text-sm font-semibold',
                                    'text-[#19374b]' => $category->area === 'cafe',
                                    'text-[#9b3a20]' => $category->area === 'laundry',
                                ])>
                                    {{ $category->area === 'cafe' ? 'Café' : ucfirst($category->area) }}
                                </span>
                            </td>

                            <td class="p-3 text-gray-600">
                                {{ $category->description ?? '—' }}
                            </td>

                            <td class="p-3">
                                {{ $category->inventory_items_count }}
                            </td>

                            <td class="p-3">

                                <a href="{{ route('inventory.categories.edit', $category) }}"
                                    class="text-blue-600 hover:underline">
                                    Edit
                                </a>

                            </td>

                        </tr>

                        @empty

                        <tr>
                            <td colspan="5"
                                class="p-6 text-center text-gray-500">
                                No inventory categories found.
                            </td>
                        </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            <div class="mt-6">
                {{ $categories->links() }}
            </div>
        </div>
    </div>
</x-app-layout>