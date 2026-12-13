@php
$isPurchases = request()->routeIs(
    'purchases.index',
    'purchases.create',
    'purchases.show',
    'purchases.edit'
);
$isSuppliers = request()->routeIs('purchases.suppliers.*');
@endphp

<div class="jlc-inv-bar">
    <nav class="jlc-inv-tabs" aria-label="Purchase sections">
        <a href="{{ route('purchases.index') }}"
            class="jlc-inv-link {{ $isPurchases ? 'is-active' : '' }}">
            <svg viewBox="0 0 24 24">
                <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" />
                <path d="M3 6h18" />
                <path d="M16 10a4 4 0 0 1-8 0" />
            </svg>
            Purchases
        </a>

        <a href="{{ route('purchases.suppliers.index') }}"
            class="jlc-inv-link {{ $isSuppliers ? 'is-active' : '' }}">
            <svg viewBox="0 0 24 24">
                <path d="M10 17h4V5H2v12h3" />
                <path d="M20 17h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5" />
                <path d="M14 17h1" />
                <circle cx="7.5" cy="17.5" r="2.5" />
                <circle cx="17.5" cy="17.5" r="2.5" />
            </svg>
            Suppliers
        </a>
    </nav>
</div>
