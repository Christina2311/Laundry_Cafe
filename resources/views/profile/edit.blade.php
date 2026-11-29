<x-app-layout>
    <x-slot name="header">
        <h1>Profile</h1>
        <p>Manage your account information and password.</p>
    </x-slot>

    <div class="jlc-page space-y-6">
        <div class="jlc-surface">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="jlc-surface">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>
    </div>
</x-app-layout>
