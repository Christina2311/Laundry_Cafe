<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} {{ now()->format('Y-m-d') }}</title>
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
                    <header class="report-head">
                        <h1>Junior&rsquo;s Laundry Cafe &mdash; {{ $title }}</h1>
                        <p>{{ collect($applied)->filter()->map(fn ($value, $label) => $label . ': ' . $value)->implode(' · ') ?: 'All records' }}</p>
                        <p>Generated {{ now()->format('F j, Y g:i A') }} by {{ auth()->user()->name }} &middot; {{ count($rows) }} record(s)</p>
                    </header>

                    @isset($cards)
                        <div class="cards">
                            @foreach ($cards as $label => $value)
                                <div>{{ $label }} <strong>{{ $value }}</strong></div>
                            @endforeach
                        </div>
                    @endisset

                    <table class="report listing">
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
                </td>
            </tr>
        </tbody>
    </table>

    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
