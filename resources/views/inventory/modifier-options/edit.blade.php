<x-app-layout>

    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">
            Edit Modifier Option
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

            @include('inventory._navigation')

            <div class="mt-6 max-w-2xl rounded-lg bg-white p-6 shadow-sm">

                <div class="mb-6">

                    <h3 class="text-lg font-semibold">
                        {{ $group->group_name }}
                    </h3>

                    <p class="text-sm text-gray-500">
                        {{ $group->sellableItem->item_name }}
                    </p>

                </div>

                <form
                    method="POST"
                    action="{{ route('inventory.modifier-groups.options.update', [$group, $option]) }}">
                    @csrf
                    @method('PUT')

                    @include('inventory.modifier-options._form')
                </form>

            </div>

        </div>
    </div>

</x-app-layout>