<x-app-layout>

    <x-slot name="header">
        <h1>Edit Measurement Unit</h1>
        <p>Update measurement unit information.</p>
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
                    <span class="jlc-mode-badge">Editing Unit</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>{{ $unit->unit_name }}</h2>
                            <p>Update the unit name or shorthand abbreviation.</p>
                        </div>
                        <div class="jlc-form-meta">
                            <span class="jlc-meta-chip">{{ $unit->abbreviation }}</span>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('inventory.units.update', $unit) }}"
                        class="jlc-form-body">

                        @csrf
                        @method('PATCH')

                        @include('inventory.units._form')

                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
