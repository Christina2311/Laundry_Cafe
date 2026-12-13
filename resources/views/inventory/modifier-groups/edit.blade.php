<x-app-layout>
    <x-slot name="header">
        <h1>Edit Modifier Group</h1>
        <p>Update the modifier group details.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            @include('inventory._navigation')

            <div class="jlc-form-shell">
                <div class="jlc-form-topbar">
                    <a href="{{ route('inventory.modifier-groups.index') }}" class="jlc-back-link">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to Modifier Groups
                    </a>
                    <span class="jlc-mode-badge">Editing Modifier Group</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>{{ $group->group_name }}</h2>
                            <p>Update the group name or whether an option selection is required.</p>
                        </div>
                        <div class="jlc-form-meta">
                            <span class="jlc-meta-chip">{{ $group->sellableItem->item_name }}</span>
                        </div>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('inventory.modifier-groups.update', $group) }}"
                        class="jlc-form-body">
                        @csrf
                        @method('PUT')

                        @include('inventory.modifier-groups._form')
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
