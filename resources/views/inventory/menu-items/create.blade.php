<x-app-layout>

    <x-slot name="header">
        <h1>Create Menu Item</h1>
        <p>Register a new café product.</p>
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
                    <span class="jlc-mode-badge is-create">New Menu Item</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>New Menu Item</h2>
                            <p>Define the parent menu item before adding variants and pricing.</p>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('inventory.menu-items.store') }}"
                        class="jlc-form-body">

                        @csrf

                        @include('inventory.menu-items._form', [
                        'buttonText' => 'Create Menu Item',
                        ])

                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
