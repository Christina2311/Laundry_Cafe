<x-app-layout>

    <x-slot name="header">
        <h1>Edit Menu Item</h1>
        <p>Update the general product information for {{ $menuItem->menu_item_name }}.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            @include('inventory._navigation')

            <div class="jlc-form-shell">
                <div class="jlc-form-topbar">
                    <a href="{{ route('inventory.menu-items.index') }}" class="jlc-back-link">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to Menu Items
                    </a>
                    <span class="jlc-mode-badge">Editing Menu Item</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>{{ $menuItem->menu_item_name }}</h2>
                            <p>Update display name, category grouping, and menu description.</p>
                        </div>
                        <div class="jlc-form-meta">
                            <span class="jlc-meta-chip">{{ $menuItem->category }}</span>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('inventory.menu-items.update', $menuItem) }}"
                        class="jlc-form-body">

                        @csrf
                        @method('PUT')

                        @include('inventory.menu-items._form', [
                        'buttonText' => 'Update Menu Item',
                        ])

                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
