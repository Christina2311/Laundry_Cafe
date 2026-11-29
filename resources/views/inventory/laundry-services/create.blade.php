<x-app-layout>

    <x-slot name="header">
        <h1>Create Laundry Service</h1>
        <p>Add a laundry service and its price.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            @include('inventory._navigation')

            <form
                method="POST"
                action="{{ route('inventory.laundry-services.store') }}">
                @csrf

                @include('inventory.laundry-services._form')
            </form>
        </div>
    </div>
</x-app-layout>
