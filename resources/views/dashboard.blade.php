@php
    use App\Services\DashboardService;

    $digitalTotal = (float) ($summary['gcash'] ?? 0) + (float) ($summary['maya'] ?? 0) + (float) ($summary['bank_transfer'] ?? 0);
    $orderCount = (int) ($summary['order_count'] ?? 0);
    $refundsTotal = (float) ($summary['refunds_total'] ?? 0);
    $lowOnlyCount = max(0, $lowStock->total() - $outOfStock);

    $revenueMeta = $orderCount . ' ' . Str::plural('paid order', $orderCount)
        . ($refundsTotal > 0 ? ' · Net of ₱ ' . number_format($refundsTotal, 2) . ' refunded' : '');

    // Average order size, before refunds.
    $averageOrder = $orderCount > 0 ? ((float) $summary['revenue'] + $refundsTotal) / $orderCount : 0.0;

    $paymentTotal = max(0.0, (float) ($summary['cash'] ?? 0) + $digitalTotal);
    $paymentSlices = collect([
        ['label' => 'Cash', 'amount' => (float) ($summary['cash'] ?? 0), 'color' => '#2563eb'],
        ['label' => 'Digital', 'amount' => $digitalTotal, 'color' => '#059669'],
    ])->filter(fn ($slice) => $slice['amount'] > 0)->values();

    $shortPeso = function (float $val): string {
        if ($val >= 1000000) {
            return '₱' . rtrim(rtrim(number_format($val / 1000000, 1), '0'), '.') . 'M';
        }
        if ($val >= 1000) {
            return '₱' . rtrim(rtrim(number_format($val / 1000, 1), '0'), '.') . 'k';
        }
        return '₱' . (string) round($val);
    };

    // Compute the Revenue Bar Chart geometry.
    $chartLeft = 64;
    $buildBarChart = function (array $entries, float $rawMax) use ($shortPeso, $chartLeft): array {
        if ($rawMax <= 0) {
            $scaleMax = 1000.0;
        } else {
            $mag = pow(10, floor(log10($rawMax)));
            $norm = $rawMax / $mag;
            $step = $norm <= 1 ? 1 : ($norm <= 2 ? 2 : ($norm <= 5 ? 5 : 10));
            $scaleMax = (float) ($step * $mag);
        }

        $chartTop = 14;
        $chartHeight = 160;
        $chartBottom = $chartTop + $chartHeight;
        $chartWidth = 564;

        $yTicks = collect([1, 0.75, 0.5, 0.25, 0])->map(fn ($ratio) => [
            'y' => $chartTop + (1 - $ratio) * $chartHeight,
            'label' => $shortPeso($scaleMax * $ratio),
        ])->all();

        $count = max(count($entries), 1);
        $slotW = $chartWidth / $count;
        $barW = min(40, $slotW * 0.52);

        $bars = [];
        foreach (array_values($entries) as $idx => $entry) {
            $rev = (float) ($entry['revenue'] ?? 0);
            $ratio = $scaleMax > 0 ? min(1.0, max(0.0, $rev / $scaleMax)) : 0.0;
            $barH = $rev > 0 ? max(5.0, $ratio * $chartHeight) : 2.0;
            $cx = $chartLeft + $slotW * $idx + $slotW / 2;
            $x = $cx - $barW / 2;
            $y = $chartBottom - $barH;

            $bars[] = [
                'index' => $idx,
                'date' => $entry['date'],
                'short' => $entry['short'],
                'sub' => $entry['sub'],
                'label' => $entry['label'],
                'revenue' => $rev,
                'formattedRevenue' => '₱ ' . number_format($rev, 2),
                'orders' => (int) ($entry['orders'] ?? 0),
                'isToday' => (bool) ($entry['isCurrent'] ?? false),
                'isFuture' => (bool) ($entry['isFuture'] ?? false),
                'cx' => round($cx, 1),
                'x' => round($x, 1),
                'y' => round($y, 1),
                'slotX' => round($chartLeft + $slotW * $idx, 1),
                'slotW' => round($slotW, 1),
                'barW' => round($barW, 1),
                'barH' => round($barH, 1),
            ];
        }

        // The line stops at the current bar.
        $polyline = collect($bars)
            ->reject(fn ($b) => $b['isFuture'])
            ->map(fn ($b) => $b['cx'] . ',' . $b['y'])
            ->implode(' ');

        return [
            'yTicks' => $yTicks,
            'bars' => $bars,
            'polyline' => $polyline,
            'hasData' => $rawMax > 0,
        ];
    };

    $chart = $buildBarChart($revenueTrend['bars'], (float) $revenueTrend['max']);
    $unitWord = $revenueTrend['unit'];
    $currentWord = ['hour' => 'Now', 'day' => 'Today', 'month' => 'This Month', 'year' => 'This Year'][$unitWord];

    // Compute the Best Sellers donut segments.
    $buildPie = function (array $share): array {
        $items = $share['items'] ?? [];
        $total = collect($items)->sum('sold');
        $radius = 66;
        $circ = 2 * pi() * $radius;
        $offset = 0.0;
        $segments = [];

        foreach (array_values($items) as $idx => $item) {
            $sold = (float) $item['sold'];
            $len = $total > 0 ? ($sold / $total) * $circ : 0.0;
            $segments[] = [
                'index' => $idx,
                'name' => $item['name'],
                'type' => $item['type'],
                'sold_label' => $item['sold_label'],
                'revenue' => (float) $item['revenue'],
                'formattedRevenue' => '₱ ' . number_format((float) $item['revenue'], 2),
                'percent' => $item['percent'],
                'color' => $item['color'],
                'radius' => $radius,
                'dashArray' => number_format($len, 2, '.', '') . ' ' . number_format($circ, 2, '.', ''),
                'dashOffset' => number_format(-$offset, 2, '.', ''),
            ];
            $offset += $len;
        }

        return $segments;
    };

    $segments = $buildPie($topProducts);

    $toJsItems = fn (array $segments) => collect($segments)->map(fn ($s) => [
        'name' => $s['name'],
        'percent' => $s['percent'],
        'sold_label' => $s['sold_label'],
        'formattedRevenue' => $s['formattedRevenue'],
    ])->values()->all();

    $toJsBars = fn (array $bars) => collect($bars)->map(fn ($b) => [
        'label' => $b['label'],
        'isToday' => $b['isToday'],
        'formattedRevenue' => $b['formattedRevenue'],
        'orders' => $b['orders'],
        'cx' => $b['cx'],
    ])->values()->all();

    $chartConfig = [
        'bars' => $toJsBars($chart['bars']),
        'items' => $toJsItems($segments),
        'current' => $currentWord,
    ];

    // Finance Snapshot: the range beside the period before it.
    $snapshotMax = max(
        $finance['revenue'], $finance['expenses'],
        $financeBefore['revenue'] ?? 0, $financeBefore['expenses'] ?? 0,
        1.0
    );
    $snapshotRows = [
        ['label' => 'Revenue', 'key' => 'revenue', 'fill' => 'is-navy'],
        ['label' => 'Expenses', 'key' => 'expenses', 'fill' => 'is-rose'],
    ];
    $snapshotBar = fn (float $value) => round(max(0.0, min(100.0, ($value / $snapshotMax) * 100)), 1);
    $peso = fn (float $value) => ($value < 0 ? '-' : '') . '₱ ' . number_format(abs($value), 2);
