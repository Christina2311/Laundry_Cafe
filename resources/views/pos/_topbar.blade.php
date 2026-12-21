{{-- Full-screen POS has no sidebar. Only the links needed while selling are shown. --}}
@php
    $user = auth()->user();
    $businessName = \App\Models\AppSetting::getValue('business_name', "Junior's Laundry Cafe");

    // [label, icon file, route name, owner only]
    $links = [
        ['Dashboard', 'icons_dashboard.png', 'dashboard', true],
        ['Laundry Queue', 'icons_laundry.png', 'laundry.index', false],
        ['Help', 'icons_help.png', 'help.index', false],
    ];

    $initials = collect(preg_split('/\s+/', trim($user->name)))
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<header class="jlc-pos-bar">
    <img class="jlc-pos-bar-logo" src="{{ asset('icons/' . rawurlencode('partner_Company_Logo 2.png')) }}" alt="{{ $businessName }} logo">
    <h1>Point of Sale</h1>

    <nav class="jlc-pos-bar-links" aria-label="Other modules">
        @foreach ($links as [$label, $icon, $route, $ownerOnly])
            @continue($ownerOnly && ! $user->isOwner())
            <a href="{{ route($route) }}" title="{{ $label }}">
                <img src="{{ asset('icons/' . $icon) }}" alt="" @class(['is-dark' => $icon === 'icons_laundry.png'])>
                <span>{{ $label }}</span>
            </a>
        @endforeach
    </nav>

    <button type="button" class="jlc-pos-mobile-cart-btn" title="Current Order"
        :aria-label="'Open current order, ' + itemCount + (itemCount === 1 ? ' item' : ' items')"
        x-on:click="cartOpen = true">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 3h3l2.6 12.2a1.5 1.5 0 0 0 1.5 1.2h8.9a1.5 1.5 0 0 0 1.5-1.2L21 7H6" /><circle cx="9.5" cy="20" r="1.3" /><circle cx="17.5" cy="20" r="1.3" /></svg>
        <span class="jlc-pos-count-badge" x-show="itemCount" x-text="itemCount > 99 ? '99+' : itemCount" x-cloak></span>
    </button>

    <div class="jlc-pos-bar-user" x-data="{ open: false }" x-on:click.outside="open = false"
        x-on:keydown.escape.window="open = false">
        <button type="button" x-on:click="open = ! open" :aria-expanded="open" aria-label="Account menu" title="{{ $user->name }}">
            <span class="jlc-avatar">{{ $initials }}</span>
        </button>
        <div class="jlc-user-menu" x-show="open" x-cloak>
            <p><strong>{{ $user->name }}</strong><small>{{ $user->role?->role_name }}</small></p>
            <a href="{{ route('settings.index') }}">Settings</a>
            <button type="button" x-on:click="open = false; $dispatch('open-modal', 'confirm-logout')">Log Out</button>
        </div>
    </div>
</header>
