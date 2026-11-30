<x-app-layout>
    <x-slot name="header">
        <h1>Edit Modifier Group</h1>
        <p>Update the modifier group details.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            @include('inventory._navigation')

            <form
                method="POST"
                action="{{ route('inventory.modifier-groups.update', $group) }}">
                @csrf
                @method('PUT')

                @include('inventory.modifier-groups._form')
            </form>
        </div>
    </div>
</x-app-layout>
