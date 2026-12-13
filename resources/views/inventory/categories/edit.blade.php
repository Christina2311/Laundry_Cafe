<x-app-layout>

    <x-slot name="header">
        <h1>Edit Inventory Category</h1>
        <p>Update the category information.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            @include('inventory._navigation')

            <div class="jlc-form-shell">
                <div class="jlc-form-topbar">
                    <a href="{{ route('inventory.categories.index') }}" class="jlc-back-link">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to Categories
                    </a>
                    <span class="jlc-mode-badge">Editing Category</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>{{ $category->category_name }}</h2>
                            <p>Update the category name and optional description.</p>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('inventory.categories.update', $category) }}"
                        class="jlc-form-body">

                        @csrf
                        @method('PATCH')

                        @include('inventory.categories._form')

                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
