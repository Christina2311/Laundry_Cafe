<x-app-layout>

    <x-slot name="header">
        <h1>Create Inventory Category</h1>
        <p>Create a category to organize inventory items.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            <form method="POST"
                action="{{ route('inventory.categories.store') }}">

                @csrf

                @include('inventory.categories._form')

            </form>
        </div>
    </div>
</x-app-layout>
