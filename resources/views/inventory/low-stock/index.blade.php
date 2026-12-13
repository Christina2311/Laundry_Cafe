<x-app-layout>

    <x-slot name="header">
        <h1>Low Stock Monitoring</h1>
        <p>Monitor stock availability and identify supplies that require replenishment.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">

            <div class="jlc-top-actions">
                <a href="{{ route('purchases.create') }}" class="jlc-add">
                    + Create Purchase
                </a>
                <a href="{{ route('inventory.low-stock.print', request()->query()) }}" target="_blank" rel="noopener" class="jlc-btn-secondary">
                    Download PDF
                </a>
            </div>

            @include('inventory._navigation')



            {{-- Validation Errors --}}
            @if ($errors->any())
            <div class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
                @endforeach
            </div>
            @endif

            {{-- Summary Cards --}}
            <section class="jlc-kpi-grid is-four mb-5" aria-label="Stock Status Summary">
                <a href="{{ route('inventory.low-stock.index') }}"
                    @class(['jlc-kpi-link', 'is-active-kpi' => !request('stock_status')])>
                    <article class="jlc-kpi-card is-slate">
                        <div class="jlc-kpi-head">
                            <div>
                                <span class="jlc-kpi-label">Active Items</span>
                                <p class="jlc-kpi-sub">Monitored supplies</p>
                            </div>
                            <span class="jlc-kpi-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" /></svg>
                            </span>
                        </div>
                        <div class="jlc-kpi-value">{{ $summary['total'] }}</div>
                    </article>
                </a>

                <a href="{{ route('inventory.low-stock.index', ['stock_status' => 'out']) }}"
                    @class(['jlc-kpi-link', 'is-active-kpi' => request('stock_status') === 'out'])>
                    <article class="jlc-kpi-card is-rose">
                        <div class="jlc-kpi-head">
                            <div>
                                <span class="jlc-kpi-label">Out of Stock</span>
                                <p class="jlc-kpi-sub">Needs immediate restock</p>
                            </div>
                            <span class="jlc-kpi-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M12 9v4M12 17h.01M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" /></svg>
                            </span>
                        </div>
                        <div class="jlc-kpi-value">{{ $summary['out'] }}</div>
                    </article>
                </a>

                <a href="{{ route('inventory.low-stock.index', ['stock_status' => 'low']) }}"
                    @class(['jlc-kpi-link', 'is-active-kpi' => request('stock_status') === 'low'])>
                    <article class="jlc-kpi-card is-amber">
                        <div class="jlc-kpi-head">
                            <div>
                                <span class="jlc-kpi-label">Low Stock</span>
                                <p class="jlc-kpi-sub">At or below reorder level</p>
                            </div>
                            <span class="jlc-kpi-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="m3 7 6 6 4-4 8 8M15 17h6v-6" /></svg>
                            </span>
                        </div>
                        <div class="jlc-kpi-value">{{ $summary['low'] }}</div>
                    </article>
                </a>

                <a href="{{ route('inventory.low-stock.index', ['stock_status' => 'sufficient']) }}"
                    @class(['jlc-kpi-link', 'is-active-kpi' => request('stock_status') === 'sufficient'])>
                    <article class="jlc-kpi-card is-emerald">
                        <div class="jlc-kpi-head">
                            <div>
                                <span class="jlc-kpi-label">Sufficient Stock</span>
                                <p class="jlc-kpi-sub">Above reorder level</p>
                            </div>
                            <span class="jlc-kpi-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5" /></svg>
                            </span>
                        </div>
                        <div class="jlc-kpi-value">{{ $summary['sufficient'] }}</div>
                    </article>
                </a>
            </section>

            {{-- Filters --}}
            <form method="GET"
                action="{{ route('inventory.low-stock.index') }}"
                class="mb-6 flex flex-wrap items-center gap-3">

                <x-search-input placeholder="Search inventory item..." />

                <select name="category_id" aria-label="Categories"
                    class="rounded-md border-gray-300">
                    <option value="">
                        All Categories
                    </option>

                    @foreach ($categories as $category)
                    <option
                        value="{{ $category->category_id }}"
                        @selected(request('category_id')==$category->category_id)>

                        {{ $category->category_name }}

                    </option>
                    @endforeach
                </select>

                <select name="stock_status" aria-label="Stock Statuses"
                    class="rounded-md border-gray-300">
                    <option value="">
                        All Stock Statuses
                    </option>

                    <option value="out"
                        @selected(request('stock_status')==='out' )>
                        Out of Stock
                    </option>

                    <option value="low"
                        @selected(request('stock_status')==='low' )>
                        Low Stock
                    </option>

                    <option value="sufficient"
                        @selected(request('stock_status')==='sufficient' )>
                        Sufficient Stock
                    </option>
                </select>

                <x-primary-button>Filter</x-primary-button>

                <a href="{{ route('inventory.low-stock.index') }}"
                    class="text-sm text-gray-600 hover:underline">
                    Reset
                </a>
            </form>

            <p class="mb-3 text-sm text-gray-500">
                {{ $items->total() }} inventory item(s) found.
            </p>

            {{-- Inventory Table --}}
            <div class="overflow-x-auto">

                <table class="min-w-full divide-y divide-gray-200 text-sm">

                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left">
                                Inventory Item
                            </th>

                            <th class="px-4 py-3 text-left">
                                Category
                            </th>

                            <th class="px-4 py-3 text-right">
                                Current Stock
                            </th>

                            <th class="px-4 py-3 text-right">
                                Reorder Level
                            </th>

                            <th class="px-4 py-3 text-left">
                                Stock Status
                            </th>

                            <th class="px-4 py-3 text-left">
                                Action
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200">

                        @forelse ($items as $item)

                        @php
                        $stock = rtrim(
                        rtrim((string) $item->current_stock, '0'),
                        '.'
                        );

                        $reorder = rtrim(
                        rtrim((string) $item->reorder_level, '0'),
                        '.'
                        );

                        $unit = $item->baseUnit->abbreviation;
                        @endphp

                        <tr class="hover:bg-gray-50">

                            <td class="px-4 py-3 font-medium">
                                {{ $item->item_name }}
                            </td>

                            <td class="px-4 py-3">
                                {{ $item->category->category_name }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3 text-right font-semibold">
                                {{ $stock }} {{ $unit }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                {{ $reorder }} {{ $unit }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3">

                                @if ($item->current_stock == 0)

                                <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-medium text-red-700">
                                    Out of Stock
                                </span>

                                @elseif ($item->isLowStock())

                                <span class="rounded-full bg-yellow-100 px-3 py-1 text-xs font-medium text-yellow-700">
                                    Low Stock
                                </span>

                                @else

                                <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-medium text-green-700">
                                    Sufficient Stock
                                </span>

                                @endif

                            </td>

                            <td class="px-4 py-3">

                                <a href="{{ route('inventory.items.edit', $item) }}"
                                    class="font-medium text-blue-600 hover:underline">
                                    Edit Item
                                </a>

                            </td>

                        </tr>

                        @empty

                        <tr>
                            <td colspan="6"
                                class="px-4 py-10 text-center text-gray-500">
                                No matching inventory items found.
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

                Stock alerts are based on each inventory
                item's configured reorder level.
                Inactive inventory items are excluded
                from monitoring.

            </div>
        </div>
    </div>
</x-app-layout>