<x-modal name="confirm-logout" maxWidth="sm">
    <form method="POST" action="{{ route('logout') }}" class="p-6">
        @csrf

        <h2 class="text-lg font-semibold text-gray-900">Log out?</h2>
        <p class="mt-2 text-base text-gray-600">
            You will need to sign in again to continue using the system.
        </p>

        <div class="mt-6 flex justify-end gap-3">
            <x-secondary-button class="!text-base !normal-case !tracking-normal" x-on:click="$dispatch('close')">Cancel</x-secondary-button>
            <button type="submit" class="jlc-button !text-base">Log Out</button>
        </div>
    </form>
</x-modal>
