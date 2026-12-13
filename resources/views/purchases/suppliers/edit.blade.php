<x-app-layout>

    <x-slot name="header">
        <h1>Edit Supplier</h1>
        <p>Update supplier contact details and address.</p>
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
                    <span class="jlc-mode-badge">Editing Supplier</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>{{ $supplier->supplier_name }}</h2>
                            <p>Modify contact number or business address.</p>
                        </div>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('purchases.suppliers.update', $supplier) }}"
                        class="jlc-form-body">
                        @csrf
                        @method('PUT')

                        @include('purchases.suppliers._form', [
                        'buttonText' => 'Update Supplier',
                        ])

                    </form>
                </div>
            </div>
        </div>
    </div>

</x-app-layout>
