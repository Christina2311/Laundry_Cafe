<x-app-layout>

    <x-slot name="header">
        <h1>Edit Service Consumable</h1>
        <p>Update the quantity and measurement unit of this consumable.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            @include('inventory._navigation')

            <h3 class="text-lg font-semibold">
                {{ $service->item_name }}
            </h3>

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
</x-app-layout>
