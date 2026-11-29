<x-app-layout>

    <x-slot name="header">
        <h1>Create Inventory Item</h1>
        <p>Register a new cafe ingredient or laundry supply.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            <form method="POST"
                action="{{ route('inventory.items.store') }}">

                @csrf

                @include('inventory.items._form')

            </form>
        </div>
    </div>
</x-app-layout>
