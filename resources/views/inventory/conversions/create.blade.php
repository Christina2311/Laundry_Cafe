<x-app-layout>

    <x-slot name="header">
        <h1>Create Unit Conversion</h1>
        <p>Define how a measurement unit converts into an inventory item's base unit.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            @include('inventory._navigation')

            <div class="jlc-form-shell">
                <div class="jlc-form-topbar">
                    <a href="{{ route('inventory.conversions.index') }}" class="jlc-back-link">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to Conversions
                    </a>
                    <span class="jlc-mode-badge is-create">New Conversion</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>New Unit Conversion</h2>
                            <p>Configure a purchase or recipe unit conversion factor.</p>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('inventory.conversions.store') }}"
                        class="jlc-form-body">

                        @csrf

                        @include('inventory.conversions._form')

                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
