<x-app-layout>

    <x-slot name="header">
        <h1>Edit Café Product</h1>
        <p>Update the product name and selling price for {{ $item->item_name }}.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            <form method="POST"
                action="{{ route('inventory.sellable-items.update', $item) }}">

                @csrf
                @method('PUT')

                @include('inventory.sellable-items._form', [
                'buttonText' => 'Update Product',
                ])

            </form>
        </div>
    </div>
</x-app-layout>
