<x-app-layout>

    <x-slot name="header">
        <h1>Edit Menu Item</h1>
        <p>Update the general product information for {{ $menuItem->menu_item_name }}.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            <form method="POST"
                action="{{ route('inventory.menu-items.update', $menuItem) }}">

                @csrf
                @method('PUT')

                @include('inventory.menu-items._form', [
                'buttonText' => 'Update Menu Item',
                ])

            </form>
        </div>
    </div>
</x-app-layout>
