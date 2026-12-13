<x-app-layout>

    <x-slot name="header">
        <h1>Edit Inventory Item</h1>
        <p>Update inventory item information and reorder level.</p>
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
                    <span class="jlc-mode-badge">Editing Item</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>{{ $item->item_name }}</h2>
                            <p>Modify the item details, unit, or low-stock threshold.</p>
                        </div>
                        <div class="jlc-form-meta">
                            <span class="jlc-meta-chip">
                                Stock: {{ rtrim(rtrim($item->current_stock, '0'), '.') }} {{ $item->baseUnit->abbreviation }}
                            </span>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('inventory.items.update', $item) }}"
                        class="jlc-form-body">

                        @csrf
                        @method('PATCH')

                        @include('inventory.items._form')

                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
