@php
    use App\Services\DashboardService;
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
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { margin: 0; padding: 20px; font-family: Inter, Arial, sans-serif; font-size: 12px; color: #142630; }
        h1 { margin: 0; font-size: 20px; text-transform: uppercase; }
        h2 { display: flex; justify-content: space-between; margin: 20px 0 6px; font-size: 14px; }
        p { margin: 4px 0; }
        .cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-top: 14px; }
        .cards div { padding: 8px 10px; border: 1px solid #555; border-radius: 6px; }
        .cards strong { display: block; margin-top: 10px; font-size: 15px; text-align: right; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 6px 8px; border-bottom: 1px solid #948577; text-align: left; vertical-align: top; }
        th { background: #19374b; color: #fff; text-transform: uppercase; }
        tr { break-inside: avoid; }
        tbody tr:nth-child(even) { background: #f8f6f3; }
        .money { text-align: right; white-space: nowrap; }
        .actions { margin-bottom: 16px; }
        .actions button { padding: 10px 16px; border: 0; border-radius: 6px; background: #9b3a20; color: #fff; font-weight: 600; cursor: pointer; }
        @media print { body { padding: 0; } .actions { display: none; } }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" onclick="window.print()">Save as PDF</button>
    </div>

    <h1>Junior&rsquo;s Laundry Cafe &mdash; Finance Report</h1>
    <p>{{ $applied ?: 'All records' }}</p>
    <p>Generated {{ now()->format('F j, Y g:i A') }} by {{ auth()->user()->name }}</p>

    <div class="cards">
        <div>Total Revenue <strong>{{ $money($summary['revenue']) }}</strong></div>
        <div>Cash Sales <strong>{{ $money($summary['cash']) }}</strong></div>
        <div>GCash Sales <strong>{{ $money($summary['gcash']) }}</strong></div>
        <div>Discounts Given <strong>{{ $money($summary['discounts']) }}</strong></div>
    </div>

    <h2><span>Expenses Report</span> <span>Total: {{ $money($expenseTotal) }}</span></h2>
    <table>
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

    <h2>Daily Sales Log</h2>
    <table>
        <thead>
            <tr><th>Order #</th><th>Date</th><th>Items</th><th>Payment</th><th>Discount</th><th>Status</th><th class="money">Total</th></tr>
        </thead>
        <tbody>
            @forelse ($sales as $order)
                <tr>
                    <td>{{ str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td>{{ ($order->payment?->payment_date ?? $order->order_datetime)->format('M j, Y') }}</td>
                    <td>
                        {{ $order->orderDetails
                            ->map(fn ($detail) => DashboardService::quantity($detail->quantity) . '× ' . $detail->sellableItem->item_name)
                            ->implode(', ') }}
                    </td>
                    <td>{{ $order->payment ? $methods[$order->payment->payment_method] : '—' }}</td>
                    <td>{{ $order->discount_amount > 0 ? ($order->discount?->discount_name ?? 'Discount') . ' (' . $money($order->discount_amount) . ')' : '—' }}</td>
                    <td>{{ FinanceService::status($order) }}</td>
                    <td class="money">{{ $money($order->total_amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No sales found.</td></tr>
            @endforelse
        </tbody>
    </table>

    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>