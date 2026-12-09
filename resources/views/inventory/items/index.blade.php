<x-app-layout>

    <x-slot name="header">
        <h1>Inventory Management</h1>
        <p>Manage cafe ingredients and laundry supplies.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            <div class="jlc-top-actions">
                <a href="{{ route('inventory.items.print', request()->query()) }}" target="_blank" rel="noopener" class="jlc-add">
                    Download PDF
                </a>

                <a href="{{ route('inventory.items.create') }}"
                    class="jlc-add">
                    + Add Inventory Item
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

            @include('inventory.items._budgets')

            {{-- Search and Filters --}}
            <form method="GET"
                action="{{ route('inventory.items.index') }}"
                class="mb-6 flex flex-wrap items-center gap-3">

                <x-search-input placeholder="Search inventory..." />

                <select name="area" aria-label="Areas"
                    class="rounded-md border-gray-300">
                    <option value="">All Areas</option>
                    <option value="cafe" @selected(request('area')==='cafe' )>Cafe</option>
                    <option value="laundry" @selected(request('area')==='laundry' )>Laundry</option>
                </select>

                <select name="category_id" aria-label="Categories"
                    class="rounded-md border-gray-300">
                    <option value="">All Categories</option>

                    @foreach ($categories as $category)

                    <option value="{{ $category->category_id }}"
                        @selected(request('category_id')==$category->category_id)>

                        {{ $category->category_name }}

                    </option>

                    @endforeach
                </select>

                <select name="status" aria-label="Statuses"
                    class="rounded-md border-gray-300">
                    <option value="">All Statuses</option>

                    <option value="1"
                        @selected(request('status')==='1' )>
                        Active
                    </option>

                    <option value="0"
                        @selected(request('status')==='0' )>
                        Inactive
                    </option>
                </select>

                <select name="stock" aria-label="Stock Levels"
                    class="rounded-md border-gray-300">
                    <option value="">All Stock Levels</option>

                    <option value="low"
                        @selected(request('stock')==='low' )>
                        Low Stock
                    </option>

                    <option value="available"
                        @selected(request('stock')==='available' )>
                        Above Reorder Level
                    </option>
                </select>

                <x-primary-button>Filter</x-primary-button>

                <a href="{{ route('inventory.items.index') }}"
                    class="text-sm text-gray-600 hover:underline">
                    Reset
                </a>
            </form>

            {{-- Inventory Table --}}
            <div class="overflow-x-auto">

                <table class="w-full text-left text-sm">

                    <thead class="bg-gray-100">
                        <tr>
                            <th class="p-3">Item Name</th>
                            <th class="p-3">Area</th>
                            <th class="p-3">Category</th>
                            <th class="p-3">Current Stock</th>
                            <th class="p-3">Reorder Level</th>
                            <th class="p-3">Stock Level</th>
                            <th class="p-3">Status</th>
                            <th class="p-3">Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($items as $item)

                        <tr class="border-b">

                            <td class="p-3 font-medium">
                                {{ $item->item_name }}
                            </td>

                            <td class="p-3">
                                <span @class([
                                    'text-sm font-semibold',
                                    'text-[#19374b]' => $item->category->area === 'cafe',
                                    'text-[#9b3a20]' => $item->category->area === 'laundry',
                                ])>
                                    {{ ucfirst($item->category->area) }}
                                </span>
                            </td>

                            <td class="p-3">
                                {{ $item->category->category_name }}
                            </td>

                            <td class="p-3">
                                {{ rtrim(rtrim($item->current_stock, '0'), '.') }}
                                {{ $item->baseUnit->abbreviation }}
                            </td>

                            <td class="p-3">
                                {{ rtrim(rtrim($item->reorder_level, '0'), '.') }}
                                {{ $item->baseUnit->abbreviation }}
                            </td>

                            {{-- Stock Level --}}
                            <td class="p-3">

                                @if ($item->current_stock == 0)

                                <span class="rounded-full bg-red-100 px-3 py-1 text-xs text-red-700">
                                    Out of Stock
                                </span>

                                @elseif ($item->isLowStock())

                                <span class="rounded-full bg-yellow-100 px-3 py-1 text-xs text-yellow-700">
                                    Low Stock
                                </span>

                                @else

                                <span class="rounded-full bg-green-100 px-3 py-1 text-xs text-green-700">
                                    Sufficient
                                </span>

                                @endif

                            </td>

                            {{-- Active Status --}}
                            <td class="p-3">

                                @if ($item->is_active)

                                <span class="rounded-full bg-green-100 px-3 py-1 text-xs text-green-700">
                                    Active
                                </span>

                                @else

                                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-600">
                                    Inactive
                                </span>

                                @endif

                            </td>

                            {{-- Actions --}}
                            <td class="p-3">

                                <div class="flex items-center gap-3">

                                    <a href="{{ route('inventory.items.edit', $item) }}"
                                        class="text-blue-600 hover:underline">
                                        Edit
                                    </a>

                                    <x-archive-button
                                        :action="route('inventory.items.update-status', $item)"
                                        :active="(bool) $item->is_active"
                                        :name="$item->item_name"
                                        :blocked="$item->is_active && $item->current_stock != 0
                                                ? 'Use up the remaining stock before archiving.' : null" />

                                </div>

                            </td>

                        </tr>

                        @empty

                        <tr>
                            <td colspan="8"
                                class="p-6 text-center text-gray-500">
                                No inventory items found.
                            </td>
                        </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            <div class="mt-6">
                <x-list-pager :paginator="$items" />
            </div>
        </div>
    </div>
</x-app-layout>