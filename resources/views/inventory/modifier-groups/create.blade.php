<x-app-layout>
    <x-slot name="header">
        <h1>Create Modifier Group</h1>
        <p>Add a customization group to a café product.</p>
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
                    <span class="jlc-mode-badge is-create">New Modifier Group</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>New Modifier Group</h2>
                            <p>Attach customization options like Milk Type, Add-ons, or Sweetness Level.</p>
                        </div>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('inventory.modifier-groups.store') }}"
                        class="jlc-form-body">
                        @csrf

                        @include('inventory.modifier-groups._form')
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
