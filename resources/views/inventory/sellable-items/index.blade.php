<x-app-layout>

    <x-slot name="header">
        <h1>Sellable Product Management</h1>
        <p>Manage product variants, selling prices, and recipe configuration status.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            <div class="jlc-top-actions">
                <a href="{{ route('inventory.product-setup.create') }}"
                    class="jlc-add">
                    + Quick Product Setup
                </a>
                <a href="{{ route('inventory.sellable-items.create') }}"
                    class="jlc-btn-secondary">
                    + Add Variant Only
                </a>
            </div>

            @include('inventory._navigation')

            {{-- Actions --}}

            {{-- Success Message --}}
            @if (session('success'))
            <div class="mb-4 rounded-md bg-green-50 p-4 text-sm text-green-700">
                {{ session('success') }}
            </div>
            @endif

            {{-- Validation Errors --}}
            @if ($errors->any())
            <div class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
                @endforeach
            </div>
            @endif

            {{-- Filters --}}
            <form method="GET"
                action="{{ route('inventory.sellable-items.index') }}"
                class="mb-6 flex flex-wrap items-center gap-3">

                <x-search-input placeholder="Search products..." />

                <select name="menu_item_id" aria-label="Menu Items"
                    class="rounded-md border-gray-300">
                    <option value="">
                        All Menu Items
                    </option>

                    @foreach ($menuItems as $menuItem)

                    <option
                        value="{{ $menuItem->menu_item_id }}"
                        @selected(request('menu_item_id')==$menuItem->menu_item_id)>

                        {{ $menuItem->menu_item_name }}

                    </option>

                    @endforeach
                </select>

                <select name="status" aria-label="Statuses"
                    class="rounded-md border-gray-300">
                    <option value="">
                        All Statuses
                    </option>

                    <option value="active"
                        @selected(request('status')==='active' )>
                        Active
                    </option>

                    <option value="inactive"
                        @selected(request('status')==='inactive' )>
                        Inactive
                    </option>
                </select>

                <x-primary-button>Filter</x-primary-button>

                <a href="{{ route('inventory.sellable-items.index') }}"
                    class="text-sm text-gray-600 hover:underline">
                    Reset
                </a>
            </form>

            <p class="mb-3 text-sm text-gray-500">
                {{ $items->total() }} café product(s) found.
            </p>

            {{-- Products Table --}}
            <div class="overflow-x-auto">

                <table class="min-w-full divide-y divide-gray-200 text-sm">

                    <thead class="bg-gray-50">

                        <tr>
                            <th class="px-4 py-3 text-left">
                                Product
                            </th>

                            <th class="px-4 py-3 text-left">
                                Menu Item
                            </th>

                            <th class="px-4 py-3 text-right">
                                Price
                            </th>

                            <th class="px-4 py-3 text-left">
                                Recipe
                            </th>

                            <th class="px-4 py-3 text-left">
                                Status
                            </th>

                            <th class="px-4 py-3 text-left">
                                Actions
                            </th>
                        </tr>

                    </thead>

                    <tbody class="divide-y divide-gray-200">

                        @forelse ($items as $item)

                        <tr class="hover:bg-gray-50">

                            <td class="px-4 py-3 font-medium">
                                {{ $item->item_name }}
                            </td>

                            <td class="px-4 py-3">

                                {{ $item->menuItem->menu_item_name ?? '—' }}

                                @if (!$item->menuItem?->is_active)

                                <p class="mt-1 text-xs text-red-600">
                                    Parent unavailable
                                </p>

                                @endif

                            </td>

                            <td class="whitespace-nowrap px-4 py-3 text-right font-semibold">
                                ₱{{ number_format($item->current_price, 2) }}
                            </td>

                            {{-- Recipe Status --}}
                            <td class="px-4 py-3">

                                @if ($item->active_recipes_count > 1)

                                <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-medium text-red-700">
                                    Multiple Active Recipes
                                </span>

                                @elseif (
                                $item->active_recipes_count === 1
                                && $item->configured_recipes_count === 1
                                )

                                <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-medium text-green-700">
                                    Configured
                                </span>

                                @else

                                <span class="rounded-full bg-yellow-100 px-3 py-1 text-xs font-medium text-yellow-700">
                                    Not Configured
                                </span>

                                @endif

                            </td>

                            {{-- Product Status --}}
                            <td class="px-4 py-3">

                                @if ($item->is_active)

                                <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-medium text-green-700">
                                    Active
                                </span>

                                @else

                                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700">
                                    Inactive
                                </span>

                                @endif

                            </td>

                            {{-- Actions --}}
                            <td class="px-4 py-3">

                                <div class="flex items-center gap-3">

                                    <a href="{{ route('inventory.sellable-items.edit', $item) }}"
                                        class="font-medium text-blue-600 hover:underline">
                                        Edit
                                    </a>

                                    <a href="{{ route('inventory.recipes.index', [
                                            'item_id' => $item->item_id,
                                        ]) }}"
                                        class="font-medium text-blue-600 hover:underline">

                                        Recipes

                                    </a>

                                    <x-archive-button
                                        :action="route('inventory.sellable-items.update-status', $item)"
                                        :active="(bool) $item->is_active"
                                        :name="$item->item_name" />

                                </div>

                            </td>

                        </tr>

                        @empty

                        <tr>
                            <td colspan="6"
                                class="px-4 py-10 text-center text-gray-500">
                                No café products found.
                            </td>
                        </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            <div class="mt-6">
                {{ $items->links() }}
            </div>

            <div class="mt-6 rounded-md bg-blue-50 p-4 text-sm text-blue-700">

                Active product status does not guarantee POS
                availability. The parent menu item must be active,
                the recipe must be valid, and sufficient inventory
                must be available.

            </div>
        </div>
    </div>
</x-app-layout>
