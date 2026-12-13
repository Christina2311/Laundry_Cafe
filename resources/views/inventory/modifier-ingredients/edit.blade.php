<x-app-layout>

    <x-slot name="header">
        <h1>Edit Modifier Ingredient</h1>
        <p>Update the ingredient quantity and unit.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            @include('inventory._navigation')

            <div class="jlc-form-shell">
                <div class="jlc-form-topbar">
                    <a href="{{ route('inventory.modifier-options.ingredients.index', $option) }}" class="jlc-back-link">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to Modifier Ingredients
                    </a>
                    <span class="jlc-mode-badge">Editing Modifier Ingredient</span>
                </div>

                @if ($errors->any())
                <div class="jlc-alert-danger mb-4">
                    @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                    @endforeach
                </div>
                @endif

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>{{ $option->option_name }}</h2>
                            <p>{{ $option->modifierGroup->sellableItem->item_name }}</p>
                        </div>
                        <div class="jlc-form-meta">
                            <span class="jlc-meta-chip">{{ $ingredient->inventoryItem->item_name }}</span>
                        </div>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('inventory.modifier-options.ingredients.update', [$option, $ingredient]) }}"
                        class="jlc-form-body">

                        @csrf
                        @method('PUT')

                        @include('inventory.modifier-ingredients._form')

                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
