<x-app-layout>

    <x-slot name="header">
        <h1>Create Recipe</h1>
        <p>Create a recipe configuration for a café product.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            @include('inventory._navigation')

            <div class="jlc-form-shell">
                <div class="jlc-form-topbar">
                    <a href="{{ route('inventory.recipes.index') }}" class="jlc-back-link">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to Recipes
                    </a>
                    <span class="jlc-mode-badge is-create">New Recipe</span>
                </div>

                @if ($products->isEmpty())
                <div class="jlc-alert-warn">
                    Create a café product first.
                    <a href="{{ route('inventory.sellable-items.index') }}" class="font-semibold underline ml-1">
                        Manage Café Products
                    </a>
                </div>
                @else
                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>New Recipe</h2>
                            <p>Select a café product and name its recipe before adding ingredients.</p>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('inventory.recipes.store') }}"
                        class="jlc-form-body">

                        @csrf

                        @include('inventory.recipes._form', [
                        'buttonText' => 'Create Recipe',
                        ])

                    </form>
                </div>
                @endif
            </div>
        </div>
    </div>

</x-app-layout>
