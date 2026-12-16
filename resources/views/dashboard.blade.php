@php
    use App\Services\DashboardService;

    $digitalTotal = (float) ($summary['gcash'] ?? 0) + (float) ($summary['maya'] ?? 0) + (float) ($summary['bank_transfer'] ?? 0);
    $mayaAmount = (float) ($summary['maya'] ?? 0);
    $orderCount = (int) ($summary['order_count'] ?? 0);
    $refundsTotal = (float) ($summary['refunds_total'] ?? 0);
    $lowOnlyCount = max(0, $lowStock->total() - $outOfStock);

    $todayLabel = now()->format('M j, Y');
    $weekDays = $revenueTrend['days'] ?? [];
    $weekStart = ! empty($weekDays) ? \Carbon\Carbon::parse($weekDays[0]['date']) : now()->subDays(6);
    $weekEnd = ! empty($weekDays) ? \Carbon\Carbon::parse($weekDays[count($weekDays) - 1]['date']) : now();
    $weekRangeLabel = $weekStart->year === $weekEnd->year
        ? ($weekStart->month === $weekEnd->month
            ? $weekStart->format('M j') . '–' . $weekEnd->format('j, Y')
            : $weekStart->format('M j') . ' – ' . $weekEnd->format('M j, Y'))
        : $weekStart->format('M j, Y') . ' – ' . $weekEnd->format('M j, Y');

    $monthEntries = $allTimeRevenue['months'] ?? [];
    $monthRangeLabel = count($monthEntries) >= 2
        ? $monthEntries[0]['label'] . ' – ' . $monthEntries[count($monthEntries) - 1]['label']
        : ($monthEntries[0]['label'] ?? now()->format('M Y'));

    $digitalMeta = $mayaAmount > 0
        ? 'Today · GCash ₱ ' . number_format($summary['gcash'], 2) . ' · Maya ₱ ' . number_format($mayaAmount, 2)
        : 'Today · GCash, Maya & e-wallets';

    $revenueMeta = $orderCount . ' ' . Str::plural('paid order', $orderCount)
        . ($refundsTotal > 0 ? ' · Net of ₱ ' . number_format($refundsTotal, 2) . ' refunded today' : ' today');

    $methods = [
        'cash' => ['label' => 'Cash', 'class' => 'is-cash'],
        'gcash' => ['label' => 'GCash', 'class' => 'is-gcash'],
        'maya' => ['label' => 'Maya', 'class' => 'is-maya'],
    ];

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

    // Compute Revenue Bar Chart geometry for both 7 Days and All Time.
    $chartLeft = 52;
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
        $chartHeight = 112;
        $chartBottom = $chartTop + $chartHeight;
        $chartWidth = 576;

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
                'label' => $entry['label'],
                'revenue' => $rev,
                'formattedRevenue' => '₱ ' . number_format($rev, 2),
                'orders' => (int) ($entry['orders'] ?? 0),
                'isToday' => (bool) ($entry['isToday'] ?? false),
                'cx' => round($cx, 1),
                'x' => round($x, 1),
                'y' => round($y, 1),
                'slotX' => round($chartLeft + $slotW * $idx, 1),
                'slotW' => round($slotW, 1),
                'barW' => round($barW, 1),
                'barH' => round($barH, 1),
            ];
        }

        $polyline = collect($bars)
            ->map(fn ($b) => $b['cx'] . ',' . $b['y'])
            ->implode(' ');

        return [
            'yTicks' => $yTicks,
            'bars' => $bars,
            'polyline' => $polyline,
            'hasData' => $rawMax > 0,
        ];
    };

    $weekChart = $buildBarChart($revenueTrend['days'] ?? [], (float) ($revenueTrend['max'] ?? 0));
    $allTimeChart = $buildBarChart($allTimeRevenue['months'] ?? [], (float) ($allTimeRevenue['max'] ?? 0));

    $revenueViews = [
        'week' => [
            'chart' => $weekChart,
            'aria' => '7-day revenue bar chart',
        ],
        'all' => [
            'chart' => $allTimeChart,
            'aria' => 'Monthly revenue bar chart',
        ],
    ];

    // Compute Donut / Pie segments in PHP for both Today and 7 Days.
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

    $todaySegments = $buildPie($topProductsToday);
    $weekSegments = $buildPie($topProductsWeek);
    $allSegments = $buildPie($topProductsAllTime);

    $pieViews = [
        'today' => [
            'segments' => $todaySegments,
            'summary' => $topProductsToday,
            'empty' => 'No products sold yet today.',
            'aria' => 'Most sold products today donut chart',
        ],
        'week' => [
            'segments' => $weekSegments,
            'summary' => $topProductsWeek,
            'empty' => 'No products sold in the last 7 days.',
            'aria' => 'Most sold products last 7 days donut chart',
        ],
        'all' => [
            'segments' => $allSegments,
            'summary' => $topProductsAllTime,
            'empty' => 'No products sold yet.',
            'aria' => 'Most sold products all time donut chart',
        ],
    ];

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
        'todayCount' => count($todaySegments),
        'weekCount' => count($weekSegments),
        'allCount' => count($allSegments),
        'weekRevMax' => (float) ($revenueTrend['max'] ?? 0),
        'allRevTotal' => (float) ($allTimeRevenue['total'] ?? 0),
        'days' => $toJsBars($weekChart['bars']),
        'months' => $toJsBars($allTimeChart['bars']),
        'todayItems' => $toJsItems($todaySegments),
        'weekItems' => $toJsItems($weekSegments),
        'allItems' => $toJsItems($allSegments),
    ];
