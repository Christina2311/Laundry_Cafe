<x-app-layout>

    <x-slot name="header">
        <h1>Edit Inventory Category</h1>
        <p>Update the category information.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            <form method="POST"
                action="{{ route('inventory.categories.update', $category) }}">

                @csrf
                @method('PATCH')

                @include('inventory.categories._form')

            </form>
        </div>
    </div>
</x-app-layout>