@endphp

<x-app-layout>
    <div class="jlc-modern-dash" x-data="dashboardRange(@js(['range' => $range->key, 'url' => route('dashboard')]))">

        {{-- Title and the one date range for the whole page --}}
        <header class="jlc-dash-top">
            <div>
                <h1>{{ $greeting }}, {{ auth()->user()->name }}</h1>
                <p>{{ now()->format('l, F j, Y') }}</p>
            </div>

            <nav class="jlc-seg-toggle jlc-range-toggle" aria-label="Dashboard date range">
                @foreach (\App\Services\DashboardRange::OPTIONS as $key => $label)
                    <a href="{{ route('dashboard', ['range' => $key]) }}"
                        @class(['is-active' => $range->key === $key])
                        :class="{ 'is-active': range === '{{ $key }}' }"
                        :aria-current="range === '{{ $key }}' ? 'true' : null"
                        x-on:click="pick($event, '{{ $key }}')">{{ $label }}</a>
                @endforeach
            </nav>
        </header>

        {{-- Actionable Inline Status Banner --}}
        @if ($loadError)
            <div class="jlc-banner is-error" role="alert">
                <div class="jlc-banner-body">
                    <strong>Unable to load live dashboard metrics</strong>
                    <p>Check that the database service is running and migrations are up to date, then refresh this page.</p>
                </div>
                <a href="{{ route('dashboard') }}" class="jlc-banner-link">Refresh</a>
            </div>
        @elseif ($outOfStock > 0 || $lowOnlyCount > 0)
            <div class="jlc-banner {{ $outOfStock > 0 ? 'is-error' : 'is-warning' }}" role="status">
                <div class="jlc-banner-body">
                    <strong>Inventory Attention Needed:</strong>
                    <span>
                        @if ($outOfStock > 0)
                            {{ $outOfStock }} {{ Str::plural('item', $outOfStock) }} out of stock
                        @endif
                        @if ($outOfStock > 0 && $lowOnlyCount > 0)
                            &middot;
                        @endif
                        @if ($lowOnlyCount > 0)
                            {{ $lowOnlyCount }} {{ Str::plural('item', $lowOnlyCount) }} below reorder level
                        @endif
                    </span>
                </div>
                <div class="jlc-banner-actions">
                    <a href="{{ route('inventory.low-stock.index') }}" class="jlc-banner-link">Review Stock</a>
                    <a href="{{ route('purchases.create') }}" class="jlc-banner-link is-solid">Create Purchase</a>
                </div>
            </div>
        @endif

        {{-- Everything below follows the date range. Picking a range swaps this part only. --}}
        <div class="jlc-dash-live" data-dash-live x-data="dashboardCharts(@js($chartConfig))">

        {{-- KPI Summary Strip --}}
        <section class="jlc-kpi-grid" aria-label="Key metrics, {{ $range->name() }}">
            <x-dashboard.stat-card
                tone="hero"
                icon="peso"
                title="Revenue"
                subtitle="Net verified sales"
                :amount="$summary['revenue']"
                :meta="$revenueMeta" />

            <x-dashboard.stat-card
                tone="rose"
                icon="expense"
                title="Expenses"
                subtitle="Expenses & received stock"
                :amount="$finance['expenses']"
                :meta="$range->name()" />

            <x-dashboard.stat-card
                :tone="$finance['net'] >= 0 ? 'emerald' : 'rose'"
                icon="trend"
                title="Net Cash Flow"
                subtitle="Revenue minus expenses"
                :amount="$finance['net']"
                :meta="$finance['net'] >= 0 ? 'Net surplus' : 'Net deficit'" />

            <x-dashboard.stat-card
                tone="amber"
                icon="discount"
                title="Discounts Given"
                subtitle="Senior · PWD · Promos"
                :amount="$summary['discounts']"
                :meta="$range->name()" />

            <x-dashboard.stat-card
                tone="slate"
                icon="cart"
                title="Average Order"
                subtitle="Gross revenue per order"
                :amount="$averageOrder"
                :meta="$orderCount > 0 ? 'Across ' . $orderCount . ' ' . Str::plural('order', $orderCount) : 'No orders yet'" />
        </section>

        {{-- Analytics Charts Row --}}
        <section class="jlc-charts-grid" aria-label="Sales Analytics">

            {{-- Revenue Bar & Trend Chart --}}
            <article class="jlc-modern-card jlc-chart-card">
                <header class="jlc-card-head">
                    <div>
                        <h2>Revenue Overview</h2>
                        <p>Net sales per {{ $unitWord }} &middot; {{ $range->dates() }}</p>
                    </div>
                    @if ($revenueTrend['best'])
                        <div class="jlc-chart-summary">
                            <span class="jlc-pill is-neutral">Best {{ $unitWord }}: <strong>{{ $revenueTrend['best']['label'] }}</strong></span>
                            @if ($unitWord !== 'hour')
                                <span class="jlc-pill is-sky">Avg/{{ ucfirst($unitWord) }}: <strong>&#8369; {{ number_format($revenueTrend['average'], 2) }}</strong></span>
                            @endif
                        </div>
                    @endif
                </header>

                <div class="jlc-chart-body">
                    <div class="jlc-bar-chart-wrap" x-on:mouseleave="hoveredDay = null">
                            <div>
                                <svg class="jlc-bar-svg" viewBox="0 0 640 226" role="img" aria-label="Net sales per {{ $unitWord }}, {{ $range->dates() }}">
                                    {{-- Subtle Hover Column Highlights (drawn behind gridlines & trend line) --}}
                                    @foreach ($chart['bars'] as $item)
                                        <rect
                                            x-show="hoveredDay === {{ $item['index'] }}"
                                            x-cloak
                                            x="{{ $item['slotX'] + 4 }}"
                                            y="12"
                                            width="{{ max(0, $item['slotW'] - 8) }}"
                                            height="166"
                                            rx="8"
                                            class="jlc-bar-backdrop" />
                                    @endforeach

                                    {{-- Gridlines & Y-Axis Labels --}}
                                    @foreach ($chart['yTicks'] as $tick)
                                        <line x1="{{ $chartLeft }}" x2="628" y1="{{ $tick['y'] }}" y2="{{ $tick['y'] }}" class="jlc-grid-line" />
                                        <text x="56" y="{{ $tick['y'] + 6 }}" text-anchor="end" class="jlc-axis-label">{{ $tick['label'] }}</text>
                                    @endforeach

                                    {{-- Trend Polyline --}}
                                    @if ($chart['hasData'])
                                        <polyline points="{{ $chart['polyline'] }}" class="jlc-trend-line" />
                                    @endif

                                    {{-- Bars & Interactive Columns --}}
                                    @foreach ($chart['bars'] as $item)
                                        <g class="jlc-bar-group"
                                            tabindex="0"
                                            x-on:mouseenter="hoveredDay = {{ $item['index'] }}"
                                            x-on:focus="hoveredDay = {{ $item['index'] }}">
                                            <rect x="{{ $item['slotX'] }}" y="10" width="{{ $item['slotW'] }}" height="170" fill="transparent" />

                                            <rect
                                                x="{{ $item['x'] }}"
                                                y="{{ $item['y'] }}"
                                                width="{{ $item['barW'] }}"
                                                height="{{ $item['barH'] }}"
                                                rx="5"
                                                @class([
                                                    'jlc-bar',
                                                    'is-today' => $item['isToday'],
                                                    'is-zero' => $item['revenue'] <= 0,
                                                ])
                                                :class="{ 'is-active': hoveredDay === {{ $item['index'] }} }" />

                                            @if ($item['revenue'] > 0)
                                                <circle
                                                    cx="{{ $item['cx'] }}"
                                                    cy="{{ $item['y'] }}"
                                                    r="3.5"
                                                    :r="hoveredDay === {{ $item['index'] }} ? 5 : 3.5"
                                                    class="jlc-trend-dot"
                                                    :class="{ 'is-active': hoveredDay === {{ $item['index'] }} }" />
                                            @endif

                                            <text
                                                x="{{ $item['cx'] }}"
                                                y="197"
                                                text-anchor="middle"
                                                @class(['jlc-axis-label', 'is-today-label' => $item['isToday']])>{{ $item['short'] }}</text>
                                            <text
                                                x="{{ $item['cx'] }}"
                                                y="218"
                                                text-anchor="middle"
                                                class="jlc-axis-sub">{{ $item['sub'] }}</text>
                                        </g>
                                    @endforeach
                                </svg>
                            </div>

                        {{-- Interactive Tooltip --}}
                        <div class="jlc-chart-tooltip" x-show="activeDay" x-cloak
                            :style="activeDay ? `left: ${Math.min(84, Math.max(16, (activeDay.cx / 640) * 100))}%` : ''">
                            <template x-if="activeDay">
                                <div>
                                    <strong x-text="activeDay.label + (activeDay.isToday ? ` (${current})` : '')"></strong>
                                    <span x-text="activeDay.formattedRevenue"></span>
                                    <small x-text="activeDay.orders + ' ' + (activeDay.orders === 1 ? 'order' : 'orders')"></small>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </article>

            {{-- Finance Snapshot: this range beside the one before it, details are in the Finance Report --}}
            <article class="jlc-modern-card" id="finance-snapshot">
                <header class="jlc-card-head">
                    <div>
                        <h2>Finance Snapshot</h2>
                        <p>{{ $range->name() }}{{ $financeBefore ? ' vs. ' . $range->previousDates() : ' · ' . $range->dates() }}</p>
                    </div>
                </header>

                <div class="jlc-fin-body">
                    @foreach ($snapshotRows as $row)
                        <div class="jlc-fin-metric-row">
                            <div class="jlc-fin-metric-head">
                                <span>{{ $row['label'] }}</span>
                                <strong>{{ $peso($finance[$row['key']]) }}</strong>
                            </div>
                            <div class="jlc-fin-track">
                                <div class="jlc-fin-fill {{ $row['fill'] }}" style="width: {{ $snapshotBar($finance[$row['key']]) }}%"></div>
                            </div>
                            @if ($financeBefore)
                                <div class="jlc-fin-track is-before">
                                    <div class="jlc-fin-fill" style="width: {{ $snapshotBar($financeBefore[$row['key']]) }}%"></div>
                                </div>
                                <div class="jlc-fin-metric-head is-before">
                                    <span>Before</span>
                                    <span>{{ $peso($financeBefore[$row['key']]) }}</span>
                                </div>
                            @endif
                        </div>
                    @endforeach

                    <div class="jlc-fin-net-foot">
                        <span>Net Cash Flow</span>
                        <strong @class([$finance['net'] >= 0 ? 'text-emerald-700' : 'text-rose-700'])>{{ $peso($finance['net']) }}</strong>
                    </div>
                </div>

                <div class="jlc-snapshot-links">
                    <a href="{{ route('finance.index', $range->filters()) }}" class="jlc-btn-primary">View Finance Report</a>
                    <a href="{{ route('finance.index', $range->filters()) }}#sales-log" class="jlc-btn-secondary">Sales Log</a>
                </div>
            </article>
        </section>

        {{-- Operational Insights Grid --}}
        <div class="jlc-insights-grid">

            {{-- Sales Mix (Channel & Payment Breakdown) --}}
            <section class="jlc-modern-card" id="sales-mix-panel">
                <header class="jlc-card-head">
                    <div>
                        <h2>Sales Mix</h2>
                        <p>Café vs. Laundry &amp; payment methods &middot; {{ $range->name() }}</p>
                    </div>
                    <span class="jlc-pill is-neutral">{{ $orderCount }} {{ Str::plural('order', $orderCount) }}</span>
                </header>

                <div class="jlc-mix-body">
                    <div class="jlc-mix-block">
                        <div class="jlc-mix-head">
                            <span>Channel Breakdown</span>
                            <strong>&#8369; {{ number_format($channelSplit['total'], 2) }}</strong>
                        </div>

                        @if ($channelSplit['total'] > 0)
                            <div class="jlc-stacked-bar" aria-label="Café versus Laundry sales ratio">
                                @if ($channelSplit['cafe_pct'] > 0)
                                    <span class="is-cafe" style="width: {{ $channelSplit['cafe_pct'] }}%" title="Café: {{ $channelSplit['cafe_pct'] }}%"></span>
                                @endif
                                @if ($channelSplit['laundry_pct'] > 0)
                                    <span class="is-laundry" style="width: {{ $channelSplit['laundry_pct'] }}%" title="Laundry: {{ $channelSplit['laundry_pct'] }}%"></span>
                                @endif
                            </div>

                            <div class="jlc-mix-legend">
                                <div>
                                    <span class="jlc-legend-dot is-cafe"></span>
                                    <span>Café</span>
                                    <strong>&#8369; {{ number_format($channelSplit['cafe'], 2) }} ({{ $channelSplit['cafe_pct'] }}%)</strong>
                                </div>
                                <div>
                                    <span class="jlc-legend-dot is-laundry"></span>
                                    <span>Laundry</span>
                                    <strong>&#8369; {{ number_format($channelSplit['laundry'], 2) }} ({{ $channelSplit['laundry_pct'] }}%)</strong>
                                </div>
                            </div>
                        @else
                            <p class="jlc-mix-empty">No café or laundry sales in this date range.</p>
                        @endif
                    </div>

                    <div class="jlc-mix-block">
                        <div class="jlc-mix-head">
                            <span>Payment Methods</span>
                            <strong>&#8369; {{ number_format($paymentTotal, 2) }}</strong>
                        </div>

                        @if ($paymentSlices->isNotEmpty() && $paymentTotal > 0)
                            <div class="jlc-stacked-bar" aria-label="Payment methods ratio">
                                @foreach ($paymentSlices as $slice)
                                    @php $pct = round(($slice['amount'] / $paymentTotal) * 100, 1); @endphp
                                    <span style="width: {{ $pct }}%; background: {{ $slice['color'] }};" title="{{ $slice['label'] }}: {{ $pct }}%"></span>
                                @endforeach
                            </div>

                            <div class="jlc-mix-legend">
                                @foreach ($paymentSlices as $slice)
                                    @php $pct = round(($slice['amount'] / $paymentTotal) * 100, 1); @endphp
                                    <div>
                                        <span class="jlc-legend-dot" style="background: {{ $slice['color'] }}"></span>
                                        <span>{{ $slice['label'] }}</span>
                                        <strong>&#8369; {{ number_format($slice['amount'], 2) }} ({{ $pct }}%)</strong>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="jlc-mix-empty">No payments received in this date range.</p>
                        @endif
                    </div>
                </div>
            </section>

            {{-- Low-Stock Alerts --}}
            <section class="jlc-modern-card" id="low-stock-panel">
                <header class="jlc-card-head">
                    <div>
                        <h2>Low-Stock Alerts</h2>
                        <p>At or below reorder level</p>
                    </div>
                    <a href="{{ route('inventory.low-stock.index') }}" class="jlc-text-link">Manage &rarr;</a>
                </header>

                @if ($lowStock->isEmpty())
                    <div class="jlc-empty-state is-good is-compact">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6L9 17l-5-5" /></svg>
                        <p>{{ $loadError ? 'Stock data unavailable.' : 'All active items are sufficiently stocked.' }}</p>
                    </div>
                @else
                    <ul class="jlc-stock-alerts">
                        @foreach ($lowStock as $item)
                            @php
                                $current = (float) $item->current_stock;
                                $reorder = max((float) $item->reorder_level, 0.0001);
                                $isOut = $current <= 0;
                                $pct = $isOut ? 0 : min(100, max(8, (int) round(($current / $reorder) * 100)));
                                $unit = $item->baseUnit?->abbreviation ?? '';
                            @endphp
                            <li @class(['is-out' => $isOut, 'is-low' => ! $isOut])>
                                <div class="jlc-stock-row">
                                    <div class="jlc-stock-info">
                                        <strong title="{{ $item->item_name }}">{{ $item->item_name }}</strong>
                                        <small>Reorder at {{ DashboardService::quantity($item->reorder_level) }} {{ $unit }}</small>
                                    </div>
                                    <span @class(['jlc-pill', 'is-danger' => $isOut, 'is-warning' => ! $isOut])>
                                        @if ($isOut)
                                            Out of stock
                                        @else
                                            {{ DashboardService::quantity($item->current_stock) }} {{ $unit }} left
                                        @endif
                                    </span>
                                </div>
                                <div class="jlc-stock-bar" aria-hidden="true">
                                    <span style="width: {{ $pct }}%"></span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="jlc-card-foot">
                    <x-dashboard.pager :paginator="$lowStock" :compact="true" />
                </div>
            </section>

            {{-- Current Inventory --}}
            <section class="jlc-modern-card" id="inventory-panel">
                <header class="jlc-card-head">
                    <div>
                        <h2>Current Inventory</h2>
                        <p>Live stock balances</p>
                    </div>
                    <a href="{{ route('inventory.items.index') }}" class="jlc-text-link">View all &rarr;</a>
                </header>

                @if ($inventory->isEmpty())
                    <div class="jlc-empty-state is-compact">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" /></svg>
                        <p>No active inventory items yet.</p>
                    </div>
                @else
                    <div class="jlc-mini-table-wrap">
                        <table class="jlc-modern-table is-compact">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th class="is-right">Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($inventory as $item)
                                    @php
                                        $current = (float) $item->current_stock;
                                        $isOut = $current <= 0;
                                        $isLow = ! $isOut && $current <= (float) $item->reorder_level;
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="jlc-item-dot-wrap">
                                                <span @class([
                                                    'jlc-dot',
                                                    'is-out' => $isOut,
                                                    'is-low' => $isLow,
                                                    'is-ok' => ! $isOut && ! $isLow,
                                                ]) aria-hidden="true"></span>
                                                <span class="jlc-truncate" title="{{ $item->item_name }}">{{ $item->item_name }}</span>
                                            </div>
                                        </td>
                                        <td class="is-right jlc-tabular">
                                            <strong>{{ DashboardService::quantity($item->current_stock) }}</strong>
                                            <span class="jlc-unit">{{ $item->baseUnit?->abbreviation }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="jlc-card-foot">
                    <x-dashboard.pager :paginator="$inventory" :compact="true" />
                </div>
            </section>
        </div>

        {{-- Best Sellers: donut chart and ranking --}}
        <section class="jlc-modern-card jlc-chart-card" id="best-sellers-panel">
            <header class="jlc-card-head">
                <div>
                    <h2>Best Sellers</h2>
                    <p>Share of units sold &middot; {{ $range->dates() }}</p>
                </div>
            </header>

            <div class="jlc-chart-body jlc-pie-body">
                        @if (empty($segments))
                            <div class="jlc-empty-state is-compact">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21.21 15.89A10 10 0 1 1 8 2.83M22 12A10 10 0 0 0 12 2v10z" /></svg>
                                <p>No products sold in this date range.</p>
                            </div>
                        @else
                            <div class="jlc-pie-layout is-ranked" x-on:mouseleave="hoveredSlice = null">
                                <div class="jlc-donut-wrap">
                                    <svg viewBox="0 0 180 180" class="jlc-donut-svg" role="img" aria-label="Best sellers donut chart, {{ $range->dates() }}">
                                        <circle cx="90" cy="90" r="66" fill="none" stroke="#f1f5f9" stroke-width="26" />
                                        <g transform="rotate(-90 90 90)">
                                            @foreach ($segments as $seg)
                                                <circle
                                                    cx="90"
                                                    cy="90"
                                                    r="{{ $seg['radius'] }}"
                                                    fill="none"
                                                    stroke="{{ $seg['color'] }}"
                                                    stroke-width="26"
                                                    :stroke-width="hoveredSlice === {{ $seg['index'] }} ? 31 : 26"
                                                    stroke-dasharray="{{ $seg['dashArray'] }}"
                                                    stroke-dashoffset="{{ $seg['dashOffset'] }}"
                                                    :opacity="hoveredSlice === null || hoveredSlice === {{ $seg['index'] }} ? 1 : 0.35"
                                                    class="jlc-donut-slice"
                                                    x-on:mouseenter="hoveredSlice = {{ $seg['index'] }}" />
                                            @endforeach
                                        </g>
                                    </svg>

                                    <div class="jlc-donut-center">
                                        <div x-show="activeSliceData" x-cloak>
                                            <strong x-text="activeSliceData?.percent + '%'"></strong>
                                            <span x-text="(activeSliceData?.sold_label ?? '') + ' sold'"></span>
                                            <small x-text="activeSliceData?.name" :title="activeSliceData?.name"></small>
                                        </div>
                                        <div x-show="!activeSliceData">
                                            <strong>{{ $topProducts['total_sold_label'] }}</strong>
                                            <span>Total Sold</span>
                                            <small>&#8369; {{ number_format((float) $topProducts['total_revenue'], 2) }}</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="jlc-table-scroll">
                                    <table class="jlc-modern-table is-compact">
                                        <thead>
                                            <tr>
                                                <th>Rank</th>
                                                <th>Product</th>
                                                <th>Type</th>
                                                <th class="is-right">Sold</th>
                                                <th class="is-right">Share</th>
                                                <th class="is-right">Sales</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($segments as $seg)
                                                <tr x-on:mouseenter="hoveredSlice = {{ $seg['index'] }}">
                                                    <td><strong>{{ $seg['type'] ? $loop->iteration : '—' }}</strong></td>
                                                    <td>
                                                        <span class="jlc-rank-name">
                                                            <span class="jlc-legend-dot" style="background: {{ $seg['color'] }}"></span>
                                                            <strong>{{ $seg['name'] }}</strong>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        @if ($seg['type'])
                                                            <span @class(['jlc-pill', 'is-sky' => $seg['type'] === 'Laundry', 'is-warm' => $seg['type'] === 'Café'])>{{ $seg['type'] }}</span>
                                                        @else
                                                            <span class="jlc-muted-dash">&mdash;</span>
                                                        @endif
                                                    </td>
                                                    <td class="is-right jlc-tabular">{{ $seg['sold_label'] }}</td>
                                                    <td class="is-right jlc-tabular">{{ $seg['percent'] }}%</td>
                                                    <td class="is-right jlc-tabular"><strong>{{ $seg['formattedRevenue'] }}</strong></td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
            </div>
        </section>
        </div>
    </div>

    @push('alerts')
        <div class="jlc-alert jlc-alert-error" role="alert" x-cloak
            x-data="{ open: false, timer: null }" x-show="open"
            x-on:dashboard-range-failed.window="open = true; clearTimeout(timer); timer = setTimeout(() => open = false, 5000)">
            <div>
                <strong>Dashboard not updated</strong>
                <p>The date range could not be loaded. Check the connection, then try again.</p>
            </div>
            <button type="button" aria-label="Close alert" x-on:click="open = false">&times;</button>
        </div>

        @foreach (['success' => 'Success', 'error' => 'Error', 'warning' => 'Warning', 'info' => 'Notice'] as $type => $title)
            @if (session($type))
                <x-alert :type="$type" :title="$title" :message="session($type)" />
            @endif
        @endforeach
    @endpush
</x-app-layout>
