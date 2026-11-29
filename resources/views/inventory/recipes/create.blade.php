<x-app-layout>

    <x-slot name="header">
        <h1>Create Recipe</h1>
        <p>Create a recipe configuration for a café product.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            @if ($products->isEmpty())

            <div class="rounded-md bg-yellow-50 p-4 text-sm text-yellow-700">

                Create a café product first.

                <a href="{{ route('inventory.sellable-items.index') }}"
                    class="font-semibold underline">
                    Manage Café Products
                </a>

            </div>

            @else

            <form method="POST"
                action="{{ route('inventory.recipes.store') }}">

                @csrf

                @include('inventory.recipes._form', [
                'buttonText' => 'Create Recipe',
                ])

            </form>

            @endif
        </div>
    </div>
</x-app-layout>
