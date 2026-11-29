<x-app-layout>

    <x-slot name="header">
        <h1>Create Measurement Unit</h1>
        <p>Define a new unit for inventory tracking.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            <form method="POST"
                action="{{ route('inventory.units.store') }}">

                @csrf

                @include('inventory.units._form')

            </form>
        </div>
    </div>
</x-app-layout>
