<x-app-layout>

    <x-slot name="header">
        <h1>New Purchase</h1>
        <p>Record a new inventory purchase from a supplier or store.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            @include('purchases._navigation')

            <div class="jlc-form-shell is-wide">
                <div class="jlc-form-topbar">
                    <a href="{{ route('purchases.index') }}" class="jlc-back-link">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to Purchases
                    </a>
                    <span class="jlc-mode-badge is-create">New Purchase</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>Create Purchase Order</h2>
                            <p>Select the purchase source, date, and add the purchased inventory items.</p>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('purchases.store') }}"
                        class="jlc-form-body">

                        @csrf

                        @include('purchases._form', [
                        'buttonText' => 'Save Purchase',
                        ])

                    </form>
                </div>
            </div>
        </div>
    </div>

</x-app-layout>
