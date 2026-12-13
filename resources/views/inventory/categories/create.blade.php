<x-app-layout>

    <x-slot name="header">
        <h1>Create Inventory Category</h1>
        <p>Create a category to organize inventory items.</p>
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
                    <span class="jlc-mode-badge is-create">New Category</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>New Category</h2>
                            <p>Group related cafe ingredients or laundry supplies.</p>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('inventory.categories.store') }}"
                        class="jlc-form-body">

                        @csrf

                        @include('inventory.categories._form')

                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
