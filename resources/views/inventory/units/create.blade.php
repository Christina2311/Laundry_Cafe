<x-app-layout>

    <x-slot name="header">
        <h1>Create Measurement Unit</h1>
        <p>Define a new unit for inventory tracking.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            @include('inventory._navigation')

            <div class="jlc-form-shell">
                <div class="jlc-form-topbar">
                    <a href="{{ route('inventory.units.index') }}" class="jlc-back-link">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to Units
                    </a>
                    <span class="jlc-mode-badge is-create">New Unit</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>New Measurement Unit</h2>
                            <p>Used for stock quantities, purchases, and recipe measurements.</p>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('inventory.units.store') }}"
                        class="jlc-form-body">

                        @csrf

                        @include('inventory.units._form')

                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
