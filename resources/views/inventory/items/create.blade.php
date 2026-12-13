<x-app-layout>

    <x-slot name="header">
        <h1>Create Inventory Item</h1>
        <p>Register a new cafe ingredient or laundry supply.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            @include('inventory._navigation')

            <div class="jlc-form-shell">
                <div class="jlc-form-topbar">
                    <a href="{{ route('inventory.items.index') }}" class="jlc-back-link">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to Inventory Items
                    </a>
                    <span class="jlc-mode-badge is-create">New Item</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>New Inventory Item</h2>
                            <p>Define item name, category, base measurement unit, and reorder threshold.</p>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('inventory.items.store') }}"
                        class="jlc-form-body">

                        @csrf

                        @include('inventory.items._form')

                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
