<x-app-layout>

    <x-slot name="header">
        <h1>Edit User</h1>
        <p>Update account information and access permissions.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            <form method="POST"
                action="{{ route('users.update', $user) }}">

                @csrf
                @method('PATCH')

                @include('users._form')

            </form>
        </div>
    </div>
</x-app-layout>
