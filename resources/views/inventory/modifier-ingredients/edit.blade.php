<x-app-layout>

    <x-slot name="header">
        <h1>Edit Modifier Ingredient</h1>
        <p>Update the ingredient quantity and unit.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">
            @include('inventory._navigation')

            <div class="mb-6">

                <h3 class="text-lg font-semibold">
                    {{ $option->option_name }}
                </h3>

                <p class="text-sm text-gray-500">
                    {{ $option->modifierGroup->sellableItem->item_name }}
                </p>

            </div>

            @if ($errors->any())

            <div class="mb-5 rounded bg-red-100 p-3 text-red-800">

                @foreach ($errors->all() as $error)

                <p>{{ $error }}</p>

                @endforeach

            </div>

            @endif

            <form
                method="POST"
                action="{{ route('inventory.modifier-options.ingredients.update', [$option, $ingredient]) }}">

                @csrf
                @method('PUT')

                @include('inventory.modifier-ingredients._form')

            </form>
        </div>
    </div>
</x-app-layout>
