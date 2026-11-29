<x-app-layout>

    <x-slot name="header">
        <h1>Edit Modifier Option</h1>
        <p>Update the option name and additional price.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            @include('inventory._navigation')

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
</x-app-layout>
