@php
    $groups = [
        'stock' => [
            'label' => 'Stock & Supplies',
            'tabs' => [
                [
                    'label' => 'Inventory Items',
                    'route' => 'inventory.items.index',
                    'patterns' => ['inventory.items.*'],
                    'icon' => 'M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z',
                ],
                [
                    'label' => 'Categories',
                    'route' => 'inventory.categories.index',
                    'patterns' => ['inventory.categories.*'],
                    'icon' => 'M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82zM7 7h.01',
                ],
                [
                    'label' => 'Units',
                    'route' => 'inventory.units.index',
                    'patterns' => ['inventory.units.*'],
                    'icon' => 'M3 6h18M3 12h12M3 18h18',
                ],
                [
                    'label' => 'Conversions',
                    'route' => 'inventory.conversions.index',
                    'patterns' => ['inventory.conversions.*'],
                    'icon' => 'M16 3l4 4-4 4M20 7H4M8 21l-4-4 4-4M4 17h16',
                ],
                [
                    'label' => 'Stock History',
                    'route' => 'inventory.movements.index',
                    'patterns' => ['inventory.movements.*'],
                    'icon' => 'M12 8v4l3 3M3.05 11a9 9 0 1 1 .5 4m-.5 5v-5h5',
                ],
                [
                    'label' => 'Low Stock',
                    'route' => 'inventory.low-stock.index',
                    'patterns' => ['inventory.low-stock.*'],
                    'icon' => 'M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0zM12 9v4M12 17h.01',
                ],
            ],
        ],
        'menu' => [
            'label' => 'Menu & Services',
            'tabs' => [
                [
                    'label' => 'Menu Items',
                    'route' => 'inventory.menu-items.index',
                    'patterns' => ['inventory.menu-items.*'],
                    'icon' => 'M4 19.5A2.5 2.5 0 0 1 6.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z',
                ],
                [
                    'label' => 'Café Products',
                    'route' => 'inventory.sellable-items.index',
                    'patterns' => ['inventory.sellable-items.*', 'inventory.product-setup.*'],
                    'icon' => 'M18 8h1a4 4 0 0 1 0 8h-1M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8zM6 1v3M10 1v3M14 1v3',
                ],
                [
                    'label' => 'Recipes',
                    'route' => 'inventory.recipes.index',
                    'patterns' => ['inventory.recipes.*'],
                    'icon' => 'M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2M9 12h6M9 16h6',
                ],
                [
                    'label' => 'Modifiers',
                    'route' => 'inventory.modifier-groups.index',
                    'patterns' => ['inventory.modifier-groups.*', 'inventory.modifier-options.*'],
                    'icon' => 'M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6',
                ],
                [
                    'label' => 'Laundry Services',
                    'route' => 'inventory.laundry-services.index',
                    'patterns' => ['inventory.laundry-services.*'],
                    'icon' => 'M3 6h18v14H3zM12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
                ],
            ],
        ],
    ];

    $activeGroup = 'stock';
    foreach ($groups as $key => $group) {
        foreach ($group['tabs'] as $tab) {
            if (request()->routeIs(...$tab['patterns'])) {
                $activeGroup = $key;
                break 2;
            }
        }
    }
@endphp

<nav aria-label="Inventory navigation" class="jlc-inv-bar" x-data="{ group: '{{ $activeGroup }}' }">
    <div class="jlc-inv-switcher" role="tablist" aria-label="Inventory section">
        @foreach ($groups as $key => $group)
            <button type="button" role="tab"
                :aria-selected="group === '{{ $key }}'"
                :class="{ 'is-active': group === '{{ $key }}' }"
                x-on:click="group = '{{ $key }}'">
                {{ $group['label'] }}
            </button>
        @endforeach
    </div>

    <div class="jlc-inv-divider" aria-hidden="true"></div>

    @foreach ($groups as $key => $group)
        <div class="jlc-inv-tabs" x-show="group === '{{ $key }}'" @if ($activeGroup !== $key) x-cloak @endif>
            @foreach ($group['tabs'] as $tab)
                @php $isActive = request()->routeIs(...$tab['patterns']); @endphp
                <a href="{{ route($tab['route']) }}"
                    @if ($isActive) aria-current="true" @endif
                    @class(['jlc-inv-link', 'is-active' => $isActive])>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $tab['icon'] }}" /></svg>
                    <span>{{ $tab['label'] }}</span>
                </a>
            @endforeach
        </div>
    @endforeach
</nav>
