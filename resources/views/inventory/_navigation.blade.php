@php
$tabs = [
[
'label' => 'Inventory Items',
'route' => 'inventory.items.index',
'patterns' => ['inventory.items.*'],
],
[
'label' => 'Categories',
'route' => 'inventory.categories.index',
'patterns' => ['inventory.categories.*'],
],
[
'label' => 'Measurement Units',
'route' => 'inventory.units.index',
'patterns' => ['inventory.units.*'],
],
[
'label' => 'Unit Conversions',
'route' => 'inventory.conversions.index',
'patterns' => ['inventory.conversions.*'],
],
[
'label' => 'Stock History',
'route' => 'inventory.movements.index',
'patterns' => ['inventory.movements.*'],
],
[
'label' => 'Low Stock Monitoring',
'route' => 'inventory.low-stock.index',
'patterns' => ['inventory.low-stock.*'],
],
[
'label' => 'Menu Items',
'route' => 'inventory.menu-items.index',
'patterns' => ['inventory.menu-items.*'],
],
[
'label' => 'Café Products',
'route' => 'inventory.sellable-items.index',
'patterns' => ['inventory.sellable-items.*'],
],
[
'label' => 'Recipes',
'route' => 'inventory.recipes.index',
'patterns' => ['inventory.recipes.*'],
],
[
'label' => 'Modifier Groups',
'route' => 'inventory.modifier-groups.index',
'patterns' => [
'inventory.modifier-groups.*',
'inventory.modifier-options.*',
],
],
[
'label' => 'Laundry Services',
'route' => 'inventory.laundry-services.index',
'patterns' => ['inventory.laundry-services.*'],
],
];
@endphp

<nav aria-label="Inventory navigation"
    class="mb-6 rounded-xl border border-gray-200 bg-gray-50 p-2">

    <div class="flex flex-wrap items-center gap-2">

        @foreach ($tabs as $tab)

        @php
        $isActive = request()->routeIs(...$tab['patterns']);
        @endphp

        <a href="{{ route($tab['route']) }}"
            @if ($isActive) aria-current="true" @endif
            @class([ 'inline-flex items-center justify-center' , 'whitespace-nowrap rounded-lg px-4 py-2.5' , 'text-sm font-medium transition-colors duration-200' , 'focus-visible:outline focus-visible:outline-2' , 'focus-visible:outline-offset-2 focus-visible:outline-[#173547]' , 'bg-[#173547] text-white shadow-sm'=> $isActive,

            'text-gray-600 hover:bg-gray-200 hover:text-[#173547]' => !$isActive,
            ])>

            {{ $tab['label'] }}

        </a>

        @endforeach

    </div>

</nav>