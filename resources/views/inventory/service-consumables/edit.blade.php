<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Edit Service Consumable
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @include('inventory._navigation')

            <div class="mt-6 bg-white shadow-sm sm:rounded-lg p-6">

                <h3 class="text-lg font-semibold">
                    {{ $service->item_name }}
                </h3>

                <p class="mt-1 mb-6 text-sm text-gray-500">
                    Update the quantity and measurement unit
                    of this consumable.
                </p>

                <form
                    method="POST"
                    action="{{ route(
                        'inventory.laundry-services.consumables.update',
                        [$service, $consumable]
                    ) }}">
                    @csrf
                    @method('PUT')

                    @include('inventory.service-consumables._form')

                </form>

            </div>

        </div>
    </div>

</x-app-layout>