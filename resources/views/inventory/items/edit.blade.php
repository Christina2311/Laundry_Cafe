<x-app-layout>

    <x-slot name="header">
        <h1>Edit Inventory Item</h1>
        <p>Update inventory item information and reorder level.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            <form method="POST"
                action="{{ route('inventory.items.update', $item) }}">

                @csrf
                @method('PATCH')

                @include('inventory.items._form')

            </form>
        </div>
    </div>
</x-app-layout>
