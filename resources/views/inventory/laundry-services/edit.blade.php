<x-app-layout>

    <x-slot name="header">
        <h1>Edit Laundry Service</h1>
        <p>Update the laundry service details.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            @include('inventory._navigation')

            <form
                method="POST"
                action="{{ route('inventory.laundry-services.update', $service) }}">
                @csrf
                @method('PUT')

                @include('inventory.laundry-services._form')
            </form>
        </div>
    </div>
</x-app-layout>
