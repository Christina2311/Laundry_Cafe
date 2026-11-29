@php
    use App\Services\DashboardService;
@endphp

<x-app-layout>
    <div class="jlc-dashboard">

        <header class="jlc-page-header">
            <h1>DASHBOARD</h1>
            <p>{{ now()->format('F j, Y') }} &middot; Daily Summary</p>
            <p>{{ mb_strtoupper($greeting . ', ' . auth()->user()->name) }}!</p>
        </header>

        <div class="jlc-grid">
            <x-dashboard.stat-card class="jlc-area-revenue" icon="peso" title="Daily Revenue"
                subtitle="Total sales for today" :amount="$summary['revenue']" />
            <x-dashboard.stat-card class="jlc-area-cash" icon="cash" title="Cash Sales"
                subtitle="Paid via cash" :amount="$summary['cash']" />
            <x-dashboard.stat-card class="jlc-area-gcash" icon="wallet" title="GCash Sales"
                subtitle="Digital wallet transactions" :amount="$summary['gcash']" />
            <x-dashboard.stat-card class="jlc-area-discount" icon="discount" title="Discounts Given"
                subtitle="Senior · PWD · Promos" :amount="$summary['discounts']" />
            <x-dashboard.stat-card class="jlc-area-average" icon="cart" title="Avg. Order Value"
                subtitle="Average revenue per order" :amount="$summary['average']" />

            {{-- Best-Selling Items --}}
            <section class="jlc-card jlc-panel jlc-area-best">
                <h2>Best-Selling Items</h2>
                <table class="jlc-lined">
                    <thead>
                        <tr><th class="jlc-rank">#</th><th>Product Name</th><th class="jlc-num">Sold</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($bestSellers as $item)
                            <tr>
                                <td class="jlc-rank">{{ $loop->iteration }}</td>
                                <td title="{{ $item->item_name }}">{{ $item->item_name }}</td>
                                <td class="jlc-num">{{ DashboardService::quantity($item->sold) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="jlc-empty">No sales yet today.</td></tr>
                        @endforelse

                        @for ($i = max($bestSellers->count(), 1); $i < DashboardService::LIST_ROWS; $i++)
                            <tr><td colspan="3"></td></tr>
                        @endfor
                    </tbody>
                </table>
            </section>

            {{-- Current Inventory --}}
            <section class="jlc-card jlc-panel jlc-area-inventory">
                <h2>Current Inventory</h2>
                <table class="jlc-lined">
                    <tbody>
                        @forelse ($inventory as $item)
                            <tr>
                                <td title="{{ $item->item_name }}">{{ $item->item_name }}</td>
                                <td class="jlc-num">
                                    {{ DashboardService::quantity($item->current_stock) }} {{ $item->baseUnit->abbreviation }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="jlc-empty">No inventory items yet.</td></tr>
                        @endforelse

                        @for ($i = max($inventory->count(), 1); $i < DashboardService::LIST_ROWS; $i++)
                            <tr><td colspan="2"></td></tr>
                        @endfor
                    </tbody>
                </table>
                <x-dashboard.pager :paginator="$inventory" />
            </section>

            {{-- Low-Stock Alerts --}}
            <section class="jlc-card jlc-panel jlc-area-stock">
                <h2>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 7 6 6 4-4 8 8M15 17h6v-6" /></svg>
                    Low-Stock Alerts
                </h2>
                <ul class="jlc-stock-list">
                    @forelse ($lowStock as $item)
                        @php $isOut = (float) $item->current_stock <= 0; @endphp
                        <li @class(['is-low' => ! $isOut, 'is-out' => $isOut])>
                            <span>
                                <strong>{{ $item->item_name }}</strong>
                                <small>
                                    Reorder level:
                                    {{ DashboardService::quantity($item->reorder_level) }} {{ $item->baseUnit->abbreviation }}
                                </small>
                            </span>
                            <span class="jlc-badge">
                                @if ($isOut)
                                    Out of stock
                                @else
                                    {{ DashboardService::quantity($item->current_stock) }} {{ $item->baseUnit->abbreviation }} left
                                @endif
                            </span>
                        </li>
                    @empty
                        <li><span>{{ $loadError ? 'Stock data unavailable.' : 'All items are sufficiently stocked.' }}</span></li>
                    @endforelse
                </ul>
                <x-dashboard.pager :paginator="$lowStock" />
            </section>
        </div>

        {{-- Daily Sales Log --}}
        <section class="jlc-sales-log">
            <h2>Daily Sales Log</h2>
            <div class="jlc-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Order</th>
                            <th>Items</th>
                            <th>Payment</th>
                            <th>Discount</th>
                            <th class="jlc-num">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($salesLog as $order)
                            @php $refunded = (float) $order->payment->refunds->sum('refund_amount'); @endphp
                            <tr>
                                <td>{{ str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td>
                                    @php
                                        $type = ['dine_in' => 'Dine In', 'take_out' => 'Take Out'][$order->order_type] ?? null;
                                        $services = $order->orderDetails
                                            ->map(fn ($detail) => $detail->sellableItem->item_type === 'laundry' ? 'Laundry' : 'Café')
                                            ->unique()->sort()->implode(' + ');
                                    @endphp
                                    {{ collect([$type, $services])->filter()->implode(' · ') }}
                                </td>
                                <td>
                                    {{ $order->orderDetails
                                        ->map(fn ($detail) => DashboardService::quantity($detail->quantity) . '× ' . $detail->sellableItem->item_name)
                                        ->implode(', ') }}
                                </td>
                                <td class="jlc-pay-{{ $order->payment->payment_method }}">
                                    {{ ['cash' => 'Cash', 'gcash' => 'GCash', 'maya' => 'Maya', 'bank_transfer' => 'Bank Transfer'][$order->payment->payment_method] }}
                                </td>
                                <td @class(['jlc-discount' => $order->discount_amount > 0])>
                                    @if ($order->discount_amount > 0)
                                        {{ $order->discount?->discount_name ?? 'Discount' }}
                                        (&#8369; {{ number_format($order->discount_amount, 2) }})
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                                <td class="jlc-num">
                                    &#8369; {{ number_format($order->total_amount, 2) }}
                                    @if ($refunded > 0)
                                        <small class="jlc-refund">Refunded &#8369; {{ number_format($refunded, 2) }}</small>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="jlc-empty">No transactions yet today.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-dashboard.pager :paginator="$salesLog">
                <span class="jlc-pages">
                    @foreach ($salesLog->linkCollection()->slice(1, -1) as $link)
                        @if ($link['url'])
                            <a href="{{ $link['url'] }}" @class(['is-current' => $link['active']])>{{ $link['label'] }}</a>
                        @else
                            <span>&hellip;</span>
                        @endif
                    @endforeach
                </span>
            </x-dashboard.pager>
        </section>
    </div>

    @push('alerts')
        @foreach (['success' => 'Success', 'error' => 'Error', 'warning' => 'Warning', 'info' => 'Notice'] as $type => $title)
            @if (session($type))
                <x-alert :type="$type" :title="$title" :message="session($type)" />
            @endif
        @endforeach

        @if ($loadError)
            <x-alert type="error" title="Unable to load dashboard"
                message="Check that the database tables are migrated and up to date, then refresh." :timeout="0" />
        @else
            @if ($outOfStock > 0)
                <x-alert type="error" title="Out of stock" :timeout="0"
                    :message="$outOfStock . ' ' . Str::plural('item', $outOfStock) . ' out of stock. Please restock.'" />
            @endif

            @if ($lowStock->total() > $outOfStock)
                <x-alert type="warning" title="Low stock"
                    :message="($lowStock->total() - $outOfStock) . ' ' . Str::plural('item', $lowStock->total() - $outOfStock) . ' running low.'" />
            @endif
        @endif
    @endpush
</x-app-layout>
