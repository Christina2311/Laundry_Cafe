<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">
            Edit Modifier Group
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

            @include('inventory._navigation')

            <div class="mt-6 max-w-2xl rounded-lg bg-white p-6 shadow-sm">

                <form
                    method="POST"
                    action="{{ route('inventory.modifier-groups.update', $group) }}">
                    @csrf
                    @method('PUT')

                    @include('inventory.modifier-groups._form')
                </form>

            </div>
        </div>
    </div>
</x-app-layout>