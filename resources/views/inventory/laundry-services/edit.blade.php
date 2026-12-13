<x-app-layout>

    <x-slot name="header">
        <h1>Edit Laundry Service</h1>
        <p>Update the laundry service details.</p>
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
                    <span class="jlc-mode-badge">Editing Laundry Service</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>{{ $service->item_name }}</h2>
                            <p>Update service title, pricing, and billing classification.</p>
                        </div>
                        <div class="jlc-form-meta">
                            <span class="jlc-meta-chip">₱{{ number_format($service->current_price, 2) }}</span>
                        </div>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('inventory.laundry-services.update', $service) }}"
                        class="jlc-form-body">
                        @csrf
                        @method('PUT')

                        @include('inventory.laundry-services._form')
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
