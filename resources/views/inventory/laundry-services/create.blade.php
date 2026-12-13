<x-app-layout>

    <x-slot name="header">
        <h1>Create Laundry Service</h1>
        <p>Add a laundry service and its price.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            @include('inventory._navigation')

            <div class="jlc-form-shell">
                <div class="jlc-form-topbar">
                    <a href="{{ route('inventory.laundry-services.index') }}" class="jlc-back-link">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to Laundry Services
                    </a>
                    <span class="jlc-mode-badge is-create">New Laundry Service</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>New Laundry Service</h2>
                            <p>Configure pricing and whether the service counts per load, per piece, or as an add-on.</p>
                        </div>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('inventory.laundry-services.store') }}"
                        class="jlc-form-body">
                        @csrf

                        @include('inventory.laundry-services._form')
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
