<x-app-layout>

    <x-slot name="header">
        <h1>Create User</h1>
        <p>Create an account and assign its system role.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            <form method="POST" action="{{ route('users.store') }}">

                @csrf

                @include('users._form')

            </form>
        </div>
    </div>
</x-app-layout>
