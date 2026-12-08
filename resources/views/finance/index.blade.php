@php
    use App\Services\DashboardService;
    use App\Services\FinanceService;

    $methods = ['cash' => 'Cash', 'gcash' => 'GCash', 'maya' => 'Maya', 'bank_transfer' => 'Bank Transfer'];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1>Finance Report</h1>
        <p>Track and review sales and expenses.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-finance">
            <div class="jlc-top-actions">
                <a href="{{ route('finance.print', $filters) }}" target="_blank" rel="noopener" class="jlc-add">
                    Download PDF
                </a>
            </div>

            {{-- Summary --}}
            <div class="jlc-role-cards">
                @foreach (['revenue' => 'Total Revenue', 'cash' => 'Cash Sales', 'gcash' => 'GCash Sales', 'discounts' => 'Discounts Given'] as $key => $label)
                    <article class="jlc-role-card">
                        <h2>{{ $label }}</h2>
                        <strong>{{ $summary[$key] < 0 ? '-' : '' }}&#8369; {{ number_format(abs($summary[$key]), 2) }}</strong>
                    </article>
                @endforeach
            </div>

            {{-- Filters --}}
            <form method="GET" action="{{ route('finance.index') }}" class="mb-6">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div class="flex flex-col gap-3">
                        <select name="year" aria-label="Year" class="rounded-md border-gray-300">
                            <option value="">Select Year</option>
                            @foreach ($years as $year)
                                <option value="{{ $year }}" @selected(($filters['year'] ?? '') == $year)>{{ $year }}</option>
                            @endforeach
                        </select>

                        <select name="month" aria-label="Month" class="rounded-md border-gray-300">
                            <option value="">Select Month</option>
                            @foreach (range(1, 12) as $month)
                                <option value="{{ $month }}" @selected(($filters['month'] ?? '') == $month)>
                                    {{ \Carbon\Carbon::create(2000, $month, 1)->format('F') }}
                                </option>
                            @endforeach
                        </select>

                        <select name="status" aria-label="Sales status" class="rounded-md border-gray-300">
                            <option value="">Select Status</option>
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-col gap-3">
                        <label class="jlc-date">
                            <span>From:</span>
                            <input type="date" name="from" value="{{ request('from') }}" class="rounded-md border-gray-300">
                        </label>

                        <label class="jlc-date">
                            <span>To:</span>
                            <input type="date" name="to" value="{{ request('to') }}" class="rounded-md border-gray-300">
                        </label>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <x-primary-button>Filter</x-primary-button>

                    <a href="{{ route('finance.index') }}" class="text-sm text-gray-600 hover:underline">Reset</a>
                </div>
            </form>

            {{-- Expenses Report --}}
            <section class="jlc-table-card mb-6">
                <header class="jlc-split">
                    <h2>Expenses Report</h2>
                    <strong>Total: &#8369; {{ number_format($expenseTotal, 2) }}</strong>
                </header>

                <div class="jlc-table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Category</th>
                                <th>Source</th>
                                <th class="jlc-money">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($expenses as $entry)
                                <tr>
                                    <td class="whitespace-nowrap">{{ \Carbon\Carbon::parse($entry->entry_date)->format('M j, Y') }}</td>
                                    <td>{{ $entry->description ?? 'Purchase #' . str_pad((string) $entry->purchase_id, 4, '0', STR_PAD_LEFT) }}</td>
                                    <td>{{ $entry->category }}</td>
                                    <td>{{ $entry->source ?: '—' }}</td>
                                    <td class="jlc-money">&#8369; {{ number_format($entry->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="jlc-table-empty">No expenses found.</td></tr>
                            @endforelse

                            @for ($i = max($expenses->count(), 1); $i < $expenses->perPage(); $i++)
                                <tr><td colspan="5"></td></tr>
                            @endfor
                        </tbody>
                    </table>
                </div>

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
            </section>

            {{-- Discount Log --}}
            <section class="jlc-table-card mb-6">
                <header>
                    <h2>Discount Log</h2>
                </header>

                <div class="jlc-table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Date</th>
                                <th>Discount</th>
                                <th>Applied By</th>
                                <th>Status</th>
                                <th class="jlc-money">Amount Off</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($discountLog as $order)
                                @php $status = FinanceService::status($order); @endphp
                                <tr>
                                    <td>{{ str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT) }}</td>
                                    <td class="whitespace-nowrap">{{ ($order->payment?->payment_date ?? $order->order_datetime)->format('M j, Y g:i A') }}</td>
                                    <td>
                                        {{ $order->discount_name ?? 'Discount' }}
                                        @if ($order->discount_percentage !== null)
                                            ({{ rtrim(rtrim(number_format((float) $order->discount_percentage, 2), '0'), '.') }}%)
                                        @endif
                                    </td>
                                    <td>{{ $order->processedBy?->name ?? '—' }}</td>
                                    <td>
                                        <span @class(['jlc-status', 'is-active' => $status === 'Completed', 'is-waiting' => $status === 'Pending'])>
                                            {{ $status }}
                                        </span>
                                    </td>
                                    <td class="jlc-money">&#8369; {{ number_format($order->discount_amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="jlc-table-empty">No discounts given.</td></tr>
                            @endforelse

                            @for ($i = max($discountLog->count(), 1); $i < $discountLog->perPage(); $i++)
                                <tr><td colspan="6"></td></tr>
                            @endfor
                        </tbody>
                    </table>
                </div>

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
            </section>

            {{-- Daily Sales Log --}}
            <section class="jlc-table-card">
                <header>
                    <h2>Daily Sales Log</h2>
                </header>

                <div class="jlc-table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Date</th>
                                <th>Items</th>
                                <th>Payment</th>
                                <th>Discount</th>
                                <th>Status</th>
                                <th class="jlc-money">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($sales as $order)
                                @php
                                    $payment = $order->payment;
                                    $status = FinanceService::status($order);
                                @endphp
                                <tr>
                                    <td>{{ str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT) }}</td>
                                    <td class="whitespace-nowrap">{{ ($payment?->payment_date ?? $order->order_datetime)->format('M j, Y') }}</td>
                                    <td>
                                        {{ $order->orderDetails
                                            ->map(fn ($detail) => DashboardService::quantity($detail->quantity) . '× ' . $detail->sellableItem->item_name)
                                            ->implode(', ') }}
                                    </td>
                                    <td @class(['whitespace-nowrap', 'jlc-pay-' . $payment?->payment_method => $payment])>
                                        {{ $payment ? $methods[$payment->payment_method] : '—' }}
                                    </td>
                                    <td @class(['jlc-discount' => $order->discount_amount > 0])>
                                        @if ($order->discount_amount > 0)
                                            {{ $order->discount?->discount_name ?? 'Discount' }}
                                            (&#8369; {{ number_format($order->discount_amount, 2) }})
                                        @else
                                            &mdash;
                                        @endif
                                    </td>
                                    <td>
                                        <span @class(['jlc-status', 'is-active' => $status === 'Completed', 'is-waiting' => $status === 'Pending'])>
                                            {{ $status }}
                                        </span>
                                    </td>
                                    <td class="jlc-money">&#8369; {{ number_format($order->total_amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="jlc-table-empty">No sales found.</td></tr>
                            @endforelse

                            @for ($i = max($sales->count(), 1); $i < $sales->perPage(); $i++)
                                <tr><td colspan="7"></td></tr>
                            @endfor
                        </tbody>
                    </table>
                </div>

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
            </section>
        </div>
    </div>

    @push('alerts')
        @if ($errors->any())
            <x-alert type="error" title="Check your filters" :message="$errors->first()" :timeout="0" />
        @elseif ($filters && $expenses->total() === 0 && $sales->total() === 0)
            <x-alert type="info" title="No records" message="Nothing matches the selected filters." />
        @endif
    @endpush
</x-app-layout>
