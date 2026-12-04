<x-app-layout>

    <x-slot name="header">
        <h1>Edit Recipe</h1>
        <p>Update the recipe configuration for a café product.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface jlc-surface-narrow">

            <form method="POST"
                action="{{ route('inventory.recipes.update', $recipe) }}">

                @csrf
                @method('PUT')

                @include('inventory.recipes._form', [
                'buttonText' => 'Update Recipe',
                ])

            </form>

        </div>
    </div>

</x-app-layout>