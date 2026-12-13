<x-app-layout>

    <x-slot name="header">
        <h1>Edit Purchase #{{ $purchase->purchase_id }}</h1>
        <p>Update purchase details and line items before receiving stock.</p>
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
                    <span class="jlc-mode-badge">Editing Purchase</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>Edit Purchase #{{ $purchase->purchase_id }}</h2>
                            <p>Modify source details, quantities, or unit costs while pending.</p>
                        </div>
                        <div class="jlc-form-meta">
                            <span class="jlc-meta-chip">
                                {{ $purchase->purchase_date->format('M d, Y h:i A') }}
                            </span>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('purchases.update', $purchase) }}"
                        class="jlc-form-body">

                        @csrf
                        @method('PUT')

                        @include('purchases._form', [
                        'buttonText' => 'Update Purchase',
                        ])

                    </form>
                </div>
            </div>
        </div>
    </div>

</x-app-layout>
