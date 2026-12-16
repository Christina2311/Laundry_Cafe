<x-app-layout>

    <x-slot name="header">
        <h1>Recipe Management</h1>
        <p>Manage recipe configurations for automatic ingredient consumption.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            <div class="jlc-top-actions">
                <a href="{{ route('inventory.product-setup.create') }}"
                    class="jlc-add">
                    + Quick Product Setup
                </a>
                <a href="{{ route('inventory.recipes.create', [ 'item_id' => request('item_id'), ]) }}"
                    class="jlc-btn-secondary">
                    + Add Recipe Only
                </a>
            </div>

            @include('inventory._navigation')

            {{-- Actions --}}

            {{-- Success Message --}}
            @if (session('success'))

            <div class="mb-4 rounded-md bg-green-50 p-4 text-sm text-green-700">
                {{ session('success') }}
            </div>

            @endif

            {{-- Validation Errors --}}
            @if ($errors->any())

            <div class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-700">

                @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
                @endforeach

            </div>

            @endif

            {{-- Filters --}}
            <form method="GET"
                action="{{ route('inventory.recipes.index') }}"
                class="mb-6 flex flex-wrap items-center gap-3">

                <x-search-input placeholder="Search recipe or product..." />

                <select name="item_id" aria-label="Products"
                    class="rounded-md border-gray-300">
                    <option value="">
                        All Products
                    </option>

                    @foreach ($products as $product)

                    <option
                        value="{{ $product->item_id }}"
                        @selected(request('item_id')==$product->item_id)>

                        {{ $product->item_name }}

                    </option>

                    @endforeach
                </select>

                <select name="status" aria-label="Statuses"
                    class="rounded-md border-gray-300">
                    <option value="">
                        All Statuses
                    </option>

                    <option value="active"
                        @selected(request('status')==='active' )>
                        Active
                    </option>

                    <option value="inactive"
                        @selected(request('status')==='inactive' )>
                        Inactive
                    </option>
                </select>

                <x-primary-button>Filter</x-primary-button>

                <a href="{{ route('inventory.recipes.index') }}"
                    class="text-sm text-gray-600 hover:underline">
                    Reset
                </a>
            </form>

            <p class="mb-3 text-sm text-gray-500">
                {{ $recipes->total() }} recipe(s) found.
            </p>

            {{-- Recipes Table --}}
            <div class="overflow-x-auto">

                <table class="min-w-full divide-y divide-gray-200 text-sm">

                    <thead class="bg-gray-50">

                        <tr>
                            <th class="px-4 py-3 text-left">
                                Recipe Name
                            </th>

                            <th class="px-4 py-3 text-left">
                                Café Product
                            </th>

                            <th class="px-4 py-3 text-center">
                                Ingredients
                            </th>

                            <th class="px-4 py-3 text-left">
                                Status
                            </th>

                            <th class="px-4 py-3 text-left">
                                Actions
                            </th>
                        </tr>

                    </thead>

                    <tbody class="divide-y divide-gray-200">

                        @forelse ($recipes as $recipe)

                        <tr class="hover:bg-gray-50">

                            <td class="px-4 py-3 font-medium">
                                {{ $recipe->recipe_name }}
                            </td>

                            <td class="px-4 py-3">

                                {{ $recipe->sellableItem->item_name }}

                                @if (
                                !$recipe->sellableItem->is_active
                                || !$recipe->sellableItem->menuItem?->is_active
                                )

                                <p class="mt-1 text-xs text-red-600">
                                    Product unavailable
                                </p>

                                @endif

                            </td>

                            <td class="px-4 py-3 text-center">

                                {{ $recipe->ingredients_count }}

                                @if ($recipe->ingredients_count === 0)

                                <p class="mt-1 text-xs text-yellow-700">
                                    Not configured
                                </p>

                                @endif

                            </td>

                            <td class="px-4 py-3">

                                @if ($recipe->is_active)

                                <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-medium text-green-700">
                                    Active
                                </span>

                                @else

                                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700">
                                    Inactive
                                </span>

                                @endif

                            </td>

                            <td class="px-4 py-3">

                                <div class="flex items-center gap-3">

                                    <a href="{{ route('inventory.recipes.edit', $recipe) }}"
                                        class="font-medium text-blue-600 hover:underline">
                                        Edit
                                    </a>
                                    <a href="{{ route('inventory.recipes.ingredients.index', $recipe) }}"
                                        class="font-medium text-blue-600 hover:underline">

                                        Ingredients

                                    </a>

                                    <x-archive-button
                                        :action="route('inventory.recipes.update-status', $recipe)"
                                        :active="(bool) $recipe->is_active"
                                        :name="$recipe->recipe_name"
                                        :note="$recipe->is_active ? null : 'Restoring a recipe also sets any other active recipe for this product to Inactive.'" />

                                </div>

                            </td>

                        </tr>

                        @empty

                        <tr>

                            <td colspan="5"
                                class="px-4 py-10 text-center text-gray-500">
                                No recipes found.
                            </td>

                        </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            <div class="mt-6">
                {{ $recipes->links() }}
            </div>

            <div class="mt-6 rounded-md bg-blue-50 p-4 text-sm text-blue-700">

                Only one active recipe is allowed per café product.
                Recipes must contain valid ingredients before
                activation. Recipe configuration does not
                deduct inventory stock.

            </div>
        </div>
    </div>
</x-app-layout>
