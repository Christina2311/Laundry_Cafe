<x-app-layout>

    <x-slot name="header">
        <h1>Menu Item Management</h1>
        <p>Manage café products and their general information.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            <div class="jlc-top-actions">
                <a href="{{ route('inventory.product-setup.create') }}"
                    class="jlc-add">
                    + Quick Product Setup
                </a>
                <a href="{{ route('inventory.menu-items.create') }}"
                    class="jlc-btn-secondary">
                    + Add Menu Item Only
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
                action="{{ route('inventory.menu-items.index') }}"
                class="mb-6 flex flex-wrap items-center gap-3">

                <x-search-input placeholder="Search menu items..." />

                <select name="category" aria-label="Categories"
                    class="rounded-md border-gray-300">
                    <option value="">
                        All Categories
                    </option>

                    @foreach ($categories as $category)
                    <option value="{{ $category }}"
                        @selected(request('category')===$category)>
                        {{ $category }}
                    </option>
                    @endforeach
                </select>

                <select name="status" aria-label="Statuses"
                    class="rounded-md border-gray-300">
                    <option value="">All Statuses</option>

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

                <a href="{{ route('inventory.menu-items.index') }}"
                    class="text-sm text-gray-600 hover:underline">
                    Reset
                </a>
            </form>

            <p class="mb-3 text-sm text-gray-500">
                {{ $menuItems->total() }} menu item(s) found.
            </p>

            {{-- Menu Items Table --}}
            <div class="overflow-x-auto">

                <table class="min-w-full divide-y divide-gray-200 text-sm">

                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left">
                                Menu Item
                            </th>

                            <th class="px-4 py-3 text-left">
                                Category
                            </th>

                            <th class="px-4 py-3 text-left">
                                Description
                            </th>

                            <th class="px-4 py-3 text-center">
                                Sellable Products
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

                        @forelse ($menuItems as $item)

                        <tr class="hover:bg-gray-50">

                            <td class="px-4 py-3 font-medium">
                                {{ $item->menu_item_name }}
                            </td>

                            <td class="px-4 py-3">
                                {{ $item->category }}
                            </td>

                            <td class="px-4 py-3 text-gray-600">
                                {{ \Illuminate\Support\Str::limit($item->description ?? '—', 80) }}
                            </td>

                            <td class="px-4 py-3 text-center">
                                {{ $item->sellable_items_count }}
                            </td>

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

                            <td class="px-4 py-3">

                                <div class="flex items-center gap-3">

                                    <a href="{{ route('inventory.menu-items.edit', $item) }}"
                                        class="font-medium text-blue-600 hover:underline">
                                        Edit
                                    </a>

                                    <x-archive-button
                                        :action="route('inventory.menu-items.update-status', $item)"
                                        :active="(bool) $item->is_active"
                                        :name="$item->menu_item_name" />

                                </div>

                            </td>

                        </tr>

                        @empty

                        <tr>
                            <td colspan="6"
                                class="px-4 py-10 text-center text-gray-500">
                                No menu items found.
                            </td>
                        </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            <div class="mt-6">
                {{ $menuItems->links() }}
            </div>
        </div>
    </div>
</x-app-layout>