<x-app-layout>

    <x-slot name="header">
        <h1>Edit Café Product</h1>
        <p>Update the product name and selling price for {{ $item->item_name }}.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            @include('inventory._navigation')

            <div class="jlc-form-shell">
                <div class="jlc-form-topbar">
                    <a href="{{ route('inventory.sellable-items.index') }}" class="jlc-back-link">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to Café Products
                    </a>
                    <span class="jlc-mode-badge">Editing Café Product</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>{{ $item->item_name }}</h2>
                            <p>Update the sellable product name or POS price.</p>
                        </div>
                        <div class="jlc-form-meta">
                            <span class="jlc-meta-chip">₱{{ number_format($item->current_price, 2) }}</span>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('inventory.sellable-items.update', $item) }}"
                        class="jlc-form-body">

                        @csrf
                        @method('PUT')

                        @include('inventory.sellable-items._form', [
                        'buttonText' => 'Update Product',
                        ])

                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
