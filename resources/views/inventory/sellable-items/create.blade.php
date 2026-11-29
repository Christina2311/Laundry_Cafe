<x-app-layout>

    <x-slot name="header">
        <h1>Create Café Product</h1>
        <p>Configure a café product and its selling price.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            @if ($menuItems->isEmpty())

            <div class="rounded-md bg-yellow-50 p-4 text-sm text-yellow-700">

                Create or activate a menu item first.

                <a href="{{ route('inventory.menu-items.index') }}"
                    class="font-semibold underline">
                    Manage Menu Items
                </a>

            </div>

            @else

            <form method="POST"
                action="{{ route('inventory.sellable-items.store') }}">

                @csrf

                @include('inventory.sellable-items._form', [
                'buttonText' => 'Create Product',
                ])

            </form>

            @endif
        </div>
    </div>
</x-app-layout>
