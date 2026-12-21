@php
    use App\Services\FinanceService;

    $methods = ['cash' => 'Cash', 'gcash' => 'GCash', 'maya' => 'Maya', 'bank_transfer' => 'Bank Transfer'];

    $applied = collect([
        isset($filters['year']) ? 'Year: ' . $filters['year'] : null,
        isset($filters['month']) ? 'Month: ' . \Carbon\Carbon::create(2000, (int) $filters['month'], 1)->format('F') : null,
        isset($filters['from']) ? 'From: ' . $filters['from'] : null,
        isset($filters['to']) ? 'To: ' . $filters['to'] : null,
        isset($filters['status']) ? 'Sales status: ' . $statuses[$filters['status']] : null,
    ])->filter()->implode(' · ');

    $money = fn ($value) => ($value < 0 ? '-' : '') . '₱ ' . number_format(abs((float) $value), 2);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Finance Report {{ now()->format('Y-m-d') }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
</head>
<body>
    <div class="actions">
        <button type="button" class="btn-back" onclick="window.close()">Back</button>
        <button type="button" class="btn-save" onclick="window.print()">Save as PDF</button>
    </div>

    {{-- The empty header and footer rows are the top and bottom margins of each page. --}}
    <table class="sheet">
        <thead><tr><td class="sheet-gap"></td></tr></thead>
        <tfoot><tr><td class="sheet-gap"></td></tr></tfoot>
        <tbody>
            <tr>
                <td class="sheet-body">
                    @php
                        $businessName = \App\Models\AppSetting::getValue('business_name', "Junior's Laundry Cafe");
                        $businessPhone = \App\Models\AppSetting::getValue('business_phone', '');
                        $businessAddress = \App\Models\AppSetting::getValue('business_address', '');
                    @endphp
                    <header class="report-head">
                        <h1>{{ $businessName }} &mdash; Finance Report</h1>
                        @if ($businessAddress || $businessPhone)
                            <p>{{ collect([$businessAddress, $businessPhone])->filter()->implode(' · ') }}</p>
                        @endif
                        <p>{{ $applied ?: 'All records' }}</p>
                        <p>Generated {{ now()->format('F j, Y g:i A') }} by {{ auth()->user()->name }}</p>
                    </header>

                    @php
                        $digitalSales = (float) ($summary['gcash'] ?? 0) + (float) ($summary['maya'] ?? 0) + (float) ($summary['bank_transfer'] ?? 0);
                    @endphp
                    <div class="cards is-three">
                        <div>Total Revenue <strong>{{ $money($summary['revenue']) }}</strong></div>
                        <div>Total Expenses <strong>{{ $money($expenseTotal) }}</strong></div>
                        <div>Net Cash Flow <strong>{{ $money($summary['revenue'] - $expenseTotal) }}</strong></div>
                    </div>

                    <div class="breakdown">
                        <div>
                            <h2>Revenue Breakdown</h2>
                            <table class="report">
                                <tr><td>Café Sales</td><td class="money">{{ $money($breakdown['cafe']) }}</td></tr>
                                <tr><td>Laundry Sales</td><td class="money">{{ $money($breakdown['laundry']) }}</td></tr>
                                <tr><td>Less: Discounts</td><td class="money">{{ $money(-$breakdown['discounts']) }}</td></tr>
                                <tr><td>Less: Refunds</td><td class="money">{{ $money(-$breakdown['refunds']) }}</td></tr>
                                <tr class="total"><td>Total Revenue</td><td class="money">{{ $money($breakdown['total']) }}</td></tr>
                            </table>
                        </div>
                        <div>
                            <h2>Payments Received</h2>
                            <table class="report">
                                <tr><td>Cash</td><td class="money">{{ $money($summary['cash']) }}</td></tr>
                                <tr><td>Digital</td><td class="money">{{ $money($digitalSales) }}</td></tr>
                            </table>
                            <p class="note">No VAT is applied. The business is not VAT-registered.</p>
                        </div>
                        <div>
                            <h2>Expenses by Category</h2>
                            <table class="report">
                                @forelse ($expenseCategoryTotals as $row)
                                    <tr><td>{{ $row->category }}</td><td class="money">{{ $money($row->total) }}</td></tr>
                                @empty
                                    <tr><td>No expenses found.</td></tr>
                                @endforelse
                            </table>
                        </div>
                    </div>

                    <h2>Sales Log</h2>
                    <table class="report sales">
                        <colgroup>
                            <col class="col-order">
                            <col class="col-date">
                            <col class="col-service">
                            <col class="col-payment">
                            <col class="col-discount">
                            <col class="col-status">
                            <col class="col-total">
                        </colgroup>
                        <thead>
                            <tr><th>Order #</th><th>Date</th><th>Service</th><th>Payment</th><th>Discount</th><th>Status</th><th class="money">Total</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($sales as $order)
                                <tr>
                                    <td>{{ str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT) }}</td>
                                    <td>{{ ($order->payment?->payment_date ?? $order->order_datetime)->format('M j, Y') }}</td>
                                    <td>{{ FinanceService::service($order) }}</td>
                                    <td>{{ $order->payment ? ($methods[$order->payment->payment_method] ?? ucfirst($order->payment->payment_method)) : '—' }}</td>
                                    <td>
                                    @if ($order->discount_amount > 0)
                                        {{ $order->discount_name ?? $order->discount?->discount_name ?? 'Discount' }}
                                        <span class="nowrap">({{ $money($order->discount_amount) }})</span>
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                                    <td>{{ FinanceService::status($order) }}</td>
                                    <td class="money">{{ $money($order->total_amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7">No sales found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                    <h2><span>Expenses</span> <span>Total: {{ $money($expenseTotal) }}</span></h2>
                    <table class="report expenses">
                        <colgroup>
                            <col class="col-date">
                            <col class="col-description">
                            <col class="col-category">
                            <col class="col-source">
                            <col class="col-amount">
                        </colgroup>
                        <thead>
                            <tr><th>Date</th><th>Description</th><th>Category</th><th>Source</th><th class="money">Amount</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($expenses as $entry)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($entry->entry_date)->format('M j, Y') }}</td>
                                    <td>{{ $entry->description ?? 'Purchase #' . str_pad((string) $entry->purchase_id, 4, '0', STR_PAD_LEFT) }}</td>
                                    <td>{{ $entry->category }}</td>
                                    <td>{{ $entry->source ?: '—' }}</td>
                                    <td class="money">{{ $money($entry->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5">No expenses found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                    <h2>Discount Log</h2>
                    <table class="report discounts">
                        <colgroup>
                            <col class="col-order">
                            <col class="col-date">
                            <col class="col-discount">
                            <col class="col-by">
                            <col class="col-status">
                            <col class="col-total">
                        </colgroup>
                        <thead>
                            <tr><th>Order #</th><th>Date</th><th>Discount</th><th>Applied By</th><th>Status</th><th class="money">Amount Off</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($discountLog as $order)
                                <tr>
                                    <td>{{ str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT) }}</td>
                                    <td>{{ ($order->payment?->payment_date ?? $order->order_datetime)->format('M j, Y g:i A') }}</td>
                                    <td>
                                        {{ $order->discount_name ?? 'Discount' }}
                                        @if ($order->discount_percentage !== null)
                                            ({{ rtrim(rtrim(number_format((float) $order->discount_percentage, 2), '0'), '.') }}%)
                                        @endif
                                    </td>
                                    <td>{{ $order->processedBy?->name ?? '—' }}</td>
                                    <td>{{ FinanceService::status($order) }}</td>
                                    <td class="money">{{ $money($order->discount_amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6">No discounts given.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>