@php
    use App\Services\DashboardService;
    use App\Services\FinanceService;

    $methods = [
        'cash' => ['label' => 'Cash', 'class' => 'is-cash', 'color' => '#2563eb'],
        'gcash' => ['label' => 'GCash', 'class' => 'is-gcash', 'color' => '#059669'],
        'maya' => ['label' => 'Maya', 'class' => 'is-maya', 'color' => '#16a34a'],
    ];

    $digitalTotal = (float) ($summary['gcash'] ?? 0) + (float) ($summary['maya'] ?? 0) + (float) ($summary['bank_transfer'] ?? 0);
    $mayaAmount = (float) ($summary['maya'] ?? 0);
    $netRevenue = (float) ($summary['revenue'] ?? 0);
    $discountsTotal = (float) ($summary['discounts'] ?? 0);
    $netCashFlow = $netRevenue - (float) $expenseTotal;
    $orderCount = (int) ($summary['order_count'] ?? 0);
    $refundsTotal = (float) ($summary['refunds_total'] ?? 0);

    $maxCompare = max($netRevenue, (float) $expenseTotal, $discountsTotal, 1.0);
    $revWidth = round(max(0.0, min(100.0, ($netRevenue / $maxCompare) * 100)), 1);
    $expWidth = round(max(0.0, min(100.0, ((float) $expenseTotal / $maxCompare) * 100)), 1);
    $discWidth = round(max(0.0, min(100.0, ($discountsTotal / $maxCompare) * 100)), 1);
    $marginPct = $netRevenue > 0 ? round(($netCashFlow / $netRevenue) * 100, 1) : null;

    $paymentMix = collect([
        [
            'key' => 'cash',
            'label' => 'Cash',
            'hint' => 'Physical cash payments',
            'color' => '#2563eb',
            'amount' => max(0.0, (float) ($summary['cash'] ?? 0)),
        ],
        [
            'key' => 'digital',
            'label' => 'Digital',
            'hint' => 'GCash, Maya & e-wallets',
            'color' => '#059669',
            'amount' => max(0.0, $digitalTotal),
        ],
    ]);
    $paymentMixTotal = (float) $paymentMix->sum('amount');
    $paymentMix = $paymentMix->map(function ($item) use ($paymentMixTotal) {
        $item['percent'] = $paymentMixTotal > 0 ? round(($item['amount'] / $paymentMixTotal) * 100, 1) : 0.0;
        return $item;
    })->values();

    $digitalMeta = $mayaAmount > 0
        ? 'GCash ₱ ' . number_format($summary['gcash'], 2) . ' · Maya ₱ ' . number_format($mayaAmount, 2)
        : 'GCash, Maya & e-wallets';

    $revenueMeta = $orderCount . ' ' . Str::plural('paid order', $orderCount)
        . ($refundsTotal > 0 ? ' · Net of ₱ ' . number_format($refundsTotal, 2) . ' refunded' : '');

    $activeChips = collect([
        isset($filters['year']) ? 'Year: ' . $filters['year'] : null,
        isset($filters['month']) ? 'Month: ' . \Carbon\Carbon::create(2000, (int) $filters['month'], 1)->format('F') : null,
        isset($filters['status']) ? 'Status: ' . ($statuses[$filters['status']] ?? $filters['status']) : null,
        isset($filters['from']) ? 'From: ' . $filters['from'] : null,
        isset($filters['to']) ? 'To: ' . $filters['to'] : null,
    ])->filter()->values();
@endphp

