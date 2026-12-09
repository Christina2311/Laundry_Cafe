<x-app-layout>

    <x-slot name="header">
        <h1>Purchase Management</h1>
        <p>Review purchase details and stock movements.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">

                @include('purchases._navigation')

                {{-- Success Message --}}
                @if (session('success'))
                <div class="mb-4 rounded-md bg-green-100 p-4 text-green-700">
                    {{ session('success') }}
                </div>
                @endif

                {{-- Error Message --}}
                @if ($errors->any())
                <div class="mb-4 rounded-md bg-red-100 p-4 text-red-700">
                    {{ $errors->first() }}
                </div>
                @endif

                {{-- Purchase Header --}}
                <div class="flex flex-wrap items-center justify-between gap-4 mb-6">

                    <div>
                        <h3 class="text-xl font-semibold">
                            Purchase #{{ $purchase->purchase_id }}
                        </h3>

                        <p class="text-sm text-gray-500">
                            Status: {{ ucfirst($purchase->purchase_status) }}
                        </p>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex flex-wrap items-center gap-3">

                        @if ($purchase->purchase_status === 'pending')

                        {{-- Edit Purchase --}}
                        <a href="{{ route('purchases.edit', $purchase) }}"
                            class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm">
                            Edit Purchase
                        </a>

                        {{-- Receive Purchase --}}
                        <form method="POST"
                            action="{{ route('purchases.receive', $purchase) }}"
                            onsubmit="return confirm('Receive this purchase and update inventory stock?')">

                            @csrf
                            @method('PATCH')

                            <button type="submit"
                                class="px-4 py-2 bg-green-600 hover:bg-green-700
                                           text-white rounded-md text-sm font-medium">

                                Receive Purchase

                            </button>

                        </form>

                        @endif

                        {{-- Cancel Purchase --}}
                        @if (in_array($purchase->purchase_status, ['pending', 'received']))

                        <form method="POST"
                            action="{{ route('purchases.cancel', $purchase) }}"
                            data-confirm="{{ $purchase->purchase_status === 'received'
                                    ? 'Cancel this received purchase? Confirm that the purchased quantities are being removed or returned. Inventory stock will be deducted.'
                                    : 'Cancel this pending purchase?' }}"
                            onsubmit="return confirm(this.dataset.confirm)">

                            @csrf
                            @method('PATCH')

                            <button type="submit"
                                class="px-4 py-2 bg-red-600 hover:bg-red-700
                                           text-white rounded-md text-sm font-medium">

                                Cancel Purchase

                            </button>

                        </form>

                        @endif

                    </div>

                </div>

                {{-- Purchase Information --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 mb-6">

                    <div>
                        <p class="text-sm text-gray-500">
                            Source Type
                        </p>

                        <p>
                            {{ ucfirst($purchase->source_type) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">
                            Source
                        </p>

                        <p>
                            {{ $purchase->supplier?->supplier_name
                                ?? $purchase->source_name
                                ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">
                            Receipt / Invoice No.
                        </p>

                        <p>
                            {{ $purchase->receipt_number ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">
                            Purchase Date
                        </p>

                        <p>
                            {{ $purchase->purchase_date->format('M d, Y h:i A') }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">
                            Recorded By
                        </p>

                        <p>
                            {{ $purchase->recordedBy?->name ?? 'Unknown' }}
                        </p>
                    </div>

                </div>

                {{-- Purchased Items --}}
                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y text-sm">

                        <thead class="bg-gray-50 text-left">

                            <tr>
                                <th class="p-3">Inventory Item</th>
                                <th class="p-3">Purchased Quantity</th>
                                <th class="p-3">Conversion Factor</th>
                                <th class="p-3">Base Quantity</th>
                                <th class="p-3">Unit Cost</th>
                                <th class="p-3">Line Total</th>
                            </tr>

                        </thead>

                        <tbody class="divide-y">

                            @forelse ($purchase->purchaseDetails as $detail)

                            <tr>

                                <td class="p-3 font-medium">
                                    {{ $detail->inventoryItem->item_name }}
                                </td>

                                <td class="p-3">
                                    {{ rtrim(rtrim($detail->quantity_purchased, '0'), '.') }}
                                    {{ $detail->purchaseUnit->abbreviation }}
                                </td>

                                <td class="p-3">
                                    {{ rtrim(rtrim($detail->conversion_factor, '0'), '.') }}
                                </td>

                                <td class="p-3">
                                    {{ rtrim(rtrim($detail->base_quantity, '0'), '.') }}
                                    {{ $detail->inventoryItem->baseUnit->abbreviation }}
                                </td>

                                <td class="p-3 whitespace-nowrap">
                                    ₱{{ number_format($detail->unit_cost, 2) }}
                                </td>

                                <td class="p-3 whitespace-nowrap">
                                    ₱{{ number_format($detail->line_total, 2) }}
                                </td>

                            </tr>

                            @empty

                            <tr>
                                <td colspan="6"
                                    class="p-8 text-center text-gray-500">

                                    No purchased items found.

                                </td>
                            </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

                {{-- Total Purchase Amount --}}
                <div class="border-t mt-6 pt-6 text-right">

                    <p class="text-sm text-gray-500">
                        Total Purchase Amount
                    </p>

                    <p class="text-2xl font-bold">
                        ₱{{ number_format($purchase->total_amount, 2) }}
                    </p>

                </div>

                {{-- Purchase Status Information --}}
                @if ($purchase->purchase_status === 'pending')

                <div class="mt-6 rounded-md bg-yellow-50
                                p-4 text-sm text-yellow-700">

                    This purchase is pending. Inventory stock has not
                    been increased yet.

                </div>

                @elseif ($purchase->purchase_status === 'received')

                <div class="mt-6 rounded-md bg-green-50
                                p-4 text-sm text-green-700">

                    This purchase has been received successfully.
                    Its quantities have been added to inventory stock.

                </div>

                @elseif ($purchase->purchase_status === 'cancelled')

                <div class="mt-6 rounded-md bg-red-50
                                p-4 text-sm text-red-700">

                    This purchase has been cancelled and can no longer
                    be modified or received.

                </div>

                @endif

                {{-- Purchase Stock Movement History --}}
                <div class="mt-8 border-t pt-6">

                    <h3 class="text-lg font-semibold text-gray-900">
                        Stock Movement History
                    </h3>

                    <p class="mt-1 mb-4 text-sm text-gray-500">
                        Inventory movements associated with this purchase.
                    </p>

                    <div class="overflow-x-auto">

                        <table class="min-w-full divide-y text-sm">

                            <thead class="bg-gray-50 text-left">

                                <tr>
                                    <th class="p-3">Date and Time</th>
                                    <th class="p-3">Inventory Item</th>
                                    <th class="p-3">Movement</th>
                                    <th class="p-3">Quantity</th>
                                    <th class="p-3">Recorded By</th>
                                    <th class="p-3">Remarks</th>
                                </tr>

                            </thead>

                            <tbody class="divide-y">

                                @forelse ($stockMovements as $movement)

                                <tr>

                                    {{-- Movement Date --}}
                                    <td class="p-3 whitespace-nowrap">
                                        {{ $movement->movement_date->format('M d, Y h:i A') }}
                                    </td>

                                    {{-- Inventory Item --}}
                                    <td class="p-3 font-medium">
                                        {{ $movement->inventoryItem->item_name }}
                                    </td>

                                    {{-- Movement Reason --}}
                                    <td class="p-3 whitespace-nowrap">

                                        <span @class([ 'px-2 py-1 rounded-full text-xs font-medium' , 'bg-green-100 text-green-700'=>
                                            $movement->movement_type === 'in',

                                            'bg-red-100 text-red-700' =>
                                            $movement->movement_type === 'out',
                                            ])>

                                            {{ ucwords(str_replace(
                                                    '_',
                                                    ' ',
                                                    $movement->movement_reason
                                                )) }}

                                        </span>

                                    </td>

                                    {{-- Quantity Change --}}
                                    <td @class([ 'p-3 font-semibold whitespace-nowrap' , 'text-green-600'=>
                                        $movement->movement_type === 'in',

                                        'text-red-600' =>
                                        $movement->movement_type === 'out',
                                        ])>

                                        {{ $movement->movement_type === 'in' ? '+' : '' }}{{ rtrim(rtrim($movement->quantity_change, '0'), '.') }}

                                        {{ $movement->inventoryItem->baseUnit->abbreviation }}

                                    </td>

                                    {{-- Recorded By --}}
                                    <td class="p-3">
                                        {{ $movement->recordedBy?->name ?? 'Unknown' }}
                                    </td>

                                    {{-- Remarks --}}
                                    <td class="p-3 text-gray-600">
                                        {{ $movement->remarks ?? '—' }}
                                    </td>

                                </tr>

                                @empty

                                <tr>

                                    <td colspan="6"
                                        class="p-8 text-center text-gray-500">

                                        No inventory movements recorded
                                        for this purchase.

                                    </td>

                                </tr>

                                @endforelse

                            </tbody>

                        </table>

                    </div>

                </div>

                {{-- Back Navigation --}}
                <div class="mt-6">

                    <a href="{{ route('purchases.index') }}"
                        class="text-sm text-blue-600 hover:underline">

                        Back to Purchases

                    </a>

                </div>
        </div>
    </div>

</x-app-layout>