@endphp

<x-app-layout>
    <div class="jlc-modern-dash" x-data="dashboardCharts(@js($chartConfig))">

        {{-- Compact Top Bar --}}
        <header class="jlc-dash-top">
            <div>
                <h1>{{ $greeting }}, {{ auth()->user()->name }}</h1>
                <p>{{ now()->format('l, F j, Y') }}</p>
            </div>
        </header>

        {{-- Data Timeframe Indicator Strip --}}
        <section class="jlc-tf-bar" aria-label="Dashboard data timeframes">
            <div class="jlc-tf-item is-today">
                <span class="jlc-tf-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                </span>
                <div class="jlc-tf-text">
                    <span class="jlc-tf-kicker">KPIs &amp; Sales Log</span>
                    <strong class="jlc-tf-val">Today &middot; {{ $todayLabel }}</strong>
                </div>
            </div>

            <div class="jlc-tf-item is-chart">
                <span class="jlc-tf-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M4 19h16M7 16V9M12 16V5M17 16v-4"/></svg>
                </span>
                <div class="jlc-tf-text">
                    <span class="jlc-tf-kicker">Revenue Overview</span>
                    <strong class="jlc-tf-val" x-text="revenueRange === 'all' ? 'Monthly · {{ $monthRangeLabel }}' : '7 Days · {{ $weekRangeLabel }}'">7 Days &middot; {{ $weekRangeLabel }}</strong>
                </div>
            </div>

            <div class="jlc-tf-item is-products">
                <span class="jlc-tf-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/></svg>
                </span>
                <div class="jlc-tf-text">
                    <span class="jlc-tf-kicker">Most Sold Products</span>
                    <strong class="jlc-tf-val" x-text="productRange === 'all' ? 'All Time (All Orders)' : (productRange === 'week' ? '7 Days · {{ $weekRangeLabel }}' : 'Today · {{ $todayLabel }}')">7 Days &middot; {{ $weekRangeLabel }}</strong>
                </div>
            </div>

            <div class="jlc-tf-item is-live">
                <span class="jlc-tf-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                </span>
                <div class="jlc-tf-text">
                    <span class="jlc-tf-kicker">Inventory &amp; Alerts</span>
                    <strong class="jlc-tf-val"><span class="jlc-live-dot" aria-hidden="true"></span> Live Stock Balance</strong>
                </div>
            </div>
        </section>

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

        {{-- KPI Summary Strip --}}
        <section class="jlc-kpi-grid" aria-label="Today's Key Metrics">
            <x-dashboard.stat-card
                tone="hero"
                icon="peso"
                title="Daily Revenue"
                subtitle="Net verified sales"
                :amount="$summary['revenue']"
                :meta="$revenueMeta" />

            <x-dashboard.stat-card
                tone="blue"
                icon="cash"
                title="Cash Sales"
                subtitle="Collected in drawer"
                :amount="$summary['cash']"
                meta="Today · After cash refunds" />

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
                meta="Applied on today's orders" />

            <x-dashboard.stat-card
                tone="slate"
                icon="cart"
                title="Avg. Order Value"
                subtitle="Gross revenue per order"
                :amount="$summary['average']"
                :meta="$orderCount > 0 ? 'Today · Across ' . $orderCount . ' ' . Str::plural('order', $orderCount) : 'No orders today'" />
        </section>

        {{-- Analytics Charts Row --}}
        <section class="jlc-charts-grid" aria-label="Sales Analytics">

            {{-- Revenue Bar & Trend Chart (7 Days / Monthly) --}}
            <article class="jlc-modern-card jlc-chart-card">
                <header class="jlc-card-head">
                    <div>
                        <h2>Revenue Overview</h2>
                        <p x-text="revenueRange === 'all' ? 'Net monthly sales ({{ $monthRangeLabel }})' : 'Net daily sales ({{ $weekRangeLabel }})'"></p>
                    </div>
                    <div class="jlc-chart-head-right">
                        <div class="jlc-chart-summary" x-show="revenueRange === 'week'">
                            <span class="jlc-pill is-neutral">7-Day Total: <strong>&#8369; {{ number_format((float) ($revenueTrend['total'] ?? 0), 2) }}</strong></span>
                            <span class="jlc-pill is-sky">Avg/Day: <strong>&#8369; {{ number_format((float) ($revenueTrend['average'] ?? 0), 2) }}</strong></span>
                        </div>
                        <div class="jlc-chart-summary" x-show="revenueRange === 'all'" x-cloak>
                            <span class="jlc-pill is-neutral">Total: <strong>&#8369; {{ number_format((float) ($allTimeRevenue['total'] ?? 0), 2) }}</strong></span>
                            <span class="jlc-pill is-sky">Avg/Month: <strong>&#8369; {{ number_format((float) ($allTimeRevenue['average'] ?? 0), 2) }}</strong></span>
                        </div>
                        <div class="jlc-seg-toggle" role="tablist" aria-label="Revenue period">
                            <button type="button" role="tab"
                                :aria-selected="revenueRange === 'week'"
                                :class="{ 'is-active': revenueRange === 'week' }"
                                x-on:click="revenueRange = 'week'; hoveredDay = null">7 Days</button>
                            <button type="button" role="tab"
                                :aria-selected="revenueRange === 'all'"
                                :class="{ 'is-active': revenueRange === 'all' }"
                                x-on:click="revenueRange = 'all'; hoveredDay = null">Monthly</button>
                        </div>
                    </div>
                </header>

                <div class="jlc-chart-body">
                    <div class="jlc-bar-chart-wrap" x-on:mouseleave="hoveredDay = null">
                        @foreach ($revenueViews as $revKey => $revView)
                            <div x-show="revenueRange === '{{ $revKey }}'" x-cloak>
                                <svg class="jlc-bar-svg" viewBox="0 0 640 162" role="img" aria-label="{{ $revView['aria'] }}">
                                    {{-- Subtle Hover Column Highlights (drawn behind gridlines & trend line) --}}
                                    @foreach ($revView['chart']['bars'] as $item)
                                        <rect
                                            x-show="hoveredDay === {{ $item['index'] }}"
                                            x-cloak
                                            x="{{ $item['slotX'] + 4 }}"
                                            y="12"
                                            width="{{ max(0, $item['slotW'] - 8) }}"
                                            height="118"
                                            rx="8"
                                            class="jlc-bar-backdrop" />
                                    @endforeach

                                    {{-- Gridlines & Y-Axis Labels --}}
                                    @foreach ($revView['chart']['yTicks'] as $tick)
                                        <line x1="{{ $chartLeft }}" x2="628" y1="{{ $tick['y'] }}" y2="{{ $tick['y'] }}" class="jlc-grid-line" />
                                        <text x="44" y="{{ $tick['y'] + 4 }}" text-anchor="end" class="jlc-axis-label">{{ $tick['label'] }}</text>
                                    @endforeach

                                    {{-- Trend Polyline --}}
                                    @if ($revView['chart']['hasData'])
                                        <polyline points="{{ $revView['chart']['polyline'] }}" class="jlc-trend-line" />
                                    @endif

                                    {{-- Bars & Interactive Columns --}}
                                    @foreach ($revView['chart']['bars'] as $item)
                                        <g class="jlc-bar-group"
                                            tabindex="0"
                                            x-on:mouseenter="hoveredDay = {{ $item['index'] }}"
                                            x-on:focus="hoveredDay = {{ $item['index'] }}">
                                            <rect x="{{ $item['slotX'] }}" y="10" width="{{ $item['slotW'] }}" height="122" fill="transparent" />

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
                                                y="143"
                                                text-anchor="middle"
                                                @class(['jlc-axis-label', 'is-today-label' => $item['isToday']])>{{ $item['short'] }}</text>
                                            <text
                                                x="{{ $item['cx'] }}"
                                                y="156"
                                                text-anchor="middle"
                                                class="jlc-axis-sub">{{ $item['label'] }}</text>
                                        </g>
                                    @endforeach
                                </svg>
                            </div>
                        @endforeach

                        {{-- Interactive Tooltip --}}
                        <div class="jlc-chart-tooltip" x-show="activeDay" x-cloak
                            :style="activeDay ? `left: ${Math.min(84, Math.max(16, (activeDay.cx / 640) * 100))}%` : ''">
                            <template x-if="activeDay">
                                <div>
                                    <strong x-text="activeDay.label + (activeDay.isToday ? (revenueRange === 'all' ? ' (This Month)' : ' (Today)') : '')"></strong>
                                    <span x-text="activeDay.formattedRevenue"></span>
                                    <small x-text="activeDay.orders + ' ' + (activeDay.orders === 1 ? 'order' : 'orders')"></small>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </article>

            {{-- Most Sold Products Pie / Donut Chart --}}
            <article class="jlc-modern-card jlc-chart-card">
                <header class="jlc-card-head">
                    <div>
                        <h2>Most Sold Products</h2>
                        <p x-text="productRange === 'all' ? 'Share of units sold (all recorded sales)' : (productRange === 'week' ? 'Share of units sold ({{ $weekRangeLabel }})' : 'Share of units sold today ({{ $todayLabel }})')"></p>
                    </div>

                    <div class="jlc-seg-toggle" role="tablist" aria-label="Product sales period">
                        <button type="button" role="tab"
                            :aria-selected="productRange === 'today'"
                            :class="{ 'is-active': productRange === 'today' }"
                            x-on:click="productRange = 'today'; hoveredSlice = null">Today</button>
                        <button type="button" role="tab"
                            :aria-selected="productRange === 'week'"
                            :class="{ 'is-active': productRange === 'week' }"
                            x-on:click="productRange = 'week'; hoveredSlice = null">7 Days</button>
                        <button type="button" role="tab"
                            :aria-selected="productRange === 'all'"
                            :class="{ 'is-active': productRange === 'all' }"
                            x-on:click="productRange = 'all'; hoveredSlice = null">All Time</button>
                    </div>
                </header>

                <div class="jlc-chart-body jlc-pie-body">
                    @foreach ($pieViews as $rangeKey => $pie)
                        <div x-show="productRange === '{{ $rangeKey }}'" x-cloak>
                            @if (empty($pie['segments']))
                                <div class="jlc-empty-state is-compact">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21.21 15.89A10 10 0 1 1 8 2.83M22 12A10 10 0 0 0 12 2v10z" /></svg>
                                    <p>{{ $pie['empty'] }}</p>
                                    @if ($rangeKey !== 'all' && ! empty($allSegments))
                                        <button type="button" class="jlc-text-link" x-on:click="productRange = 'all'; hoveredSlice = null">
                                            View all-time top products &rarr;
                                        </button>
                                    @endif
                                </div>
                            @else
                                <div class="jlc-pie-layout" x-on:mouseleave="hoveredSlice = null">
                                    <div class="jlc-donut-wrap">
                                        <svg viewBox="0 0 180 180" class="jlc-donut-svg" role="img" aria-label="{{ $pie['aria'] }}">
                                            <circle cx="90" cy="90" r="66" fill="none" stroke="#f1f5f9" stroke-width="26" />
                                            <g transform="rotate(-90 90 90)">
                                                @foreach ($pie['segments'] as $seg)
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
                                                <strong>{{ $pie['summary']['total_sold_label'] }}</strong>
                                                <span>Total Sold</span>
                                                <small>&#8369; {{ number_format((float) $pie['summary']['total_revenue'], 2) }}</small>
                                            </div>
                                        </div>
                                    </div>

                                    <ul class="jlc-pie-legend">
                                        @foreach ($pie['segments'] as $seg)
                                            <li :class="{ 'is-active': hoveredSlice === {{ $seg['index'] }} }"
                                                x-on:mouseenter="hoveredSlice = {{ $seg['index'] }}">
                                                <span class="jlc-legend-dot" style="background: {{ $seg['color'] }}"></span>
                                                <div class="jlc-legend-text">
                                                    <strong title="{{ $seg['name'] }}">{{ $seg['name'] }}</strong>
                                                    <small>{{ $seg['sold_label'] }} sold &middot; {{ $seg['formattedRevenue'] }}</small>
                                                </div>
                                                <span class="jlc-legend-pct">{{ $seg['percent'] }}%</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </article>
        </section>

        {{-- Operational Insights Grid --}}
        <div class="jlc-insights-grid">

            {{-- Sales Mix (Channel & Payment Breakdown) --}}
            <section class="jlc-modern-card" id="sales-mix-panel">
                <header class="jlc-card-head">
                    <div>
                        <h2>Today&rsquo;s Sales Mix</h2>
                        <p>Café vs. Laundry &amp; payment methods &middot; {{ $todayLabel }}</p>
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
                            <p class="jlc-mix-empty">No channel sales recorded today.</p>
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
                            <p class="jlc-mix-empty">No verified payments collected today.</p>
                        @endif
                    </div>
                </div>
            </section>

            {{-- Low-Stock Alerts --}}
            <section class="jlc-modern-card" id="low-stock-panel">
                <header class="jlc-card-head">
                    <div>
                        <h2>Low-Stock Alerts</h2>
                        <p>Items at or below reorder level</p>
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
                        <p>Active stock balances</p>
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

        {{-- Daily Sales Log --}}
        <section class="jlc-modern-card jlc-log-card" id="sales-log-panel">
            <header class="jlc-card-head">
                <div>
                    <div class="jlc-head-title-row">
                        <h2>Daily Sales Log</h2>
                        <span class="jlc-pill is-neutral">{{ $salesLog->total() }} {{ Str::plural('transaction', $salesLog->total()) }}</span>
                    </div>
                    <p>Verified sales recorded today ({{ $todayLabel }}), newest first</p>
                </div>
                <a href="{{ route('finance.index') }}" class="jlc-text-link">Full Finance Report &rarr;</a>
            </header>

            <div class="jlc-table-scroll">
                <table class="jlc-modern-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Type &amp; Channel</th>
                            <th>Items</th>
                            <th>Payment</th>
                            <th>Discount</th>
                            <th class="is-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($salesLog as $order)
                            @php
                                $payment = $order->payment;
                                $methodKey = $payment?->payment_method;
                                $method = $methodKey ? ($methods[$methodKey] ?? ['label' => ucfirst($methodKey), 'class' => 'is-neutral']) : null;
                                $refunded = $payment ? (float) $payment->refunds->sum('refund_amount') : 0.0;
                                $type = ['dine_in' => 'Dine In', 'take_out' => 'Take Out'][$order->order_type] ?? null;
                                $services = $order->orderDetails
                                    ->map(fn ($detail) => $detail->sellableItem?->item_type === 'laundry' ? 'Laundry' : 'Café')
                                    ->unique()
                                    ->sort()
                                    ->values();
                            @endphp
                            <tr>
                                <td>
                                    <span class="jlc-order-id">#{{ str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT) }}</span>
                                </td>
                                <td>
                                    <div class="jlc-tag-row">
                                        @if ($type)
                                            <span class="jlc-pill is-neutral">{{ $type }}</span>
                                        @endif
                                        @foreach ($services as $service)
                                            <span @class(['jlc-pill', 'is-sky' => $service === 'Laundry', 'is-warm' => $service === 'Café'])>{{ $service }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="jlc-items-cell">
                                    {{ $order->orderDetails
                                        ->map(fn ($detail) => DashboardService::quantity($detail->quantity) . '× ' . ($detail->sellableItem?->item_name ?? 'Item'))
                                        ->implode(', ') }}
                                </td>
                                <td>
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
                                <td class="is-right jlc-tabular">
                                    <strong class="jlc-total-val">&#8369; {{ number_format((float) $order->total_amount, 2) }}</strong>
                                    @if ($refunded > 0)
                                        <small class="jlc-refund-note">Refunded &#8369; {{ number_format($refunded, 2) }}</small>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="jlc-empty-state is-compact">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 17H7A5 5 0 0 1 7 7h2M15 7h2a5 5 0 0 1 0 10h-2M8 12h8" /></svg>
                                        <p>No transactions recorded yet today.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="jlc-card-foot">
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
            </div>
        </section>
    </div>

    @push('alerts')
        @foreach (['success' => 'Success', 'error' => 'Error', 'warning' => 'Warning', 'info' => 'Notice'] as $type => $title)
            @if (session($type))
                <x-alert :type="$type" :title="$title" :message="session($type)" />
            @endif
        @endforeach
    @endpush
</x-app-layout>
