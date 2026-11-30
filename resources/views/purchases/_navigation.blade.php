<div class="flex flex-wrap items-center gap-6 border-b pb-4 mb-6">

    <a href="{{ route('purchases.index') }}"
        @class([ 'text-sm' , 'font-semibold text-blue-600'=>
        request()->routeIs(
        'purchases.index',
        'purchases.create',
        'purchases.show',
        'purchases.edit'
        ),
        'text-gray-600 hover:underline' =>
        !request()->routeIs(
        'purchases.index',
        'purchases.create',
        'purchases.show',
        'purchases.edit'
        ),
        ])>
        Purchases
    </a>

    <a href="{{ route('purchases.suppliers.index') }}"
        @class([ 'text-sm' , 'font-semibold text-blue-600'=>
        request()->routeIs('purchases.suppliers.*'),
        'text-gray-600 hover:underline' =>
        !request()->routeIs('purchases.suppliers.*'),
        ])>
        Suppliers
    </a>

</div>