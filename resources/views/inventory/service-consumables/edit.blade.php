<x-app-layout>

    <x-slot name="header">
        <h1>Edit Service Consumable</h1>
        <p>Update the quantity and measurement unit of this consumable.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            @include('inventory._navigation')

            <div class="jlc-form-shell">
                <div class="jlc-form-topbar">
                    <a href="{{ route('inventory.laundry-services.consumables.index', $service) }}" class="jlc-back-link">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to Service Consumables
                    </a>
                    <span class="jlc-mode-badge">Editing Service Consumable</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>{{ $service->item_name }}</h2>
                            <p>Update how much inventory supply is deducted per unit of this service.</p>
                        </div>
                        <div class="jlc-form-meta">
                            <span class="jlc-meta-chip">{{ $consumable->inventoryItem->item_name }}</span>
                        </div>
                    </div>

                    <form
                        method="POST"
                        action="{{ route(
                            'inventory.laundry-services.consumables.update',
                            [$service, $consumable]
                        ) }}"
                        class="jlc-form-body">
                        @csrf
                        @method('PUT')

                        @include('inventory.service-consumables._form')

                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
