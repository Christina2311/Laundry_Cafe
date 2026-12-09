<x-app-layout>

    <x-slot name="header">
        <h1>Purchase Management</h1>
        <p>Manage inventory purchases and receiving.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">

                @include('purchases._navigation')

                @if (session('success'))
                <div class="mb-4 rounded-md bg-green-100 p-4 text-green-700">
                    {{ session('success') }}
                </div>
                @endif

                <div class="flex flex-wrap justify-between items-center gap-4 mb-6">

                    <div>
                        <h3 class="text-lg font-semibold">
                            Purchase Records
                        </h3>

                        <p class="text-sm text-gray-500">
                            Manage inventory purchases and receiving.
                        </p>
                    </div>

                    <a href="{{ route('purchases.create') }}"
                        class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm">
                        + New Purchase
                    </a>

                </div>

                {{-- Summary --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">

                    @foreach ($summary as $status => $count)

                    <div class="border rounded-lg p-4">

                        <p class="text-sm text-gray-500">
                            {{ ucfirst($status) }}
                        </p>

                        <p class="text-2xl font-semibold">
                            {{ $count }}
                        </p>

                    </div>

                    @endforeach

                </div>
                {{-- Filtered Summary --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">

                    <div class="rounded-lg border bg-gray-50 p-4">

                        <p class="text-sm text-gray-500">
                            Matching Purchase Records
                        </p>

                        <p class="mt-1 text-xl font-semibold">
                            {{ number_format($filteredSummary['count']) }}
                        </p>

                    </div>

                    <div class="rounded-lg border bg-gray-50 p-4">

                        <p class="text-sm text-gray-500">
                            Received Purchase Value
                        </p>

                        <p class="mt-1 text-xl font-semibold">
                            ₱{{ number_format($filteredSummary['received_total'], 2) }}
                        </p>

                        <p class="mt-1 text-xs text-gray-500">
                            Excludes pending and cancelled purchases.
                        </p>

                    </div>

                </div>
                {{-- Filters --}}
                <form method="GET"
                    action="{{ route('purchases.index') }}"
                    class="mb-6">

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">

                        {{-- Search --}}
                        <div>
                            <x-input-label for="search" value="Search" />

                            <x-text-input
                                id="search"
                                name="search"
                                class="mt-1 block w-full"
                                placeholder="Search ID, receipt or source..."
                                :value="$filters['search'] ?? ''" />
                        </div>

                        {{-- Status --}}
                        <div>
                            <x-input-label for="status" value="Status" />

                            <select
                                id="status"
                                name="status"
                                class="mt-1 block w-full rounded-md border-gray-300 text-sm">

                                <option value="">All Statuses</option>

                                @foreach (['pending', 'received', 'cancelled'] as $status)

                                <option value="{{ $status }}"
                                    @selected(($filters['status'] ?? '' )===$status)>
                                    {{ ucfirst($status) }}
                                </option>

                                @endforeach

                            </select>
                        </div>

                        {{-- Source Type --}}
                        <div>
                            <x-input-label for="source_type" value="Source Type" />

                            <select
                                id="source_type"
                                name="source_type"
                                class="mt-1 block w-full rounded-md border-gray-300 text-sm">

                                <option value="">All Sources</option>

                                @foreach (['supplier', 'store', 'other'] as $source)

                                <option value="{{ $source }}"
                                    @selected(($filters['source_type'] ?? '' )===$source)>
                                    {{ ucfirst($source) }}
                                </option>

                                @endforeach

                            </select>
                        </div>

                        {{-- From Date --}}
                        <div>
                            <x-input-label for="date_from" value="From Date" />

                            <x-text-input
                                id="date_from"
                                name="date_from"
                                type="date"
                                class="mt-1 block w-full"
                                :value="$filters['date_from'] ?? ''" />
                        </div>

                        {{-- To Date --}}
                        <div>
                            <x-input-label for="date_to" value="To Date" />

                            <x-text-input
                                id="date_to"
                                name="date_to"
                                type="date"
                                class="mt-1 block w-full"
                                :value="$filters['date_to'] ?? ''" />
                        </div>

                        {{-- Filter Actions --}}
                        <div class="flex items-end gap-3">

                            <x-primary-button>
                                Filter
                            </x-primary-button>

                            <a href="{{ route('purchases.index') }}"
                                class="py-2 text-sm text-gray-600 hover:underline">
                                Reset
                            </a>

                        </div>

                    </div>

                </form>

                @if ($errors->any())
                <div class="mb-4 text-sm text-red-600">
                    {{ $errors->first() }}
                </div>
                @endif

                {{-- Table --}}
                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y text-sm">

                        <thead class="bg-gray-50 text-left">
                            <tr>
                                <th class="p-3">Purchase ID</th>
                                <th class="p-3">Receipt No.</th>
                                <th class="p-3">Date</th>
                                <th class="p-3">Source</th>
                                <th class="p-3">Items</th>
                                <th class="p-3">Total Amount</th>
                                <th class="p-3">Status</th>
                                <th class="p-3">Actions</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y">

                            @forelse ($purchases as $purchase)

                            <tr>

                                <td class="p-3 font-medium">
                                    #{{ $purchase->purchase_id }}
                                </td>

                                <td class="p-3">
                                    {{ $purchase->receipt_number ?? '—' }}
                                </td>

                                <td class="p-3 whitespace-nowrap">
                                    {{ $purchase->purchase_date->format('M d, Y') }}
                                </td>

                                <td class="p-3">
                                    {{ $purchase->supplier?->supplier_name
                                            ?? $purchase->source_name
                                            ?? '—' }}

                                    <div class="text-xs text-gray-500">
                                        {{ ucfirst($purchase->source_type) }}
                                    </div>
                                </td>

                                <td class="p-3">
                                    {{ $purchase->purchase_details_count }}
                                </td>

                                <td class="p-3 whitespace-nowrap">
                                    ₱{{ number_format($purchase->total_amount, 2) }}
                                </td>

                                <td class="p-3">

                                    <span @class([ 'text-sm font-semibold' , 'text-yellow-700'=>
                                        $purchase->purchase_status === 'pending',
                                        'text-green-700' =>
                                        $purchase->purchase_status === 'received',
                                        'text-red-700' =>
                                        $purchase->purchase_status === 'cancelled',
                                        ])>
                                        {{ ucfirst($purchase->purchase_status) }}
                                    </span>

                                </td>

                                <td class="p-3 whitespace-nowrap">

                                    <a href="{{ route('purchases.show', $purchase) }}"
                                        class="text-blue-600 hover:underline">
                                        View
                                    </a>

                                    @if ($purchase->purchase_status === 'pending')

                                    <a href="{{ route('purchases.edit', $purchase) }}"
                                        class="ml-3 text-blue-600 hover:underline">
                                        Edit
                                    </a>

                                    @endif

                                </td>

                            </tr>

                            @empty

                            <tr>
                                <td colspan="8"
                                    class="p-8 text-center text-gray-500">
                                    No purchase records found.
                                </td>
                            </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

                <div class="mt-6">
                    <x-list-pager :paginator="$purchases" />
                </div>
        </div>
    </div>

</x-app-layout>
