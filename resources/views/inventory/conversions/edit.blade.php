<x-app-layout>

    <x-slot name="header">
        <h1>Edit Unit Conversion</h1>
        <p>Update the conversion factor. Conversions already in use cannot be modified.</p>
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
                    <span class="jlc-mode-badge">Editing Conversion</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>{{ $conversion->inventoryItem->item_name }}</h2>
                            <p>Adjust how {{ $conversion->fromUnit->unit_name }} converts into the base unit.</p>
                        </div>
                        <div class="jlc-form-meta">
                            <span class="jlc-meta-chip">
                                {{ $conversion->fromUnit->abbreviation }} &rarr; {{ $conversion->inventoryItem->baseUnit->abbreviation }}
                            </span>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('inventory.conversions.update', $conversion) }}"
                        class="jlc-form-body">

                        @csrf
                        @method('PATCH')

                        @include('inventory.conversions._form')

                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
