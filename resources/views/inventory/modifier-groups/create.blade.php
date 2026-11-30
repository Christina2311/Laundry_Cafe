<x-app-layout>
    <x-slot name="header">
        <h1>Create Modifier Group</h1>
        <p>Add a customization group to a café product.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            @include('inventory._navigation')

            <form
                method="POST"
                action="{{ route('inventory.modifier-groups.store') }}">
                @csrf

                @include('inventory.modifier-groups._form')
            </form>
        </div>
    </div>
</x-app-layout>
