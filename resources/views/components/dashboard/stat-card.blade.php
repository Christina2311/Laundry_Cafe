@props(['icon', 'title', 'subtitle', 'amount', 'tone' => 'navy', 'meta' => null])

@php
$paths = [
    'peso' => 'M7 21V3h6a5 5 0 0 1 0 10H7M4 7h16M4 10h16',
    'cash' => 'M2 6h20v12H2zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM6 10v4M18 10v4',
    'wallet' => 'M3 5h18v14H3zM3 10h18M15 15h3',
    'discount' => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20zM8 16l8-8M9 9h.01M15 15h.01',
    'cart' => 'M2 3h3l3 12h11l2-8H6M9 20h.01M18 20h.01',
    'expense' => 'M12 3v18M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6',
    'trend' => 'M3 17l6-6 4 4 8-8M14 7h7v7',
];

$formatted = ($amount < 0 ? '-' : '') . '₱ ' . number_format(abs((float) $amount), 2);
@endphp

<article {{ $attributes->merge(['class' => 'jlc-kpi-card is-' . $tone]) }}>
    <div class="jlc-kpi-head">
        <div>
            <span class="jlc-kpi-label">{{ $title }}</span>
            <p class="jlc-kpi-sub">{{ $subtitle }}</p>
        </div>
        <span class="jlc-kpi-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="{{ $paths[$icon] ?? $paths['peso'] }}" /></svg>
        </span>
    </div>

    <div class="jlc-kpi-value">{{ $formatted }}</div>

    @if ($meta)
        <div class="jlc-kpi-meta">{{ $meta }}</div>
    @endif
</article>
