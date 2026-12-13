<x-app-layout>

    <x-slot name="header">
        <h1>Edit User</h1>
        <p>Update account information and access permissions.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            <div class="jlc-form-shell">
                <div class="jlc-form-topbar">
                    <a href="{{ route('users.index') }}" class="jlc-back-link">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to Users
                    </a>
                    <span class="jlc-mode-badge">Editing User</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>{{ $user->name }}</h2>
                            <p>{{ $user->email }}</p>
                        </div>
                        <div class="jlc-form-meta">
                            <span class="jlc-meta-chip">{{ $user->role?->role_name ?? 'Unassigned' }}</span>
                            <span @class(['jlc-status', 'is-active' => $user->is_active])>
                                {{ $user->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('users.update', $user) }}"
                        class="jlc-form-body">

                        @csrf
                        @method('PATCH')

                        @include('users._form')

                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
