<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Purchase Management
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white shadow-sm sm:rounded-lg p-6">

                @include('purchases._navigation')

                {{-- Success Message --}}
                @if (session('success'))
                <div class="mb-4 p-4 rounded-md
                                bg-green-100 text-green-700">
                    {{ session('success') }}
                </div>
                @endif

                {{-- Header --}}
                <div class="flex flex-wrap items-center
                            justify-between gap-4 mb-6">

                    <div>
                        <h3 class="text-lg font-semibold">
                            Suppliers
                        </h3>

                        <p class="text-sm text-gray-500">
                            Manage suppliers for inventory purchases.
                        </p>
                    </div>

                    <a href="{{ route('purchases.suppliers.create') }}"
                        class="inline-flex items-center px-4 py-2
                               bg-gray-800 text-white rounded-md
                               text-sm font-semibold hover:bg-gray-700">
                        + Add Supplier
                    </a>

                </div>

                {{-- Search --}}
                <form
                    method="GET"
                    action="{{ route('purchases.suppliers.index') }}"
                    class="flex flex-wrap items-center gap-3 mb-6">

                    <x-text-input
                        name="search"
                        type="text"
                        :value="$search"
                        placeholder="Search suppliers..."
                        class="w-full sm:w-80" />

                    <x-primary-button>
                        Search
                    </x-primary-button>

                    <a href="{{ route('purchases.suppliers.index') }}"
                        class="text-sm text-gray-600 hover:underline">
                        Reset
                    </a>

                </form>

                <x-input-error
                    :messages="$errors->get('search')"
                    class="mb-4" />

                {{-- Suppliers Table --}}
                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-gray-200">

                        <thead class="bg-gray-50">
                            <tr class="text-left text-xs font-semibold
                                       text-gray-600 uppercase">

                                <th class="px-4 py-3">
                                    Supplier Name
                                </th>

                                <th class="px-4 py-3">
                                    Contact Number
                                </th>

                                <th class="px-4 py-3">
                                    Address
                                </th>

                                <th class="px-4 py-3">
                                    Purchases
                                </th>

                                <th class="px-4 py-3">
                                    Actions
                                </th>

                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200">

                            @forelse ($suppliers as $supplier)

                            <tr class="text-sm text-gray-700">

                                <td class="px-4 py-4 font-medium">
                                    {{ $supplier->supplier_name }}
                                </td>

                                <td class="px-4 py-4">
                                    {{ $supplier->contact_number ?? '—' }}
                                </td>

                                <td class="px-4 py-4">
                                    {{ $supplier->address ?? '—' }}
                                </td>

                                <td class="px-4 py-4">
                                    {{ $supplier->purchases_count }}
                                </td>

                                <td class="px-4 py-4">

                                    <a href="{{ route('purchases.suppliers.edit', $supplier) }}"
                                        class="text-blue-600 hover:underline">
                                        Edit
                                    </a>

                                </td>

                            </tr>

                            @empty

                            <tr>
                                <td colspan="5"
                                    class="px-4 py-8 text-center text-gray-500">
                                    No suppliers found.
                                </td>
                            </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

                {{-- Pagination --}}
                <div class="mt-6">
                    {{ $suppliers->links() }}
                </div>

            </div>

        </div>
    </div>

</x-app-layout>