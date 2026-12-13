<x-app-layout>

    <x-slot name="header">
        <h1>Create Café Product</h1>
        <p>Configure a café product and its selling price.</p>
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
                    <span class="jlc-mode-badge is-create">New Café Product</span>
                </div>

                @if ($menuItems->isEmpty())
                <div class="jlc-alert-warn">
                    Create or activate a menu item first.
                    <a href="{{ route('inventory.menu-items.index') }}" class="font-semibold underline ml-1">
                        Manage Menu Items
                    </a>
                </div>
                @else
                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>New Café Product</h2>
                            <p>Link to a menu item and set its POS selling price.</p>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('inventory.sellable-items.store') }}"
                        class="jlc-form-body">

                        @csrf

                        @include('inventory.sellable-items._form', [
                        'buttonText' => 'Create Product',
                        ])

                    </form>
                </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
