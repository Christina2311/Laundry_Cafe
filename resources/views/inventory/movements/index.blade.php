<x-app-layout>

    <x-slot name="header">
        <h1>Stock Movement History</h1>
        <p>Monitor incoming and outgoing stock for café and laundry operations.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            <div class="jlc-top-actions">
                <a href="{{ route('inventory.movements.print', request()->query()) }}" target="_blank" rel="noopener" class="jlc-add">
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

            {{-- Filters --}}
            <form method="GET"
                action="{{ route('inventory.movements.index') }}"
                class="mb-6">

                <div class="mb-3">
                    <x-search-input placeholder="Search inventory item..." />
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div class="flex flex-col gap-3">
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

                        <select name="movement_type" aria-label="Movement Types"
                            class="rounded-md border-gray-300">
                            <option value="">
                                All Movement Types
                            </option>

                            <option value="in"
                                @selected(request('movement_type')==='in' )>
                                Stock In
                            </option>

                            <option value="out"
                                @selected(request('movement_type')==='out' )>
                                Stock Out
                            </option>
                        </select>

                        <select name="movement_reason" aria-label="Reasons"
                            class="rounded-md border-gray-300">
                            <option value="">
                                All Reasons
                            </option>

                            @foreach ($reasons as $value => $label)
                            <option
                                value="{{ $value }}"
                                @selected(request('movement_reason')===$value)>

                                {{ $label }}

                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-col gap-3">
                        <label class="jlc-date">
                            <span>From:</span>
                            <input type="date" name="date_from" value="{{ request('date_from') }}"
                                class="rounded-md border-gray-300">
                        </label>

                        <label class="jlc-date">
                            <span>To:</span>
                            <input type="date" name="date_to" value="{{ request('date_to') }}"
                                class="rounded-md border-gray-300">
                        </label>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <x-primary-button>Filter</x-primary-button>

                    <a href="{{ route('inventory.movements.index') }}"
                        class="text-sm text-gray-600 hover:underline">
                        Reset
                    </a>
                </div>
            </form>

            {{-- Record Count --}}
            <div class="mb-3 text-sm text-gray-500">
                {{ $movements->total() }} movement(s) found.
            </div>

            {{-- Stock Movement Table --}}
            <div class="overflow-x-auto">

                <table class="min-w-full divide-y divide-gray-200 text-sm">

                    <thead class="bg-gray-50">

                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">
                                Date & Time
                            </th>

                            <th class="px-4 py-3 text-left font-semibold">
                                Inventory Item
                            </th>

                            <th class="px-4 py-3 text-left font-semibold">
                                Type
                            </th>

                            <th class="px-4 py-3 text-left font-semibold">
                                Reason
                            </th>

                            <th class="px-4 py-3 text-right font-semibold">
                                Quantity
                            </th>

                            <th class="px-4 py-3 text-left font-semibold">
                                Reference
                            </th>

                            <th class="px-4 py-3 text-left font-semibold">
                                Recorded By
                            </th>

                            <th class="px-4 py-3 text-left font-semibold">
                                Remarks
                            </th>
                        </tr>

                    </thead>

                    <tbody class="divide-y divide-gray-200">

                        @forelse ($movements as $movement)

                        @php
                        $quantity = rtrim(
                        rtrim(
                        (string) $movement->quantity_change,
                        '0'
                        ),
                        '.'
                        );

                        $isStockIn =
                        $movement->movement_type === 'in';
                        @endphp

                        <tr class="hover:bg-gray-50">

                            {{-- Date --}}
                            <td class="whitespace-nowrap px-4 py-3">

                                <div>
                                    {{ $movement->movement_date->format('M d, Y') }}
                                </div>

                                <div class="text-xs text-gray-500">
                                    {{ $movement->movement_date->format('h:i A') }}
                                </div>

                            </td>

                            {{-- Inventory Item --}}
                            <td class="px-4 py-3">

                                <div class="font-medium">
                                    {{ $movement->inventoryItem?->item_name ?? 'Unknown Item' }}
                                </div>

                                <div class="text-xs text-gray-500">
                                    {{ $movement->inventoryItem?->category?->category_name ?? '—' }}
                                </div>

                            </td>

                            {{-- Movement Type --}}
                            <td class="whitespace-nowrap px-4 py-3">

                                @if ($isStockIn)

                                <span class="rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-700">
                                    Stock In
                                </span>

                                @else

                                <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-medium text-red-700">
                                    Stock Out
                                </span>

                                @endif

                            </td>

                            {{-- Movement Reason --}}
                            <td class="px-4 py-3">
                                {{ $reasons[$movement->movement_reason] ?? $movement->movement_reason }}
                            </td>

                            {{-- Quantity --}}
                            <td @class([ 'whitespace-nowrap px-4 py-3 text-right font-semibold' , 'text-green-600'=> $isStockIn,
                                'text-red-600' => !$isStockIn,
                                ])>

                                {{ $isStockIn ? '+' : '' }}{{ $quantity }}

                                {{ $movement->inventoryItem?->baseUnit?->abbreviation }}

                            </td>

                            {{-- Transaction Reference --}}
                            <td class="whitespace-nowrap px-4 py-3">

                                @if ($movement->purchase_detail_id)

                                Purchase #{{ $movement->purchaseDetail?->purchase_id ?? '—' }}

                                <div class="text-xs text-gray-500">
                                    Detail #{{ $movement->purchase_detail_id }}
                                </div>

                                @elseif ($movement->order_detail_id)

                                Order #{{ $movement->orderDetail?->order_id ?? '—' }}

                                <div class="text-xs text-gray-500">
                                    Detail #{{ $movement->order_detail_id }}
                                </div>

                                @elseif ($movement->laundry_order_id)

                                Laundry #{{ $movement->laundry_order_id }}

                                @else

                                —

                                @endif

                            </td>

                            {{-- Recorded By --}}
                            <td class="px-4 py-3">
                                {{ $movement->recordedBy?->name ?? 'Unknown User' }}
                            </td>

                            {{-- Remarks --}}
                            <td class="px-4 py-3 text-gray-600">
                                {{ $movement->remarks ?? '—' }}
                            </td>

                        </tr>

                        @empty

                        <tr>
                            <td colspan="8"
                                class="px-4 py-10 text-center text-gray-500">

                                No stock movements found.

                            </td>
                        </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- Pagination --}}
            <div class="mt-6">
                <x-list-pager :paginator="$movements" />
            </div>

            {{-- Information --}}
            <div class="mt-6 rounded-md bg-blue-50 p-4 text-sm text-blue-700">

                Stock movements are automatically recorded
                when inventory transactions are processed.
                These records cannot be manually edited
                or deleted.

            </div>
        </div>
    </div>
</x-app-layout>
