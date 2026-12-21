<x-app-layout>

    <x-slot name="header">
        <h1>Create User</h1>
        <p>Create an account and assign its system role.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            <div class="jlc-form-shell">
                <div class="jlc-form-topbar">
                    <a href="{{ route('users.index') }}" class="jlc-back-link">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to Users
                    </a>
                    <span class="jlc-mode-badge is-create">New User</span>
                </div>

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>New User Account</h2>
                            <p>Set up account details, assign a position, and configure an initial password.</p>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('users.store') }}"
                        class="jlc-form-body">

                        @csrf

                        @include('users._form')

                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
