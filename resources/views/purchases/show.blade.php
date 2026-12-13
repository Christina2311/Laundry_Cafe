<x-app-layout>

    <x-slot name="header">
        <h1>Purchase #{{ $purchase->purchase_id }}</h1>
        <p>Purchase order details, receiving actions, and stock movement history.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            @include('purchases._navigation')

            <div class="jlc-form-topbar">
                <a href="{{ route('purchases.index') }}" class="jlc-back-link">
                    <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                    Back to Purchases
                </a>

                <span @class([
                    'jlc-status',
                    'is-waiting' => $purchase->purchase_status === 'pending',
                    'is-active' => $purchase->purchase_status === 'received',
                ])>
                    Status: {{ ucfirst($purchase->purchase_status) }}
                </span>
            </div>

            {{-- Success Message --}}
            @if (session('success'))
            <div class="jlc-alert-success mb-4">
                {{ session('success') }}
            </div>
            @endif

            {{-- Error Message --}}
            @if ($errors->any())
            <div class="jlc-alert-danger mb-4">
                {{ $errors->first() }}
            </div>
            @endif

            <div class="jlc-form-card mb-6">
                <div class="jlc-form-card-head">
                    <div>
                        <h2>Purchase Order #{{ $purchase->purchase_id }}</h2>
                        <p>Recorded {{ $purchase->purchase_date->format('M d, Y \a\t h:i A') }}</p>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($purchase->purchase_status === 'pending')
                        <a href="{{ route('purchases.edit', $purchase) }}"
                            class="jlc-btn-secondary">
                            Edit Purchase
                        </a>

                        <form method="POST"
                            action="{{ route('purchases.receive', $purchase) }}"
                            onsubmit="return confirm('Receive this purchase and update inventory stock?')">
                            @csrf
                            @method('PATCH')

                            <button type="submit" class="jlc-btn-success">
                                Receive Purchase
                            </button>
                        </form>
                        @endif

                        @if (in_array($purchase->purchase_status, ['pending', 'received']))
                        <form method="POST"
                            action="{{ route('purchases.cancel', $purchase) }}"
                            data-confirm="{{ $purchase->purchase_status === 'received'
                                ? 'Cancel this received purchase? Confirm that the purchased quantities are being removed or returned. Inventory stock will be deducted.'
                                : 'Cancel this pending purchase?' }}"
                            onsubmit="return confirm(this.dataset.confirm)">
                            @csrf
                            @method('PATCH')

                            <button type="submit" class="jlc-btn-danger">
                                Cancel Purchase
                            </button>
                        </form>
                        @endif
                    </div>
                </div>

                <div class="jlc-form-body">
                    <div class="jlc-form-stack">
                        {{-- Purchase Information --}}
                        <div class="jlc-detail-grid-4">
                            <div class="jlc-detail-card">
                                <span>Source Type</span>
                                <strong>{{ ucfirst($purchase->source_type) }}</strong>
                            </div>

                            <div class="jlc-detail-card">
                                <span>Source</span>
                                <strong>
                                    {{ $purchase->supplier?->supplier_name
                                        ?? $purchase->source_name
                                        ?? '—' }}
                                </strong>
                            </div>

                            <div class="jlc-detail-card">
                                <span>Purchase Date</span>
                                <strong>{{ $purchase->purchase_date->format('M d, Y h:i A') }}</strong>
                            </div>

                            <div class="jlc-detail-card">
                                <span>Recorded By</span>
                                <strong>{{ $purchase->recordedBy?->name ?? 'Unknown' }}</strong>
                            </div>
                        </div>

                        {{-- Purchased Items --}}
                        <div class="overflow-x-auto">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Inventory Item</th>
                                        <th>Purchased Quantity</th>
                                        <th>Conversion Factor</th>
                                        <th>Base Quantity</th>
                                        <th>Unit Cost</th>
                                        <th>Line Total</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @forelse ($purchase->purchaseDetails as $detail)
                                    <tr>
                                        <td class="font-semibold text-slate-900">
                                            {{ $detail->inventoryItem->item_name }}
                                        </td>

                                        <td>
                                            {{ rtrim(rtrim($detail->quantity_purchased, '0'), '.') }}
                                            {{ $detail->purchaseUnit->abbreviation }}
                                        </td>

                                        <td>
                                            {{ rtrim(rtrim($detail->conversion_factor, '0'), '.') }}
                                        </td>

                                        <td>
                                            {{ rtrim(rtrim($detail->base_quantity, '0'), '.') }}
                                            {{ $detail->inventoryItem->baseUnit->abbreviation }}
                                        </td>

                                        <td class="whitespace-nowrap">
                                            ₱{{ number_format($detail->unit_cost, 2) }}
                                        </td>

                                        <td class="whitespace-nowrap font-semibold">
                                            ₱{{ number_format($detail->line_total, 2) }}
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="p-8 text-center text-slate-500">
                                            No purchased items found.
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- Total Purchase Amount --}}
                        <div class="jlc-purchase-total-bar">
                            <div>
                                <span>Purchase Items</span>
                                <small class="text-slate-500 font-medium">
                                    {{ $purchase->purchaseDetails->count() }} line item(s)
                                </small>
                            </div>
                            <div class="text-right">
                                <span>Total Purchase Amount</span>
                                <strong>₱{{ number_format($purchase->total_amount, 2) }}</strong>
                            </div>
                        </div>

                        {{-- Purchase Status Information --}}
                        @if ($purchase->purchase_status === 'pending')
                        <div class="jlc-alert-warn">
                            This purchase is pending. Inventory stock has not been increased yet. Click <strong>Receive Purchase</strong> above when items arrive.
                        </div>
                        @elseif ($purchase->purchase_status === 'received')
                        <div class="jlc-alert-success">
                            This purchase has been received successfully. Its quantities have been added to inventory stock.
                        </div>
                        @elseif ($purchase->purchase_status === 'cancelled')
                        <div class="jlc-alert-danger">
                            This purchase has been cancelled and can no longer be modified or received.
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Purchase Stock Movement History --}}
            <div class="jlc-section">
                <div class="jlc-purchase-items-head">
                    <div>
                        <h3>Stock Movement History</h3>
                        <p>Inventory movements associated with this purchase.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table>
                        <thead>
                            <tr>
                                <th>Date and Time</th>
                                <th>Inventory Item</th>
                                <th>Movement</th>
                                <th>Quantity</th>
                                <th>Recorded By</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($stockMovements as $movement)
                            <tr>
                                <td class="whitespace-nowrap">
                                    {{ $movement->movement_date->format('M d, Y h:i A') }}
                                </td>

                                <td class="font-semibold text-slate-900">
                                    {{ $movement->inventoryItem->item_name }}
                                </td>

                                <td class="whitespace-nowrap">
                                    <span @class([
                                        'jlc-status',
                                        'is-active' => $movement->movement_type === 'in',
                                    ])>
                                        {{ ucwords(str_replace('_', ' ', $movement->movement_reason)) }}
                                    </span>
                                </td>

                                <td @class([
                                    'font-semibold whitespace-nowrap',
                                    'text-emerald-700' => $movement->movement_type === 'in',
                                    'text-rose-700' => $movement->movement_type === 'out',
                                ])>
                                    {{ $movement->movement_type === 'in' ? '+' : '' }}{{ rtrim(rtrim($movement->quantity_change, '0'), '.') }}
                                    {{ $movement->inventoryItem->baseUnit->abbreviation }}
                                </td>

                                <td>
                                    {{ $movement->recordedBy?->name ?? 'Unknown' }}
                                </td>

                                <td class="text-slate-600">
                                    {{ $movement->remarks ?? '—' }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="p-8 text-center text-slate-500">
                                    No inventory movements recorded for this purchase.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

</x-app-layout>
