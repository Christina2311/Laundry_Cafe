<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} {{ now()->format('Y-m-d') }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { margin: 0; padding: 20px; font-family: Inter, Arial, sans-serif; font-size: 12px; color: #142630; }
        h1 { margin: 0; font-size: 20px; text-transform: uppercase; }
        p { margin: 4px 0; }
        .cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-top: 14px; }
        .cards div { padding: 8px 10px; border: 1px solid #555; border-radius: 6px; }
        .cards strong { display: block; margin-top: 10px; font-size: 15px; text-align: right; }
        table { width: 100%; margin-top: 16px; border-collapse: collapse; }
        th, td { padding: 6px 8px; border-bottom: 1px solid #948577; text-align: left; vertical-align: top; }
        th { background: #19374b; color: #fff; text-transform: uppercase; }
        tr { break-inside: avoid; }
        tbody tr:nth-child(even) { background: #f8f6f3; }
        .actions { margin-bottom: 16px; }
        .actions button { padding: 10px 16px; border: 0; border-radius: 6px; background: #9b3a20; color: #fff; font-weight: 600; cursor: pointer; }
        @media print { body { padding: 0; } .actions { display: none; } }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" onclick="window.print()">Save as PDF</button>
    </div>

    <h1>Junior&rsquo;s Laundry Cafe &mdash; {{ $title }}</h1>
    <p>{{ collect($applied)->filter()->map(fn ($value, $label) => $label . ': ' . $value)->implode(' · ') ?: 'All records' }}</p>
    <p>Generated {{ now()->format('F j, Y g:i A') }} by {{ auth()->user()->name }} &middot; {{ count($rows) }} record(s)</p>

    @isset($cards)
        <div class="cards">
            @foreach ($cards as $label => $value)
                <div>{{ $label }} <strong>{{ $value }}</strong></div>
            @endforeach
        </div>
    @endisset

    <table>
        <thead>
            <tr>
                @foreach ($columns as $column)
                    <th>{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) }}">No records found.</td></tr>
            @endforelse
        </tbody>
    </table>

    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
