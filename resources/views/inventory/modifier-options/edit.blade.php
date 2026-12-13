<x-app-layout>

    <x-slot name="header">
        <h1>Edit Modifier Option</h1>
        <p>Update the option name and additional price.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            @include('inventory._navigation')

            <div class="jlc-form-shell">
                <div class="jlc-form-topbar">
                    <a href="{{ route('inventory.modifier-groups.options.index', $group) }}" class="jlc-back-link">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to Modifier Options
                    </a>
                    <span class="jlc-mode-badge">Editing Modifier Option</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>{{ $option->option_name }}</h2>
                            <p>Group: {{ $group->group_name }}</p>
                        </div>
                        <div class="jlc-form-meta">
                            <span class="jlc-meta-chip">{{ $group->sellableItem->item_name }}</span>
                        </div>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('inventory.modifier-groups.options.update', [$group, $option]) }}"
                        class="jlc-form-body">
                        @csrf
                        @method('PUT')

                        @include('inventory.modifier-options._form')
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
