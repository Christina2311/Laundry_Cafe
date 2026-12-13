<x-app-layout>

    <x-slot name="header">
        <h1>Edit Recipe</h1>
        <p>Update the recipe configuration for a café product.</p>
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
                    <span class="jlc-mode-badge">Editing Recipe</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>{{ $recipe->recipe_name }}</h2>
                            <p>Update the recipe name and configuration.</p>
                        </div>
                        <div class="jlc-form-meta">
                            <span class="jlc-meta-chip">{{ $recipe->sellableItem->item_name }}</span>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('inventory.recipes.update', $recipe) }}"
                        class="jlc-form-body">

                        @csrf
                        @method('PUT')

                        @include('inventory.recipes._form', [
                        'buttonText' => 'Update Recipe',
                        ])

                    </form>
                </div>
            </div>
        </div>
    </div>

</x-app-layout>