<x-app-layout>
    <div class="jlc-modern-dash"
        x-data="{
            tab: 'all',
            init() {
                this.syncFromHash();
                window.addEventListener('hashchange', () => this.syncFromHash());
            },
            syncFromHash() {
                const h = window.location.hash;
                if (h === '#expenses-report') this.tab = 'expenses';
                else if (h === '#discount-log') this.tab = 'discounts';
                else if (h === '#sales-log') this.tab = 'sales';
            },
            setTab(next, hash = '') {
                this.tab = next;
                if (window.history && window.history.replaceState) {
                    const url = new URL(window.location.href);
                    url.hash = hash;
                    window.history.replaceState(null, '', url);
                }
            }
        }">

        {{-- Page Header --}}
        <header class="jlc-dash-top">
            <div>
                <h1>Finance Report</h1>
                <p>Review verified sales, payment breakdowns, discounts, and operating expenses.</p>
            </div>

            <div class="jlc-dash-actions">
                <a href="{{ route('dashboard') }}" class="jlc-btn-secondary">Back to Dashboard</a>
                <a href="{{ route('finance.print', $filters) }}" target="_blank" rel="noopener" class="jlc-btn-primary">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z" /></svg>
                    Download PDF
                </a>
            </div>
        </header>

        {{-- Inline Feedback Banners --}}
        @if ($errors->any())
            <div class="jlc-banner is-error" role="alert">
                <div class="jlc-banner-body">
                    <strong>Check your filter selection</strong>
                    <p>{{ $errors->first() }}</p>
                </div>
                <a href="{{ route('finance.index') }}" class="jlc-banner-link">Reset Filters</a>
            </div>
        @elseif ($filters && $expenses->total() === 0 && $sales->total() === 0 && $discountLog->total() === 0)
            <div class="jlc-banner is-info" role="status">
                <div class="jlc-banner-body">
                    <strong>No matching financial records</strong>
                    <p>Nothing matched your active filters. Try widening the date range or resetting filters.</p>
                </div>
                <a href="{{ route('finance.index') }}" class="jlc-banner-link">Clear Filters</a>
            </div>
        @endif

        {{-- KPI Summary Strip --}}
        <section class="jlc-kpi-grid is-six" aria-label="Financial Summary">
            <x-dashboard.stat-card
                tone="hero"
                icon="peso"
                title="Total Revenue"
                subtitle="Net verified sales"
                :amount="$summary['revenue']"
                :meta="$revenueMeta" />

            <x-dashboard.stat-card
                tone="rose"
                icon="expense"
                title="Total Expenses"
                subtitle="Expenses & received stock"
                :amount="$expenseTotal"
                :meta="$expenses->total() . ' ' . Str::plural('entry', $expenses->total())" />

            <x-dashboard.stat-card
                :tone="$netCashFlow >= 0 ? 'emerald' : 'rose'"
                icon="trend"
                title="Net Cash Flow"
                subtitle="Revenue minus expenses"
                :amount="$netCashFlow"
                :meta="$netCashFlow >= 0 ? 'Net surplus for period' : 'Net deficit for period'" />

            <x-dashboard.stat-card
                tone="blue"
                icon="cash"
                title="Cash Sales"
                subtitle="Paid via cash"
                :amount="$summary['cash']"
                meta="After cash refunds" />

            <x-dashboard.stat-card
                tone="emerald"
                icon="wallet"
                title="Digital Sales"
                subtitle="GCash, Maya & e-wallets"
                :amount="$digitalTotal"
                :meta="$digitalMeta" />

            <x-dashboard.stat-card
                tone="amber"
                icon="discount"
                title="Discounts Given"
                subtitle="Senior · PWD · Promos"
                :amount="$summary['discounts']"
                :meta="$discountLog->total() . ' discounted ' . Str::plural('order', $discountLog->total())" />
        </section>

        {{-- Filters Card --}}
        <section class="jlc-modern-card jlc-filter-card" aria-label="Report Filters">
            <form method="GET" action="{{ route('finance.index') }}" class="jlc-filter-form">
                <div class="jlc-filter-grid">
                    <label class="jlc-field">
                        <span>Year</span>
                        <select name="year" aria-label="Year">
                            <option value="">All Years</option>
                            @foreach ($years as $year)
                                <option value="{{ $year }}" @selected(($filters['year'] ?? '') == $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="jlc-field">
                        <span>Month</span>
                        <select name="month" aria-label="Month">
                            <option value="">All Months</option>
                            @foreach (range(1, 12) as $month)
                                <option value="{{ $month }}" @selected(($filters['month'] ?? '') == $month)>
                                    {{ \Carbon\Carbon::create(2000, $month, 1)->format('F') }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="jlc-field">
                        <span>Sales Status</span>
                        <select name="status" aria-label="Sales status">
                            <option value="">All Statuses</option>
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="jlc-field">
                        <span>From Date</span>
                        <input type="date" name="from" value="{{ request('from') }}">
                    </label>

                    <label class="jlc-field">
                        <span>To Date</span>
                        <input type="date" name="to" value="{{ request('to') }}">
                    </label>
                </div>

                <div class="jlc-filter-foot">
                    <div class="jlc-active-chips">
                        @if ($activeChips->isNotEmpty())
                            <span class="jlc-chips-label">Active:</span>
                            @foreach ($activeChips as $chip)
                                <span class="jlc-pill is-neutral">{{ $chip }}</span>
                            @endforeach
                        @else
                            <span class="jlc-chips-label">Showing all recorded dates and statuses</span>
                        @endif
                    </div>

                    <div class="jlc-filter-buttons">
                        @if ($activeChips->isNotEmpty() || request()->hasAny(['year', 'month', 'status', 'from', 'to']))
                            <a href="{{ route('finance.index') }}" class="jlc-btn-secondary">Reset</a>
                        @endif
                        <button type="submit" class="jlc-btn-primary">Apply Filters</button>
                    </div>
                </div>
            </form>
        </section>

        {{-- Visual Breakdown Row --}}
        <section class="jlc-fin-insights" aria-label="Financial Breakdown">
            <article class="jlc-modern-card">
                <header class="jlc-card-head">
                    <div>
                        <h2>Cash Flow Overview</h2>
                        <p>Revenue vs. operating expenses and discounts</p>
                    </div>
                    @if ($marginPct !== null)
                        <span @class(['jlc-pill', $netCashFlow >= 0 ? 'is-success' : 'is-danger'])>
                            {{ $marginPct >= 0 ? '+' : '' }}{{ $marginPct }}% margin
                        </span>
                    @endif
                </header>

                <div class="jlc-fin-body">
                    <div class="jlc-fin-metric-row">
                        <div class="jlc-fin-metric-head">
                            <span>Net Verified Revenue</span>
                            <strong>&#8369; {{ number_format($netRevenue, 2) }}</strong>
                        </div>
                        <div class="jlc-fin-track">
                            <div class="jlc-fin-fill is-navy" style="width: {{ $revWidth }}%"></div>
                        </div>
                    </div>

                    <div class="jlc-fin-metric-row">
                        <div class="jlc-fin-metric-head">
                            <span>Total Expenses &amp; Stock Purchases</span>
                            <strong>&#8369; {{ number_format((float) $expenseTotal, 2) }}</strong>
                        </div>
                        <div class="jlc-fin-track">
                            <div class="jlc-fin-fill is-rose" style="width: {{ $expWidth }}%"></div>
                        </div>
                    </div>

                    <div class="jlc-fin-metric-row">
                        <div class="jlc-fin-metric-head">
                            <span>Discounts Given</span>
                            <strong>&#8369; {{ number_format($discountsTotal, 2) }}</strong>
                        </div>
                        <div class="jlc-fin-track">
                            <div class="jlc-fin-fill is-amber" style="width: {{ $discWidth }}%"></div>
                        </div>
                    </div>

                    <div class="jlc-fin-net-foot">
                        <span>Net Cash Flow (Revenue &minus; Expenses)</span>
                        <strong @class([$netCashFlow >= 0 ? 'text-emerald-700' : 'text-rose-700'])>
                            {{ $netCashFlow < 0 ? '-' : '' }}&#8369; {{ number_format(abs($netCashFlow), 2) }}
                        </strong>
                    </div>
                </div>
            </article>

            <article class="jlc-modern-card">
                <header class="jlc-card-head">
                    <div>
                        <h2>Payment Method Mix</h2>
                        <p>Net collections by payment channel</p>
                    </div>
                    <span class="jlc-pill is-neutral">
                        Total: &#8369; {{ number_format($paymentMixTotal, 2) }}
                    </span>
                </header>

                <div class="jlc-fin-body">
                    <div class="jlc-fin-stacked-bar" aria-label="Payment channel proportions">
                        @if ($paymentMixTotal > 0)
                            @foreach ($paymentMix as $channel)
                                @if ($channel['amount'] > 0)
                                    <div
                                        class="jlc-fin-stacked-seg"
                                        style="width: {{ $channel['percent'] }}%; background: {{ $channel['color'] }};"
                                        title="{{ $channel['label'] }}: ₱ {{ number_format($channel['amount'], 2) }} ({{ $channel['percent'] }}%)">
                                    </div>
                                @endif
                            @endforeach
                        @endif
                    </div>

                    <div class="jlc-fin-pay-list">
                        @foreach ($paymentMix as $channel)
                            <div class="jlc-fin-pay-item">
                                <span class="jlc-fin-pay-name">
                                    <span class="jlc-fin-pay-dot" style="background: {{ $channel['color'] }}"></span>
                                    <span>
                                        <span class="block leading-tight">{{ $channel['label'] }}</span>
                                        <small class="block text-[11px] font-normal text-slate-500">{{ $channel['hint'] }}</small>
                                    </span>
                                </span>
                                <span class="jlc-fin-pay-val">
                                    <strong>&#8369; {{ number_format($channel['amount'], 2) }}</strong>
                                    <small>{{ $channel['percent'] }}%</small>
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </article>
        </section>

        {{-- Interactive Report Section Tabs --}}
        <div class="jlc-fin-tabs-bar">
            <div class="jlc-view-tabs" role="tablist" aria-label="Finance Report Sections">
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tab === 'all'"
                    :class="['jlc-view-tab', tab === 'all' ? 'is-active' : '']"
                    @click="setTab('all', '')">
                    All Sections
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tab === 'expenses'"
                    :class="['jlc-view-tab', tab === 'expenses' ? 'is-active' : '']"
                    @click="setTab('expenses', '#expenses-report')">
                    Expenses Report
                    <span class="jlc-tab-count">{{ $expenses->total() }}</span>
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tab === 'discounts'"
                    :class="['jlc-view-tab', tab === 'discounts' ? 'is-active' : '']"
                    @click="setTab('discounts', '#discount-log')">
                    Discount Log
                    <span class="jlc-tab-count">{{ $discountLog->total() }}</span>
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tab === 'sales'"
                    :class="['jlc-view-tab', tab === 'sales' ? 'is-active' : '']"
                    @click="setTab('sales', '#sales-log')">
                    Sales Log
                    <span class="jlc-tab-count">{{ $sales->total() }}</span>
                </button>
            </div>
        </div>

        {{-- Expenses Report --}}
        <section class="jlc-modern-card jlc-log-card" id="expenses-report" x-show="tab === 'all' || tab === 'expenses'">
            <header class="jlc-card-head">
                <div>
                    <div class="jlc-head-title-row">
                        <h2>Expenses Report</h2>
                        <span class="jlc-pill is-neutral">{{ $expenses->total() }} {{ Str::plural('entry', $expenses->total()) }}</span>
                    </div>
                    <p>Operating expenses and received inventory purchases</p>
                </div>
                <span class="jlc-pill is-danger">Total: &#8369; {{ number_format($expenseTotal, 2) }}</span>
            </header>

            <div class="jlc-table-scroll">
                <table class="jlc-modern-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Category</th>
                            <th>Source</th>
                            <th class="is-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($expenses as $entry)
                            <tr>
                                <td class="whitespace-nowrap">{{ \Carbon\Carbon::parse($entry->entry_date)->format('M j, Y') }}</td>
                                <td>
                                    <strong>{{ $entry->description ?? 'Purchase #' . str_pad((string) $entry->purchase_id, 4, '0', STR_PAD_LEFT) }}</strong>
                                </td>
                                <td><span class="jlc-pill is-neutral">{{ $entry->category }}</span></td>
                                <td>{{ $entry->source ?: '—' }}</td>
                                <td class="is-right jlc-tabular">
                                    <strong>&#8369; {{ number_format((float) $entry->amount, 2) }}</strong>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="jlc-empty-state">
                                        <p>No expenses found for the selected period.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="jlc-card-foot">
                <x-dashboard.pager :paginator="$expenses">
                    <span class="jlc-pages">
                        @foreach ($expenses->linkCollection()->slice(1, -1) as $link)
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

        {{-- Discount Log --}}
        <section class="jlc-modern-card jlc-log-card" id="discount-log" x-show="tab === 'all' || tab === 'discounts'">
            <header class="jlc-card-head">
                <div>
                    <div class="jlc-head-title-row">
                        <h2>Discount Log</h2>
                        <span class="jlc-pill is-neutral">{{ $discountLog->total() }} {{ Str::plural('record', $discountLog->total()) }}</span>
                    </div>
                    <p>Orders with Senior, PWD, or promotional discounts applied</p>
                </div>
            </header>

            <div class="jlc-table-scroll">
                <table class="jlc-modern-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Date</th>
                            <th>Discount</th>
                            <th>Applied By</th>
                            <th>Status</th>
                            <th class="is-right">Amount Off</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($discountLog as $order)
                            @php
                                $status = FinanceService::status($order);
                                $statusClass = match ($status) {
                                    'Completed' => 'is-success',
                                    'Pending' => 'is-warning',
                                    'Refunded', 'Partly Refunded' => 'is-sky',
                                    default => 'is-danger',
                                };
                            @endphp
                            <tr>
                                <td><span class="jlc-order-id">#{{ str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT) }}</span></td>
                                <td class="whitespace-nowrap">{{ ($order->payment?->payment_date ?? $order->order_datetime)->format('M j, Y g:i A') }}</td>
                                <td>
                                    <span class="jlc-discount-chip">
                                        {{ $order->discount_name ?? 'Discount' }}
                                        @if ($order->discount_percentage !== null)
                                            ({{ rtrim(rtrim(number_format((float) $order->discount_percentage, 2), '0'), '.') }}%)
                                        @endif
                                    </span>
                                </td>
                                <td>{{ $order->processedBy?->name ?? '—' }}</td>
                                <td><span class="jlc-pill {{ $statusClass }}">{{ $status }}</span></td>
                                <td class="is-right jlc-tabular">
                                    <strong>&#8369; {{ number_format((float) $order->discount_amount, 2) }}</strong>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="jlc-empty-state">
                                        <p>No discounts given for the selected period.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="jlc-card-foot">
                <x-dashboard.pager :paginator="$discountLog">
                    <span class="jlc-pages">
                        @foreach ($discountLog->linkCollection()->slice(1, -1) as $link)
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

        {{-- Sales Log --}}
        <section class="jlc-modern-card jlc-log-card" id="sales-log" x-show="tab === 'all' || tab === 'sales'">
            <header class="jlc-card-head">
                <div>
                    <div class="jlc-head-title-row">
                        <h2>Sales Log</h2>
                        <span class="jlc-pill is-neutral">{{ $sales->total() }} {{ Str::plural('order', $sales->total()) }}</span>
                    </div>
                    <p>Detailed order history matching your filters</p>
                </div>
            </header>

            <div class="jlc-table-scroll">
                <table class="jlc-modern-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th>Payment</th>
                            <th>Discount</th>
                            <th>Status</th>
                            <th class="is-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sales as $order)
                            @php
                                $payment = $order->payment;
                                $methodKey = $payment?->payment_method;
                                $method = $methodKey ? ($methods[$methodKey] ?? ['label' => ucfirst($methodKey), 'class' => 'is-neutral']) : null;
                                $status = FinanceService::status($order);
                                $statusClass = match ($status) {
                                    'Completed' => 'is-success',
                                    'Pending' => 'is-warning',
                                    'Refunded', 'Partly Refunded' => 'is-sky',
                                    default => 'is-danger',
                                };
                                $refunded = $payment ? (float) $payment->refunds->sum('refund_amount') : 0.0;
                            @endphp
                            <tr>
                                <td><span class="jlc-order-id">#{{ str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT) }}</span></td>
                                <td class="whitespace-nowrap">{{ ($payment?->payment_date ?? $order->order_datetime)->format('M j, Y') }}</td>
                                <td class="jlc-items-cell">
                                    {{ $order->orderDetails
                                        ->map(fn ($detail) => DashboardService::quantity($detail->quantity) . '× ' . ($detail->sellableItem?->item_name ?? 'Item'))
                                        ->implode(', ') }}
                                </td>
                                <td class="whitespace-nowrap">
                                    @if ($method)
                                        <span class="jlc-pill {{ $method['class'] }}">{{ $method['label'] }}</span>
                                    @else
                                        <span class="jlc-muted-dash">&mdash;</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($order->discount_amount > 0)
                                        <span class="jlc-discount-chip">
                                            {{ $order->discount_name ?? $order->discount?->discount_name ?? 'Discount' }}
                                            (&#8369; {{ number_format((float) $order->discount_amount, 2) }})
                                        </span>
                                    @else
                                        <span class="jlc-muted-dash">&mdash;</span>
                                    @endif
                                </td>
                                <td><span class="jlc-pill {{ $statusClass }}">{{ $status }}</span></td>
                                <td class="is-right jlc-tabular">
                                    <strong class="jlc-total-val">&#8369; {{ number_format((float) $order->total_amount, 2) }}</strong>
                                    @if ($refunded > 0)
                                        <small class="jlc-refund-note">Refunded &#8369; {{ number_format($refunded, 2) }}</small>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="jlc-empty-state">
                                        <p>No sales found for the selected filters.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="jlc-card-foot">
                <x-dashboard.pager :paginator="$sales">
                    <span class="jlc-pages">
                        @foreach ($sales->linkCollection()->slice(1, -1) as $link)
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
    </div>
</x-app-layout>
