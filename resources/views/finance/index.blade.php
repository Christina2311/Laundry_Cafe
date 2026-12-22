@php
    use App\Services\FinanceService;

    $methods = [
        'cash' => ['label' => 'Cash', 'class' => 'is-cash', 'color' => '#2563eb'],
        'gcash' => ['label' => 'GCash', 'class' => 'is-gcash', 'color' => '#059669'],
        'maya' => ['label' => 'Maya', 'class' => 'is-maya', 'color' => '#16a34a'],
    ];

    $digitalTotal = (float) ($summary['gcash'] ?? 0) + (float) ($summary['maya'] ?? 0) + (float) ($summary['bank_transfer'] ?? 0);
    $netRevenue = (float) ($summary['revenue'] ?? 0);
    $netCashFlow = $netRevenue - (float) $expenseTotal;
    $orderCount = (int) ($summary['order_count'] ?? 0);
    $refundsTotal = (float) ($summary['refunds_total'] ?? 0);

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

    $revenueMeta = $orderCount . ' ' . Str::plural('paid order', $orderCount)
        . ($refundsTotal > 0 ? ' · Net of ₱ ' . number_format($refundsTotal, 2) . ' refunded' : '');

    $activeChips = collect([
        isset($filters['year']) ? 'Year: ' . $filters['year'] : null,
        isset($filters['month']) ? 'Month: ' . \Carbon\Carbon::create(2000, (int) $filters['month'], 1)->format('F') : null,
        isset($filters['status']) ? 'Status: ' . ($statuses[$filters['status']] ?? $filters['status']) : null,
        isset($filters['from']) ? 'From: ' . $filters['from'] : null,
        isset($filters['to']) ? 'To: ' . $filters['to'] : null,
    ])->filter()->values();

    // The Record / Edit Expense popup. After a mistake it opens again with what was typed.
    $oldExpense = $errors->expense->any();
    $expenseForm = [
        'action' => $oldExpense && ctype_digit((string) old('_expense_id'))
            ? route('finance.expenses.update', (int) old('_expense_id'))
            : null,
        'id' => $oldExpense ? old('_expense_id') : null,
        'category' => $oldExpense ? (string) old('expense_category_id') : '',
        'amount' => $oldExpense ? (string) old('amount') : '',
        'date' => $oldExpense ? (string) old('expense_date') : now()->format('Y-m-d\TH:i'),
        'description' => $oldExpense ? (string) old('expense_description') : '',
    ];
@endphp

