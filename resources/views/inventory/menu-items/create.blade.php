<x-app-layout>

    <x-slot name="header">
        <h1>Create Menu Item</h1>
        <p>Register a new café product.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            <form method="POST"
                action="{{ route('inventory.menu-items.store') }}">

                @csrf

                @include('inventory.menu-items._form', [
                'buttonText' => 'Create Menu Item',
                ])

            </form>
        </div>
    </div>
</x-app-layout>
