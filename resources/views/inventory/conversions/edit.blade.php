<x-app-layout>

    <x-slot name="header">
        <h1>Edit Unit Conversion</h1>
        <p>Update the conversion factor. Conversions already in use cannot be modified.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            <form method="POST"
                action="{{ route('inventory.conversions.update', $conversion) }}">

                @csrf
                @method('PATCH')

                @include('inventory.conversions._form')

            </form>
        </div>
    </div>
</x-app-layout>