<x-app-layout>
    <div class="jlc-modern-dash"
        x-data="{
            tab: 'summary',
            expenseOpen: @js($errors->expense->any()),
            expenseErrors: @js($errors->expense->any()),
            expenseForm: @js($expenseForm),
            deleteExpenseOpen: false,
            deleteExpense: null,
            refundOpen: @js($errors->refund->any()),
            cancelOpen: @js($errors->orderAction->any()),
            refundOrder: @js(old('_refund_order_json') ? json_decode(old('_refund_order_json'), true) : null),
            cancelOrderData: @js(old('_cancel_order_json') ? json_decode(old('_cancel_order_json'), true) : null),
            openExpense(data = null) {
                this.expenseForm = data ? { ...data } : { action: null, category: '', amount: '', date: @js(now()->format('Y-m-d\TH:i')), description: '' };
                this.expenseErrors = false;
                this.expenseOpen = true;
            },
            confirmDeleteExpense(data) {
                this.deleteExpense = data;
                this.deleteExpenseOpen = true;
            },
            openRefund(data) {
                this.refundOrder = data;
                this.refundOpen = true;
            },
            openCancel(data) {
                this.cancelOrderData = data;
                this.cancelOpen = true;
            },
            init() {
                this.syncFromHash();
                // After a mistake in a popup, show the tab it belongs to.
                if (this.expenseOpen) this.tab = 'expenses';
                else if (this.refundOpen || this.cancelOpen) this.tab = 'sales';
                window.addEventListener('hashchange', () => this.syncFromHash());
            },
            syncFromHash() {
                const h = window.location.hash;
                if (h === '#expenses-report') this.tab = 'expenses';
                else if (h === '#discount-log') this.tab = 'discounts';
                else if (h === '#sales-log') this.tab = 'sales';
                else this.tab = 'summary';
            },
            // Applying filters keeps the open tab.
            get tabHash() {
                return { sales: '#sales-log', expenses: '#expenses-report', discounts: '#discount-log' }[this.tab] || '';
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
                <p>Details behind the dashboard figures: sales, payments, expenses, and discounts.</p>
            </div>

            <div class="jlc-dash-actions">
                <button type="button" class="jlc-btn-primary" x-on:click="openExpense()">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
                    Record Expense
                </button>
                <a href="{{ route('finance.print', $filters) }}" target="_blank" rel="noopener" class="jlc-btn-secondary">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z" /></svg>
                    Download PDF
                </a>
            </div>
        </header>

        {{-- Inline Feedback Banners --}}
        @if (session('success'))
            <div class="jlc-banner is-success" role="status">
                <div class="jlc-banner-body">
                    <strong>Updated</strong>
                    <p>{{ session('success') }}</p>
                </div>
            </div>
        @endif

        @if ($errors->orderAction->any())
            <div class="jlc-banner is-error" role="alert">
                <div class="jlc-banner-body">
                    <strong>Order action could not be completed</strong>
                    <p>{{ $errors->orderAction->first() }}</p>
                </div>
            </div>
        @endif

        @if ($errors->default->any())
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

        {{-- Filters Card --}}
        <section class="jlc-modern-card jlc-filter-card" aria-label="Report Filters">
            <form method="GET" action="{{ route('finance.index') }}" :action="@js(route('finance.index')) + tabHash" class="jlc-filter-form">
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
                        <span>Sales Log Status</span>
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

        {{-- KPI Summary Strip --}}
        <section class="jlc-kpi-grid is-three" aria-label="Financial Summary">
            <x-dashboard.stat-card
                tone="hero"
                icon="peso"
                title="Total Revenue"
                subtitle="Net verified sales"
                :amount="$summary['revenue']"
                :meta="$revenueMeta" />

            <x-dashboard.stat-card
                tone="rose"
                icon="peso"
                title="Total Expenses"
                subtitle="With received stock"
                :amount="$expenseTotal"
                :meta="$expenses->total() . ' ' . Str::plural('entry', $expenses->total())" />

            <x-dashboard.stat-card
                :tone="$netCashFlow >= 0 ? 'emerald' : 'rose'"
                icon="trend"
                title="Net Cash Flow"
                subtitle="After expenses"
                :amount="$netCashFlow"
                :meta="$netCashFlow >= 0 ? 'Net surplus for period' : 'Net deficit for period'" />
        </section>

        {{-- Interactive Report Section Tabs --}}
        <div class="jlc-fin-tabs-bar">
            <div class="jlc-view-tabs" role="tablist" aria-label="Finance Report Sections">
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tab === 'summary'"
                    :class="['jlc-view-tab', tab === 'summary' ? 'is-active' : '']"
                    @click="setTab('summary', '')">
                    Summary
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tab === 'sales'"
                    :class="['jlc-view-tab', tab === 'sales' ? 'is-active' : '']"
                    @click="setTab('sales', '#sales-log')">
                    Sales Log
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tab === 'expenses'"
                    :class="['jlc-view-tab', tab === 'expenses' ? 'is-active' : '']"
                    @click="setTab('expenses', '#expenses-report')">
                    Expenses
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tab === 'discounts'"
                    :class="['jlc-view-tab', tab === 'discounts' ? 'is-active' : '']"
                    @click="setTab('discounts', '#discount-log')">
                    Discount Log
                </button>
            </div>
        </div>

        {{-- Summary: what makes up each total --}}
        <section class="jlc-fin-insights" id="summary-report" aria-label="Summary" x-show="tab === 'summary'">
            <article class="jlc-modern-card">
                <header class="jlc-card-head">
                    <div>
                        <h2>Revenue Breakdown</h2>
                        <p>How the total revenue is computed</p>
                    </div>
                </header>

                <div class="jlc-fin-body">
                    <div class="jlc-fin-line">
                        <span>Café Sales</span>
                        <strong>&#8369; {{ number_format($breakdown['cafe'], 2) }}</strong>
                    </div>
                    <div class="jlc-fin-line">
                        <span>Laundry Sales</span>
                        <strong>&#8369; {{ number_format($breakdown['laundry'], 2) }}</strong>
                    </div>
                    <div class="jlc-fin-line is-less">
                        <span>Less: Discounts</span>
                        <strong>-&#8369; {{ number_format($breakdown['discounts'], 2) }}</strong>
                    </div>
                    <div class="jlc-fin-line is-less">
                        <span>Less: Refunds</span>
                        <strong>-&#8369; {{ number_format($breakdown['refunds'], 2) }}</strong>
                    </div>
                    <div class="jlc-fin-line is-total">
                        <span>Total Revenue</span>
                        <strong>{{ $breakdown['total'] < 0 ? '-' : '' }}&#8369; {{ number_format(abs($breakdown['total']), 2) }}</strong>
                    </div>
                    <p class="jlc-fin-note">No VAT is applied. The business is not VAT-registered.</p>
                </div>
            </article>

            <article class="jlc-modern-card">
                <header class="jlc-card-head">
                    <div>
                        <h2>Payments Received</h2>
                        <p>By payment method, after refunds</p>
                    </div>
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
                                        <small class="block text-sm font-normal text-slate-500">{{ $channel['hint'] }}</small>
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

            <article class="jlc-modern-card">
                <header class="jlc-card-head">
                    <div>
                        <h2>Expenses by Category</h2>
                        <p>Biggest expense first</p>
                    </div>
                </header>

                <div class="jlc-fin-body">
                    @forelse ($expenseCategoryTotals as $row)
                        <div class="jlc-fin-line">
                            <span>{{ $row->category }} <small>{{ $row->entries }} {{ Str::plural('entry', (int) $row->entries) }}</small></span>
                            <strong>&#8369; {{ number_format((float) $row->total, 2) }}</strong>
                        </div>
                    @empty
                        <p class="jlc-mix-empty">No expenses found for the selected period.</p>
                    @endforelse
                </div>
            </article>
        </section>

        {{-- Sales Log --}}
        <section class="jlc-modern-card jlc-log-card" id="sales-log" x-show="tab === 'sales'">
            <header class="jlc-card-head">
                <div>
                    <div class="jlc-head-title-row">
                        <h2>Sales Log</h2>
                        <span class="jlc-pill is-neutral">{{ $sales->total() }} {{ Str::plural('order', $sales->total()) }}</span>
                    </div>
                    <p>Every order matching your filters, newest first. No VAT applied.</p>
                </div>
            </header>

            <div class="jlc-table-scroll">
                <table class="jlc-modern-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Date</th>
                            <th>Service</th>
                            <th>Payment</th>
                            <th>Discount</th>
                            <th>Status</th>
                            <th class="is-right">Total</th>
                            <th class="is-right">Action</th>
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
                                $refundable = $payment && $payment->payment_status === 'verified' && $order->order_status !== 'cancelled'
                                    ? max(0.0, round((float) $order->total_amount - $refunded, 2))
                                    : 0.0;
                                $orderNum = str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT);
                                $canCancel = $order->order_status !== 'cancelled'
                                    && $refunded <= 0
                                    && ($order->laundryOrder?->laundry_status !== 'claimed');
                            @endphp
                            <tr>
                                <td><span class="jlc-order-id">#{{ $orderNum }}</span></td>
                                <td class="whitespace-nowrap">{{ ($payment?->payment_date ?? $order->order_datetime)->format('M j, Y') }}</td>
                                <td class="whitespace-nowrap">{{ FinanceService::service($order) }}</td>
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
                                <td>
                                    <span class="jlc-pill {{ $statusClass }}">{{ $status }}</span>
                                    @if ($reason = FinanceService::cancelReason($order))
                                        <small class="jlc-cancel-note">{{ $reason }}</small>
                                    @endif
                                </td>
                                <td class="is-right jlc-tabular">
                                    <strong class="jlc-total-val">&#8369; {{ number_format((float) $order->total_amount, 2) }}</strong>
                                    @if ($refunded > 0)
                                        <small class="jlc-refund-note">Refunded &#8369; {{ number_format($refunded, 2) }}</small>
                                    @endif
                                </td>
                                <td class="is-right whitespace-nowrap">
                                    <div class="jlc-row-btn-group">
                                        @if ($refundable > 0)
                                            <button type="button" class="jlc-row-action"
                                                x-on:click="openRefund(@js([
                                                    'action' => route('finance.orders.refund', $order),
                                                    'number' => $orderNum,
                                                    'total' => number_format((float) $order->total_amount, 2),
                                                    'refundable' => number_format($refundable, 2, '.', ''),
                                                    'refundableFormatted' => number_format($refundable, 2),
                                                ]))">
                                                Refund
                                            </button>
                                        @endif
                                        @if ($canCancel)
                                            <button type="button" class="jlc-row-action is-ghost text-red-600"
                                                x-on:click="openCancel(@js([
                                                    'action' => route('finance.orders.cancel', $order),
                                                    'number' => $orderNum,
                                                    'isPaid' => (bool) ($payment && $payment->payment_status === 'verified'),
                                                    'total' => number_format((float) $order->total_amount, 2),
                                                ]))">
                                                Cancel
                                            </button>
                                        @endif
                                        @if ($refundable <= 0 && ! $canCancel)
                                            <span class="jlc-muted-dash">&mdash;</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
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

        {{-- Expenses Report --}}
        <section class="jlc-modern-card jlc-log-card" id="expenses-report" x-show="tab === 'expenses'">
            <header class="jlc-card-head">
                <div>
                    <div class="jlc-head-title-row">
                        <h2>Expenses</h2>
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
                            <th class="is-right">Action</th>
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
                                <td class="is-right whitespace-nowrap">
                                    @if ($entry->expense_id)
                                        <div class="jlc-row-btn-group">
                                            <button type="button" class="jlc-row-action"
                                                x-on:click="openExpense(@js([
                                                    'action' => route('finance.expenses.update', $entry->expense_id),
                                                    'id' => $entry->expense_id,
                                                    'category' => (string) $entry->expense_category_id,
                                                    'amount' => number_format((float) $entry->amount, 2, '.', ''),
                                                    'date' => \Carbon\Carbon::parse($entry->entry_date)->format('Y-m-d\TH:i'),
                                                    'description' => $entry->description,
                                                ]))">
                                                Edit
                                            </button>
                                            <button type="button" class="jlc-row-action is-ghost text-red-600"
                                                x-on:click="confirmDeleteExpense(@js([
                                                    'action' => route('finance.expenses.destroy', $entry->expense_id),
                                                    'description' => $entry->description,
                                                    'amount' => number_format((float) $entry->amount, 2),
                                                ]))">
                                                Delete
                                            </button>
                                        </div>
                                    @else
                                        {{-- Purchases are changed on the Purchases page. --}}
                                        <a href="{{ route('purchases.show', $entry->purchase_id) }}" class="jlc-row-action is-ghost">View</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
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
        <section class="jlc-modern-card jlc-log-card" id="discount-log" x-show="tab === 'discounts'">
            <header class="jlc-card-head">
                <div>
                    <div class="jlc-head-title-row">
                        <h2>Discount Log</h2>
                        <span class="jlc-pill is-neutral">{{ $discountLog->total() }} {{ Str::plural('record', $discountLog->total()) }}</span>
                    </div>
                    <p>Orders with Senior, PWD, or promotional discounts applied</p>
                </div>
                <span class="jlc-pill is-warning">Total: &#8369; {{ number_format($summary['discounts'], 2) }} on paid orders</span>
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

        {{-- Record / Edit Operating Expense Modal --}}
        <div class="jlc-overlay jlc-overlay-center" x-show="expenseOpen" x-cloak x-on:click.self="expenseOpen = false">
            <div class="jlc-pos-modal jlc-setup-modal" role="dialog" aria-modal="true" aria-labelledby="record-expense-title">
                <div class="jlc-setup-modal-head">
                    <div>
                        <h3 id="record-expense-title" x-text="expenseForm.action ? 'Edit Expense' : 'Record Operating Expense'"></h3>
                        <p x-text="expenseForm.action ? 'Correct the details below. The totals update after saving.' : 'Log store expenses like maintenance, utilities, rent, or supplies.'"></p>
                    </div>
                    <button type="button" aria-label="Close" x-on:click="expenseOpen = false">&times;</button>
                </div>

                @if ($errors->expense->any())
                    <div class="jlc-alert-danger mb-3" x-show="expenseErrors">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->expense->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" :action="expenseForm.action || @js(route('finance.expenses.store'))" class="jlc-form-stack">
                    @csrf
                    <input type="hidden" name="_method" value="PUT" :disabled="! expenseForm.action">
                    <input type="hidden" name="_expense_id" :value="expenseForm.id" :disabled="! expenseForm.action">

                    <div class="jlc-field">
                        <label for="exp_category" class="jlc-field-label">
                            <span>Expense Category <span class="is-req">*</span></span>
                            <a href="{{ route('settings.index') }}#expenses" class="text-xs font-semibold text-[#19374b] hover:underline">Manage categories</a>
                        </label>
                        <select id="exp_category" name="expense_category_id" class="jlc-control" x-model="expenseForm.category" required>
                            <option value="">Select Category</option>
                            @foreach ($expenseCategories as $cat)
                                <option value="{{ $cat->expense_category_id }}">
                                    {{ $cat->category_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="jlc-form-grid">
                        <div class="jlc-field">
                            <label for="exp_amount" class="jlc-field-label">
                                <span>Amount (₱) <span class="is-req">*</span></span>
                            </label>
                            <input id="exp_amount" name="amount" type="number" min="0.01" max="9999999999.99" step="0.01"
                                inputmode="decimal" placeholder="0.00" class="jlc-control"
                                x-model="expenseForm.amount" required>
                        </div>

                        <div class="jlc-field">
                            <label for="exp_date" class="jlc-field-label">
                                <span>Date &amp; Time <span class="is-req">*</span></span>
                            </label>
                            <input id="exp_date" name="expense_date" type="datetime-local" class="jlc-control"
                                max="{{ now()->endOfDay()->format('Y-m-d\TH:i') }}" x-model="expenseForm.date" required>
                        </div>
                    </div>

                    <div class="jlc-field">
                        <label for="exp_desc" class="jlc-field-label">
                            <span>Description <span class="is-req">*</span></span>
                        </label>
                        <textarea id="exp_desc" name="expense_description" rows="3" maxlength="1000"
                            placeholder="e.g. Repaired washer #2 drain pump" class="jlc-control" x-model="expenseForm.description" required></textarea>
                    </div>

                    <div class="jlc-form-actions">
                        <button type="button" class="jlc-btn-secondary" x-on:click="expenseOpen = false">Cancel</button>
                        <button type="submit" class="jlc-btn-primary" x-text="expenseForm.action ? 'Save Changes' : 'Save Expense'"></button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Delete Expense Modal --}}
        <div class="jlc-overlay jlc-overlay-center" x-show="deleteExpenseOpen" x-cloak x-on:click.self="deleteExpenseOpen = false">
            <div class="jlc-pos-modal jlc-setup-modal" role="dialog" aria-modal="true" aria-labelledby="delete-expense-title">
                <div class="jlc-setup-modal-head">
                    <div>
                        <h3 id="delete-expense-title">Delete this expense?</h3>
                        <p>It will be removed from the totals and reports. This cannot be undone.</p>
                    </div>
                    <button type="button" aria-label="Close" x-on:click="deleteExpenseOpen = false">&times;</button>
                </div>

                <form method="POST" :action="deleteExpense?.action || ''" class="jlc-form-stack">
                    @csrf
                    @method('DELETE')

                    <div class="jlc-collect-total">
                        <span class="jlc-delete-name" x-text="deleteExpense?.description"></span>
                        <strong x-text="'₱ ' + (deleteExpense?.amount || '')"></strong>
                    </div>

                    <div class="jlc-form-actions">
                        <button type="button" class="jlc-btn-secondary" x-on:click="deleteExpenseOpen = false">Keep Expense</button>
                        <button type="submit" class="jlc-btn-danger">Delete Expense</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Refund Order Modal --}}
        <div class="jlc-overlay jlc-overlay-center" x-show="refundOpen" x-cloak x-on:click.self="refundOpen = false">
            <div class="jlc-pos-modal jlc-setup-modal" role="dialog" aria-modal="true" aria-labelledby="refund-order-title">
                <div class="jlc-setup-modal-head">
                    <div>
                        <h3 id="refund-order-title" x-text="'Refund Order #' + (refundOrder?.number || '')"></h3>
                        <p x-text="refundOrder ? 'Order total ₱ ' + refundOrder.total + ' · Remaining refundable: ₱ ' + refundOrder.refundableFormatted : ''"></p>
                    </div>
                    <button type="button" aria-label="Close" x-on:click="refundOpen = false">&times;</button>
                </div>

                @if ($errors->refund->any())
                    <div class="jlc-alert-danger mb-3">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->refund->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" :action="refundOrder?.action || ''" class="jlc-form-stack">
                    @csrf
                    <input type="hidden" name="_refund_order_json" :value="JSON.stringify(refundOrder)">

                    <div class="jlc-field">
                        <label for="refund_amount" class="jlc-field-label">
                            <span>Refund Amount (₱) <span class="is-req">*</span></span>
                        </label>
                        <input id="refund_amount" name="refund_amount" type="number" min="0.01"
                            :max="refundOrder?.refundable || '9999999999.99'" step="0.01" inputmode="decimal"
                            class="jlc-control" :value="@js(old('refund_amount')) || refundOrder?.refundable || ''" required>
                    </div>

                    <div class="jlc-field">
                        <label for="refund_reason" class="jlc-field-label">
                            <span>Refund Reason <span class="is-req">*</span></span>
                        </label>
                        <textarea id="refund_reason" name="refund_reason" rows="3" maxlength="500"
                            placeholder="e.g. Wrong drink order, spoiled ingredient, or customer adjustment"
                            class="jlc-control" required>{{ old('refund_reason') }}</textarea>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="restore_stock" value="1" class="rounded border-slate-300" @checked(old('restore_stock'))>
                        <span>Restore unused deducted stock back to inventory (only if items were not consumed)</span>
                    </label>

                    <div class="jlc-form-actions">
                        <button type="button" class="jlc-btn-secondary" x-on:click="refundOpen = false">Cancel</button>
                        <button type="submit" class="jlc-btn-primary">Confirm Refund</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Cancel Order Modal --}}
        <div class="jlc-overlay jlc-overlay-center" x-show="cancelOpen" x-cloak x-on:click.self="cancelOpen = false">
            <div class="jlc-pos-modal jlc-setup-modal" role="dialog" aria-modal="true" aria-labelledby="cancel-order-title">
                <div class="jlc-setup-modal-head">
                    <div>
                        <h3 id="cancel-order-title" x-text="'Cancel Order #' + (cancelOrderData?.number || '')"></h3>
                        <p x-text="cancelOrderData?.isPaid ? 'Cancelling this paid order (₱ ' + cancelOrderData.total + ') removes it from active revenue.' : 'Void this unpaid order and free any linked basket tag or stock reservation.'"></p>
                    </div>
                    <button type="button" aria-label="Close" x-on:click="cancelOpen = false">&times;</button>
                </div>

                <form method="POST" :action="cancelOrderData?.action || ''" class="jlc-form-stack">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="_cancel_order_json" :value="JSON.stringify(cancelOrderData)">

                    <div class="jlc-field">
                        <label for="cancel_reason" class="jlc-field-label">
                            <span>Reason <span class="is-req">*</span></span>
                        </label>
                        <input id="cancel_reason" name="reason" type="text" minlength="3" maxlength="250" required
                            placeholder="e.g. Entered by mistake or customer cancelled"
                            class="jlc-control" value="{{ old('reason') }}">
                    </div>

                    <label x-show="cancelOrderData?.isPaid" class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="restore_stock" value="1" class="rounded border-slate-300">
                        <span>Restore unused deducted stock back to inventory</span>
                    </label>

                    <div class="jlc-form-actions">
                        <button type="button" class="jlc-btn-secondary" x-on:click="cancelOpen = false">Keep Order</button>
                        <button type="submit" class="jlc-btn-danger">Confirm Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
