@php
$user = auth()->user();

// [label, icon file, route name, active pattern, owner only]
// A menu whose route does not exist yet shows a "not available" alert.
$menu = [
['Dashboard', 'icons_dashboard.png', 'dashboard', 'dashboard', true],
['Point Of Sale', 'icons_point-of-sale.png', 'pos.index', 'pos.*', false],
['Laundry', 'icons_laundry.png', 'laundry.index', 'laundry.*', false],
['Inventory Management', 'icons_inventory.png', 'inventory.items.index', 'inventory.*', true],
['Purchase Management', 'icons_purchase-tag.png', 'purchases.index', 'purchases.*', true],
['Finance Report', 'icons_finance.png', 'finance.index', 'finance.*', true],
['User Management', 'icons_user_man.png', 'users.index', 'users.*', true],
];

$initials = collect(preg_split('/\s+/', trim($user->name)))
->take(2)
->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
->implode('');
@endphp

<aside class="jlc-sidebar">
    <div class="jlc-brand">
        <img class="jlc-logo" src="{{ asset('icons/' . rawurlencode('partner_Company_Logo 2.png')) }}"
            alt="{{ \App\Models\AppSetting::getValue('business_name', "Junior's Laundry Cafe") }} logo">
        <span class="jlc-label">{{ \App\Models\AppSetting::getValue('business_name', "Junior's Laundry Cafe") }}</span>
        <button type="button" aria-label="Toggle sidebar" x-on:click="toggle()">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
    </div>

    <nav class="jlc-menu">
        @foreach ($menu as [$label, $icon, $route, $pattern, $ownerOnly])
        @continue($ownerOnly && ! $user->isOwner())

        <a href="{{ Route::has($route) ? route($route) : '#' }}"
            title="{{ $label }}"
            @class(['is-active'=> request()->routeIs($pattern), 'is-pos' => $route === 'pos.index'])
            @if (! Route::has($route)) x-on:click.prevent="$dispatch('unavailable', @js($label))" @endif>
            {{-- icons_laundry.png is black; the others are white --}}
            <img src="{{ asset('icons/' . $icon) }}" alt="" @class(['is-dark' => $icon === 'icons_laundry.png'])>
            <span class="jlc-label">{{ $label }}</span>
        </a>
        @endforeach

        <hr>

        <a href="{{ Route::has('settings.index') ? route('settings.index') : '#' }}"
            title="Settings"
            @class(['is-active'=> request()->routeIs('settings.*')])
            @if (! Route::has('settings.index')) x-on:click.prevent="$dispatch('unavailable', 'Settings')" @endif>
            <img src="{{ asset('icons/icons_settings.png') }}" alt="">
            <span class="jlc-label">Settings</span>
        </a>

        <a href="{{ Route::has('help.index') ? route('help.index') : '#' }}"
            title="Help"
            @class(['is-active'=> request()->routeIs('help.*')])
            @if (! Route::has('help.index')) x-on:click.prevent="$dispatch('unavailable', 'Help')" @endif>
            <img src="{{ asset('icons/icons_help.png') }}" alt="">
            <span class="jlc-label">Help</span>
        </a>
    </nav>

    <div class="jlc-user" x-data="{ open: false }" x-on:click.outside="open = false"
        x-on:keydown.escape.window="open = false">
        <div class="jlc-user-menu" x-show="open" x-cloak>
            {{-- Only Logout in the popover --}}
            <button type="button"
                x-on:click="open = false; $dispatch('open-modal', 'confirm-logout')">
                Log Out
            </button>
        </div>

        <button type="button" class="jlc-user-trigger" x-on:click="open = ! open" :aria-expanded="open">
            <span class="jlc-avatar">{{ $initials }}</span>
            <span class="jlc-label jlc-user-name">
                <strong>{{ $user->name }}</strong>
                <small>{{ $user->role?->role_name }}</small>
            </span>
            <span class="jlc-label jlc-caret">&#9650;</span>
        </button>
    </div>
</aside>

<x-modal name="confirm-logout" maxWidth="sm">
    <form method="POST" action="{{ route('logout') }}" class="p-6">
        @csrf

        <h2 class="text-lg font-semibold text-gray-900">Log out?</h2>
        <p class="mt-2 text-sm text-gray-600">
            You will need to sign in again to continue using the system.
        </p>

        <div class="mt-6 flex justify-end gap-3">
            <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
            <button type="submit" class="jlc-button">Log Out</button>
        </div>
    </form>
</x-modal>