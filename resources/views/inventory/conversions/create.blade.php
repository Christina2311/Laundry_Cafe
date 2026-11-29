<x-app-layout>

    <x-slot name="header">
        <h1>Create Unit Conversion</h1>
        <p>Define how a measurement unit converts into an inventory item's base unit.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            <form method="POST"
                action="{{ route('inventory.conversions.store') }}">

                @csrf

                @include('inventory.conversions._form')

            </form>
        </div>
    </div>
</x-app-layout>
