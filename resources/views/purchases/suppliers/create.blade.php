<x-app-layout>

    <x-slot name="header">
        <h1>Add Supplier</h1>
        <p>Register a new supplier for inventory purchases.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            @include('purchases._navigation')

            <div class="jlc-form-shell">
                <div class="jlc-form-topbar">
                    <a href="{{ route('purchases.suppliers.index') }}" class="jlc-back-link">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to Suppliers
                    </a>
                    <span class="jlc-mode-badge is-create">New Supplier</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>New Supplier</h2>
                            <p>Add supplier contact details and business address.</p>
                        </div>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('purchases.suppliers.store') }}"
                        class="jlc-form-body">
                        @csrf

                        @include('purchases.suppliers._form', [
                        'buttonText' => 'Save Supplier',
                        ])

                    </form>
                </div>
            </div>
        </div>
    </div>

</x-app-layout>
