@php
    use App\Services\DashboardService;
    use App\Services\LaundryOrderService;

    $methods = [
        'cash' => ['label' => 'Cash', 'class' => 'is-cash'],
        'gcash' => ['label' => 'GCash', 'class' => 'is-gcash'],
        'maya' => ['label' => 'Maya', 'class' => 'is-maya'],
    ];

    $tabCounts = [
        'active' => $summary['active_count'] ?? 0,
        'ready' => $summary['ready'] ?? 0,
        'unpaid' => $summary['unpaid_count'] ?? 0,
    ];
@endphp

<x-app-layout>
    <div class="jlc-modern-dash" x-data="laundryPage()">

        {{-- Top Bar --}}
        <header class="jlc-dash-top">
            <div>
                <h1>Laundry Operations</h1>
                <p>Track drop-off loads, collect Pay Later payments, and release ready orders.</p>
            </div>

            <div class="jlc-dash-actions">
                <a href="{{ route('pos.index', ['tab' => 'laundry']) }}" class="jlc-btn-primary">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
                    New Laundry Order
                </a>
            </div>
        </header>

        {{-- Inline Status Banners --}}
        @if (session('success'))
            <div class="jlc-banner is-success" role="status">
                <div class="jlc-banner-body">
                    <strong>Updated</strong>
                    <p>{{ session('success') }}</p>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="jlc-banner is-error" role="alert">
                <div class="jlc-banner-body">
                    <strong>Action not completed</strong>
                    <p>{{ $errors->first() }}</p>
                </div>
            </div>
        @endif

        {{-- Clickable KPI Strip --}}
        <section class="jlc-kpi-grid is-four" aria-label="Laundry Queue Summary">
            <a href="{{ route('laundry.index', ['view' => 'unpaid', 'search' => $filters['search']]) }}"
                @class(['jlc-kpi-link', 'is-active-kpi' => $filters['view'] === 'unpaid'])>
                <article class="jlc-kpi-card is-amber">
                    <div class="jlc-kpi-head">
                        <div>
                            <span class="jlc-kpi-label">Unpaid Orders</span>
                            <p class="jlc-kpi-sub">Pay Later, not yet paid</p>
                        </div>
                        <span class="jlc-kpi-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M12 8v4l3 3M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20z" /></svg>
                        </span>
                    </div>
                    <div class="jlc-kpi-value">{{ $summary['unpaid_count'] }}</div>
                </article>
            </a>

            <a href="{{ route('laundry.index', ['view' => 'unpaid', 'search' => $filters['search']]) }}"
                @class(['jlc-kpi-link', 'is-active-kpi' => $filters['view'] === 'unpaid'])>
                <article class="jlc-kpi-card is-rose">
                    <div class="jlc-kpi-head">
                        <div>
                            <span class="jlc-kpi-label">To Collect</span>
                            <p class="jlc-kpi-sub">Unpaid Pay Later balance</p>
                        </div>
                        <span class="jlc-kpi-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M7 21V3h6a5 5 0 0 1 0 10H7M4 7h16M4 10h16" /></svg>
                        </span>
                    </div>
                    <div class="jlc-kpi-value">&#8369; {{ number_format($summary['unpaid_total'], 2) }}</div>
                </article>
            </a>

            <a href="{{ route('laundry.index', ['view' => 'active', 'search' => $filters['search']]) }}"
                @class(['jlc-kpi-link', 'is-active-kpi' => $filters['view'] === 'active'])>
                <article class="jlc-kpi-card is-blue">
                    <div class="jlc-kpi-head">
                        <div>
                            <span class="jlc-kpi-label">In Progress</span>
                            <p class="jlc-kpi-sub">Currently being processed</p>
                        </div>
                        <span class="jlc-kpi-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M3 6h18v14H3zM12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8z" /></svg>
                        </span>
                    </div>
                    <div class="jlc-kpi-value">{{ $summary['in_progress'] }}</div>
                </article>
            </a>

            <a href="{{ route('laundry.index', ['view' => 'ready', 'search' => $filters['search']]) }}"
                @class(['jlc-kpi-link', 'is-active-kpi' => $filters['view'] === 'ready'])>
                <article class="jlc-kpi-card is-emerald">
                    <div class="jlc-kpi-head">
                        <div>
                            <span class="jlc-kpi-label">Ready for Pickup</span>
                            <p class="jlc-kpi-sub">Waiting for customer claim</p>
                        </div>
                        <span class="jlc-kpi-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5" /></svg>
                        </span>
                    </div>
                    <div class="jlc-kpi-value">{{ $summary['ready'] }}</div>
                </article>
            </a>
        </section>

        {{-- Search & 1-Click View Tabs --}}
        <section class="jlc-modern-card jlc-laundry-toolbar-card">
            <div class="jlc-laundry-toolbar">
                <nav class="jlc-view-tabs" aria-label="Laundry queue views">
                    @foreach ($views as $value => $label)
                        <a href="{{ route('laundry.index', array_filter(['view' => $value, 'search' => $filters['search']])) }}"
                            @class(['jlc-view-tab', 'is-active' => $filters['view'] === $value])>
                            <span>{{ $label }}</span>
                            @if (isset($tabCounts[$value]))
                                <span class="jlc-tab-count">{{ $tabCounts[$value] }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>

                <form method="GET" action="{{ route('laundry.index') }}" class="jlc-laundry-search-form">
                    <input type="hidden" name="view" value="{{ $filters['view'] }}">
                    <label class="jlc-pos-search-wrap">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4" /></svg>
                        <input type="search" name="search" value="{{ $filters['search'] }}"
                            placeholder="Name, tag or order" aria-label="Search laundry orders">
                    </label>
                    <button type="submit" class="jlc-btn-primary">Search</button>
                    @if ($filters['search'] !== '')
                        <a href="{{ route('laundry.index', ['view' => $filters['view']]) }}" class="jlc-btn-secondary">Clear</a>
                    @endif
                </form>
            </div>
        </section>

        {{-- Laundry Orders Table --}}
        <section class="jlc-modern-card jlc-log-card">
            <header class="jlc-card-head">
                <div>
                    <div class="jlc-head-title-row">
                        <h2>{{ $views[$filters['view']] ?? 'Active' }} Laundry Orders</h2>
                        <span class="jlc-pill is-neutral">{{ $orders->total() }} {{ Str::plural('order', $orders->total()) }}</span>
                    </div>
                    <p>Click an order number to see its details or cancel it. Drop-off orders can only be claimed after payment is collected.</p>
                </div>
            </header>

            <div class="jlc-table-scroll">
                <table class="jlc-modern-table jlc-laundry-list">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer &amp; Tag</th>
                            <th>Services &amp; Weight</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th class="is-right">Total</th>
                            <th class="is-right">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($orders as $laundry)
                            @php
                                $order = $laundry->order;
                                $number = str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT);
                                $cancelled = $order->order_status === 'cancelled';
                                $paid = LaundryOrderService::isPaid($order);
                                $unpaid = LaundryOrderService::isUnpaid($order);
                                $next = $cancelled ? null : LaundryOrderService::next($laundry);
                                $status = $laundry->laundry_status;
                                $canCancel = ! $cancelled && $status !== 'claimed' && ($unpaid || auth()->user()->isOwner());

                                $statusClass = match ($status) {
                                    'claimed' => 'is-success',
                                    'ready_for_pickup' => 'is-sky',
                                    'cancelled' => 'is-danger',
                                    default => 'is-warning',
                                };

                                $methodKey = $order->payment?->payment_method;
                                $method = $methodKey ? ($methods[$methodKey] ?? ['label' => ucfirst($methodKey), 'class' => 'is-neutral']) : null;

                                $serviceSummary = $order->orderDetails
                                    ->map(fn ($d) => DashboardService::quantity($d->quantity) . '× ' . LaundryOrderService::shortServiceName($d->sellableItem?->item_name ?? 'Service'))
                                    ->implode(', ');

                                $detailPayload = [
                                    'number' => $number,
                                    'customer' => $laundry->customer_name,
                                    'tag' => $laundry->basket_tag,
                                    'mode' => $laundry->service_mode === 'self_service' ? 'Self Service' : 'Drop Off',
                                    'weight' => $laundry->load_weight ? DashboardService::quantity($laundry->load_weight) . ' kg' : null,
                                    'loads' => $laundry->total_loads,
                                    'pieces' => $laundry->total_pieces,
                                    'status' => LaundryOrderService::label($status),
                                    'status_class' => $statusClass,
                                    'notes' => $laundry->special_instructions,
                                    'created_at' => $order->order_datetime?->format('M j, Y g:i A'),
                                    'created_by' => $order->processedBy?->name ?? 'System',
                                    'subtotal' => number_format((float) $order->subtotal, 2),
                                    'discount_name' => $order->discount_name ?? $order->discount?->discount_name,
                                    'discount_amount' => number_format((float) $order->discount_amount, 2),
                                    'has_discount' => (float) $order->discount_amount > 0,
                                    'total' => number_format((float) $order->total_amount, 2),
                                    'payment_label' => $cancelled
                                        ? 'Cancelled'
                                        : ($unpaid
                                            ? 'Unpaid'
                                            : (($method['label'] ?? 'Paid')
                                                . ($order->payment?->reference_number ? ' (Ref: ' . $order->payment->reference_number . ')' : ''))),
                                    'payment_date' => $order->payment?->payment_date?->format('M j, Y g:i A'),
                                    'verified_by' => $order->payment?->verifiedBy?->name,
                                    'cancel_modal' => $canCancel ? 'cancel-' . $laundry->laundry_order_id : null,
                                    'lines' => $order->orderDetails->map(fn ($d) => [
                                        'name' => LaundryOrderService::shortServiceName($d->sellableItem?->item_name ?? 'Service'),
                                        'qty' => DashboardService::quantity($d->quantity),
                                        'unit' => number_format((float) $d->unit_price, 2),
                                        'total' => number_format((float) $d->line_total, 2),
                                    ])->values()->all(),
                                    'history' => $laundry->statusHistories
                                        ->sortBy('changed_at')
                                        ->map(fn ($h) => [
                                            'status' => LaundryOrderService::label($h->new_status),
                                            'at' => $h->changed_at?->format('M j, g:i A'),
                                            'by' => $h->changedBy?->name ?? 'System',
                                            'remarks' => $h->remarks,
                                        ])->values()->all(),
                                ];
                            @endphp

                            <tr>
                                <td class="whitespace-nowrap">
                                    <button type="button" class="jlc-order-id-btn" title="View order details"
                                        aria-label="View details of order #{{ $number }}"
                                        x-on:click="openDetails(@js($detailPayload))">
                                        #{{ $number }}
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" /></svg>
                                    </button>
                                    <small class="jlc-sub-meta"><span>{{ $order->order_datetime?->format('M j,') }}</span> <span>{{ $order->order_datetime?->format('g:i A') }}</span></small>
                                </td>

                                <td>
                                    <div class="jlc-customer-cell">
                                        <strong>{{ $laundry->customer_name }}</strong>
                                        <div class="jlc-tag-row">
                                            @if ($laundry->basket_tag)
                                                <span class="jlc-pill is-neutral">{{ $laundry->basket_tag }}</span>
                                            @endif
                                            <span @class(['jlc-pill', 'is-sky' => $laundry->service_mode === 'drop_off', 'is-warm' => $laundry->service_mode === 'self_service'])>
                                                {{ $laundry->service_mode === 'self_service' ? 'Self Service' : 'Drop Off' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="jlc-items-cell">
                                    <div>
                                        @if ($laundry->load_weight)
                                            <strong class="jlc-weight-pill">{{ DashboardService::quantity($laundry->load_weight) }} kg</strong>
                                        @endif
                                        <span>{{ $serviceSummary ?: '—' }}</span>
                                    </div>
                                    @if ($laundry->special_instructions)
                                        <small class="jlc-cart-note">Note: {{ $laundry->special_instructions }}</small>
                                    @endif
                                </td>

                                <td>
                                    <span class="jlc-pill {{ $statusClass }}">
                                        {{ LaundryOrderService::label($status) }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap">
                                    @if ($cancelled)
                                        <span class="jlc-pill is-danger">Cancelled</span>
                                    @elseif ($unpaid)
                                        <span class="jlc-pill is-danger">Unpaid</span>
                                    @elseif ($paid && $method)
                                        <span class="jlc-pill {{ $method['class'] }}">Paid &middot; {{ $method['label'] }}</span>
                                    @else
                                        <span class="jlc-pill is-warning">{{ ucfirst($order->payment?->payment_status ?? 'Pending') }}</span>
                                    @endif
                                </td>

                                <td class="is-right jlc-tabular">
                                    <strong class="jlc-total-val">&#8369; {{ number_format((float) $order->total_amount, 2) }}</strong>
                                </td>

                                <td class="is-right whitespace-nowrap">
                                    <div class="jlc-row-btn-group">
                                        @if (! $unpaid && ! $next)
                                            <span class="jlc-muted-dash">{!! $cancelled ? '&mdash;' : 'Done' !!}</span>
                                        @else
                                            @if ($unpaid)
                                                <button type="button" class="jlc-row-action is-primary"
                                                    x-on:click="openPayment(@js([
                                                        'action' => route('laundry.pay', $order),
                                                        'number' => $number,
                                                        'customer' => $laundry->customer_name,
                                                        'tag' => $laundry->basket_tag,
                                                        'total' => (string) $order->total_amount,
                                                    ]))">
                                                    Collect Payment
                                                </button>
                                            @endif

                                            @if ($next === 'claimed' && ! $paid && $laundry->service_mode === 'self_service')
                                                {{-- Self service: paying closes the order --}}
                                            @elseif ($next === 'claimed' && ! $paid)
                                                <button type="button" class="jlc-row-action" disabled
                                                    title="Collect payment before marking as claimed">
                                                    Mark as Claimed
                                                </button>
                                            @elseif ($next === 'claimed')
                                                <button type="button" class="jlc-row-action"
                                                    x-on:click="$dispatch('open-modal', 'claim-{{ $laundry->laundry_order_id }}')">
                                                    Mark as Claimed
                                                </button>

                                                <x-modal :name="'claim-' . $laundry->laundry_order_id" maxWidth="sm">
                                                    <form method="POST" action="{{ route('laundry.status', $laundry) }}"
                                                        class="whitespace-normal p-6 text-left"
                                                        x-data="{ busy: false }" x-on:submit="busy = true">
                                                        @csrf
                                                        @method('PATCH')

                                                        <input type="hidden" name="from" value="{{ $status }}">

                                                        <h2 class="text-lg font-semibold text-gray-900">Mark order as claimed?</h2>

                                                        <p class="mt-2 text-sm font-normal text-gray-600">
                                                            <strong>Order #{{ $number }}</strong>
                                                            @if ($laundry->basket_tag) &middot; Basket Tag {{ $laundry->basket_tag }} @endif
                                                            will be released to <strong>{{ $laundry->customer_name }}</strong>.
                                                            The basket tag will be freed for reuse.
                                                        </p>

                                                        <div class="mt-6 flex justify-end gap-3">
                                                            <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
                                                            <button type="submit" class="jlc-btn-primary" :disabled="busy"
                                                                x-text="busy ? 'Updating…' : 'Confirm Claimed'"></button>
                                                        </div>
                                                    </form>
                                                </x-modal>
                                            @elseif ($next)
                                                <form method="POST" action="{{ route('laundry.status', $laundry) }}"
                                                    x-data="{ busy: false }" x-on:submit="busy = true">
                                                    @csrf
                                                    @method('PATCH')

                                                    <input type="hidden" name="from" value="{{ $status }}">

                                                    <button type="submit" class="jlc-row-action" :disabled="busy"
                                                        x-text="busy ? 'Updating…' : 'Mark as {{ LaundryOrderService::label($next) }}'">
                                                        Mark as {{ LaundryOrderService::label($next) }}
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($canCancel)
                                                {{-- Opened by Cancel Order in the details window --}}
                                                <x-modal :name="'cancel-' . $laundry->laundry_order_id" maxWidth="sm">
                                                    <form method="POST" action="{{ route('laundry.cancel', $laundry) }}"
                                                        class="whitespace-normal p-6 text-left"
                                                        x-data="{ busy: false }" x-on:submit="busy = true">
                                                        @csrf
                                                        @method('PATCH')

                                                        <h2 class="text-lg font-semibold text-gray-900">Cancel Order #{{ $number }}?</h2>

                                                        <p class="mt-2 text-sm font-normal text-gray-600">
                                                            @if ($unpaid)
                                                                This unpaid Pay Later order for <strong>{{ $laundry->customer_name }}</strong> will be voided and its basket tag freed.
                                                            @else
                                                                This paid order for <strong>{{ $laundry->customer_name }}</strong> will be cancelled and removed from active revenue.
                                                            @endif
                                                        </p>

                                                        <div class="mt-4">
                                                            <label class="block text-xs font-semibold text-slate-600 mb-1">Reason (Optional)</label>
                                                            <input type="text" name="reason" maxlength="250" placeholder="e.g. Wrong service or customer backed out" class="jlc-control">
                                                        </div>

                                                        @if ($paid)
                                                            <label class="mt-3 flex items-center gap-2 text-sm text-slate-700">
                                                                <input type="checkbox" name="restore_stock" value="1" class="rounded border-slate-300">
                                                                <span>Restore unused deducted stock back to inventory</span>
                                                            </label>
                                                        @endif

                                                        <div class="mt-6 flex justify-end gap-3">
                                                            <x-secondary-button x-on:click="$dispatch('close')">Keep Order</x-secondary-button>
                                                            <button type="submit" class="jlc-btn-danger" :disabled="busy"
                                                                x-text="busy ? 'Cancelling…' : 'Confirm Cancel'"></button>
                                                        </div>
                                                    </form>
                                                </x-modal>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="jlc-empty-state is-compact">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18v14H3zM12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8z" /></svg>
                                        <p>No laundry orders found in this view.</p>
                                        @if ($filters['search'] !== '' || $filters['view'] !== 'all')
                                            <a href="{{ route('laundry.index', ['view' => 'all']) }}" class="jlc-text-link">View all orders &rarr;</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="jlc-card-foot">
                <x-dashboard.pager :paginator="$orders">
                    <span class="jlc-pages">
                        @foreach ($orders->onEachSide(1)->linkCollection()->slice(1, -1) as $link)
                            @if ($link['url'])
                                <a href="{{ $link['url'] }}" @class(['is-current' => $link['active']])>{{ $link['label'] }}</a>
                            @else
                                <span>&hellip;</span>
                            @endif
                        @endforeach
                    </span>
                </x-dashboard.pager>
            </div>
        </section>

        {{-- Collect Payment Popup --}}
        <x-modal name="collect-payment" maxWidth="sm">
            <form method="POST" :action="order ? order.action : ''" class="jlc-collect-modal"
                x-on:submit="submitting = true">
                @csrf

                <input type="hidden" name="payment_method" :value="method">

                <header class="jlc-modal-head">
                    <div>
                        <h2>Collect Payment</h2>
                        <p x-text="order ? 'Order #' + order.number + ' · ' + order.customer + (order.tag ? ' · ' + order.tag : '') : ''"></p>
                    </div>
                    <button type="button" class="jlc-cart-close-btn" aria-label="Close" x-on:click="$dispatch('close')">&times;</button>
                </header>

                <div class="jlc-modal-body">
                    <div class="jlc-collect-total">
                        <span>Amount Due</span>
                        <strong class="jlc-tabular" x-text="peso(totalCents)"></strong>
                    </div>

                    <div class="jlc-seg-toggle is-full">
                        <button type="button" :class="{ 'is-active': method === 'cash' }"
                            x-on:click="setMethod('cash')">Cash</button>
                        <button type="button" :class="{ 'is-active': method === 'gcash' }"
                            x-on:click="setMethod('gcash')">GCash</button>
                    </div>

                    <div class="jlc-pay-box" x-show="method === 'cash'">
                        <label class="jlc-field">
                            <span>Amount Received</span>
                            <input type="number" name="amount_received" min="0" step="0.01" inputmode="decimal"
                                placeholder="0.00" x-model="received" :disabled="method !== 'cash'">
                        </label>

                        <div class="jlc-quick-cash">
                            <button type="button" x-on:click="exactTender()">Exact</button>
                            <button type="button" x-on:click="quickTender(100)">&#8369;100</button>
                            <button type="button" x-on:click="quickTender(200)">&#8369;200</button>
                            <button type="button" x-on:click="quickTender(500)">&#8369;500</button>
                            <button type="button" x-on:click="quickTender(1000)">&#8369;1,000</button>
                        </div>

                        <div class="jlc-change-row" :class="{ 'is-short': cashShortCents > 0, 'is-ready': cashShortCents === 0 && received !== '' }">
                            <span x-text="cashShortCents > 0 ? 'Short by' : 'Change'"></span>
                            <strong class="jlc-tabular" x-text="cashShortCents > 0 ? peso(cashShortCents) : peso(changeCents)"></strong>
                        </div>
                    </div>

                    <div class="jlc-pay-box" x-show="method === 'gcash'" x-cloak>
                        <label class="jlc-field">
                            <span>GCash Reference Number (last 4 digits)</span>
                            <input type="text" name="gcash_reference" inputmode="numeric" maxlength="4"
                                autocomplete="off" placeholder="0000" x-model="reference"
                                x-on:input="cleanReference()" :disabled="method !== 'gcash'">
                        </label>

                        <label class="jlc-confirm-check">
                            <input type="checkbox" name="gcash_confirmed" value="1" x-model="confirmed"
                                :disabled="method !== 'gcash'">
                            <span>I confirmed that the GCash payment was received.</span>
                        </label>
                    </div>
                </div>

                <footer class="jlc-modal-foot">
                    <button type="button" class="jlc-btn-secondary" x-on:click="$dispatch('close')">Cancel</button>
                    <button type="submit" class="jlc-btn-primary" :disabled="!canSubmit"
                        x-text="submitting ? 'Processing…' : 'Confirm Payment'"></button>
                </footer>
            </form>
        </x-modal>

        {{-- Order Details & Status Timeline Modal --}}
        <x-modal name="laundry-details" maxWidth="md">
            <div class="jlc-collect-modal" x-show="detailOrder">
                <template x-if="detailOrder">
                    <div>
                        <header class="jlc-modal-head">
                            <div>
                                <div class="jlc-head-title-row">
                                    <h2 x-text="'Order #' + detailOrder.number"></h2>
                                    <span class="jlc-pill" :class="detailOrder.status_class" x-text="detailOrder.status"></span>
                                </div>
                                <p x-text="detailOrder.customer + ' · ' + detailOrder.mode + (detailOrder.tag ? ' · ' + detailOrder.tag : '')"></p>
                            </div>
                            <button type="button" class="jlc-cart-close-btn" aria-label="Close" x-on:click="$dispatch('close')">&times;</button>
                        </header>

                        <div class="jlc-modal-body">
                            {{-- Metadata Grid --}}
                            <div class="jlc-detail-meta">
                                <div>
                                    <span>Created</span>
                                    <strong x-text="detailOrder.created_at || '—'"></strong>
                                    <small x-text="'by ' + detailOrder.created_by"></small>
                                </div>
                                <div>
                                    <span>Weight &amp; Count</span>
                                    <strong x-text="detailOrder.weight || '—'"></strong>
                                    <small x-text="(detailOrder.loads || 0) + ' loads · ' + (detailOrder.pieces || 0) + ' pcs'"></small>
                                </div>
                                <div>
                                    <span>Payment</span>
                                    <strong x-text="detailOrder.payment_label"></strong>
                                    <small x-show="detailOrder.payment_date" x-text="(detailOrder.payment_date || '') + (detailOrder.verified_by ? ' · ' + detailOrder.verified_by : '')"></small>
                                </div>
                            </div>

                            <div class="jlc-detail-note" x-show="detailOrder.notes">
                                <strong>Special Instructions:</strong>
                                <span x-text="detailOrder.notes"></span>
                            </div>

                            {{-- Itemized Lines --}}
                            <div class="jlc-detail-section">
                                <h3>Services &amp; Add-Ons</h3>
                                <table class="jlc-modern-table is-compact">
                                    <thead>
                                        <tr>
                                            <th>Service</th>
                                            <th class="is-right">Qty</th>
                                            <th class="is-right">Price</th>
                                            <th class="is-right">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="(line, idx) in detailOrder.lines" :key="idx">
                                            <tr>
                                                <td x-text="line.name"></td>
                                                <td class="is-right jlc-tabular" x-text="line.qty"></td>
                                                <td class="is-right jlc-tabular" x-text="'₱ ' + line.unit"></td>
                                                <td class="is-right jlc-tabular"><strong x-text="'₱ ' + line.total"></strong></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>

                                <div class="jlc-detail-totals">
                                    <div>
                                        <span>Subtotal</span>
                                        <span class="jlc-tabular" x-text="'₱ ' + detailOrder.subtotal"></span>
                                    </div>
                                    <div class="is-discount" x-show="detailOrder.has_discount">
                                        <span x-text="detailOrder.discount_name || 'Discount'"></span>
                                        <span class="jlc-tabular" x-text="'-₱ ' + detailOrder.discount_amount"></span>
                                    </div>
                                    <div class="is-grand">
                                        <span>Total</span>
                                        <strong class="jlc-tabular" x-text="'₱ ' + detailOrder.total"></strong>
                                    </div>
                                </div>
                            </div>

                            {{-- Status Timeline --}}
                            <div class="jlc-detail-section" x-show="detailOrder.history && detailOrder.history.length">
                                <h3>Status History</h3>
                                <ul class="jlc-timeline">
                                    <template x-for="(step, idx) in detailOrder.history" :key="idx">
                                        <li>
                                            <span class="jlc-timeline-dot" aria-hidden="true"></span>
                                            <div class="jlc-timeline-content">
                                                <div>
                                                    <strong x-text="step.status"></strong>
                                                    <small x-text="step.at || ''"></small>
                                                </div>
                                                <p x-text="(step.by || 'System') + (step.remarks ? ' · ' + step.remarks : '')"></p>
                                            </div>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </div>

                        <footer class="jlc-modal-foot">
                            <button type="button" class="jlc-btn-danger jlc-foot-start" x-show="detailOrder.cancel_modal"
                                x-on:click="const target = detailOrder.cancel_modal; $dispatch('close'); $nextTick(() => $dispatch('open-modal', target))">Cancel Order</button>
                            <button type="button" class="jlc-btn-secondary" x-on:click="$dispatch('close')">Close</button>
                        </footer>
                    </div>
                </template>
            </div>
        </x-modal>
    </div>
</x-app-layout>
