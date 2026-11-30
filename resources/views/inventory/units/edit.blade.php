<x-app-layout>

    <x-slot name="header">
        <h1>Edit Measurement Unit</h1>
        <p>Update measurement unit information.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            <form method="POST"
                action="{{ route('inventory.units.update', $unit) }}">

                @csrf
                @method('PATCH')

                @include('inventory.units._form')

            </form>
        </div>
    </div>
</x-app-layout>
