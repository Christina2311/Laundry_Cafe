<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Service Consumables
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @include('inventory._navigation')

            <div class="mt-6">

                <a
                    href="{{ route('inventory.laundry-services.index') }}"
                    class="text-sm text-blue-600 hover:underline">
                    &larr; Back to Laundry Services
                </a>

            </div>

            @if(session('success'))
            <div class="mt-6 rounded bg-green-100 p-4 text-green-800">
                {{ session('success') }}
            </div>
            @endif

            @if($errors->any())
            <div class="mt-6 rounded bg-red-100 p-4 text-red-800">
                {{ $errors->first() }}
            </div>
            @endif

            <div class="mt-6 bg-white shadow-sm sm:rounded-lg p-6">

                <h3 class="text-lg font-semibold">
                    {{ $service->item_name }}
                </h3>

                <p class="mt-1 text-sm text-gray-500">

                    ₱{{ number_format($service->current_price, 2) }}

                    &middot;

                    @if($service->counts_as_load)
                    Per Load
                    @elseif($service->counts_as_piece)
                    Per Piece
                    @else
                    Additional Service
                    @endif

                </p>

                <p class="mt-3 text-sm text-gray-600">
                    Configure the inventory supplies consumed
                    whenever this laundry service is purchased.
                </p>

            </div>

            <div class="mt-6 bg-white shadow-sm sm:rounded-lg p-6">

                <h3 class="text-lg font-semibold mb-6">
                    Add Consumable
                </h3>

                <form
                    method="POST"
                    action="{{ route(
                        'inventory.laundry-services.consumables.store',
                        $service
                    ) }}">
                    @csrf

                    @include('inventory.service-consumables._form')

                </form>

            </div>

            <div class="mt-6 bg-white shadow-sm sm:rounded-lg p-6">

                <h3 class="text-lg font-semibold mb-6">
                    Configured Consumables
                </h3>

                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-gray-200">

                        <thead class="bg-gray-50">
                            <tr class="text-left text-xs font-semibold uppercase text-gray-600">

                                <th class="px-4 py-3">
                                    Inventory Item
                                </th>

                                <th class="px-4 py-3">
                                    Quantity Required
                                </th>

                                <th class="px-4 py-3">
                                    Current Stock
                                </th>

                                <th class="px-4 py-3">
                                    Actions
                                </th>

                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200">

                            @forelse($consumables as $consumable)

                            <tr class="text-sm text-gray-700">

                                <td class="px-4 py-4 font-medium">

                                    {{ $consumable->inventoryItem->item_name }}

                                    @unless($consumable->inventoryItem->is_active)
                                    <span class="text-xs text-red-600">
                                        (Inactive)
                                    </span>
                                    @endunless

                                </td>

                                <td class="px-4 py-4">

                                    {{ rtrim(rtrim($consumable->quantity_required, '0'), '.') }}

                                    {{ $consumable->unit->abbreviation }}

                                </td>

                                <td class="px-4 py-4">

                                    {{ rtrim(rtrim($consumable->inventoryItem->current_stock, '0'), '.') }}

                                    {{ $consumable->inventoryItem->baseUnit->abbreviation }}

                                </td>

                                <td class="px-4 py-4">

                                    <div class="flex items-center gap-3">

                                        <a
                                            href="{{ route(
                                                    'inventory.laundry-services.consumables.edit',
                                                    [$service, $consumable]
                                                ) }}"
                                            class="text-blue-600 hover:underline">
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="{{ route(
                                                    'inventory.laundry-services.consumables.destroy',
                                                    [$service, $consumable]
                                                ) }}"
                                            onsubmit="return confirm('Remove this consumable?')">
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="text-red-600 hover:underline">
                                                Remove
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                            @empty

                            <tr>
                                <td
                                    colspan="4"
                                    class="px-4 py-8 text-center text-sm text-gray-500">
                                    No consumables configured yet.
                                </td>
                            </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>

        </div>
    </div>

</x-app-layout>