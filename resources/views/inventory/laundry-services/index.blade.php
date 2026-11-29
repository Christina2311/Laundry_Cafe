<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Laundry Services
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @include('inventory._navigation')

            @if(session('success'))
            <div class="mt-6 rounded bg-green-100 p-4 text-green-800">
                {{ session('success') }}
            </div>
            @endif

            @if($errors->any())
            <div class="mt-6 rounded bg-red-100 p-4 text-red-800">
                {{ $errors->first() }}
            </div>
            @endif

            <div class="mt-6 bg-white shadow-sm sm:rounded-lg p-6">

                <div class="flex flex-wrap items-center justify-between gap-4 mb-6">

                    <div>
                        <h3 class="text-lg font-semibold">
                            Laundry Service Management
                        </h3>

                        <p class="text-sm text-gray-500">
                            Manage laundry services, prices, and classifications.
                        </p>
                    </div>

                    <a
                        href="{{ route('inventory.laundry-services.create') }}"
                        class="rounded-md bg-gray-800 px-4 py-2 text-sm text-white hover:bg-gray-700">
                        Add Laundry Service
                    </a>

                </div>

                <form
                    method="GET"
                    class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">

                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Search services..."
                        class="rounded-md border-gray-300 text-sm">

                    <select
                        name="service_type"
                        class="rounded-md border-gray-300 text-sm">
                        <option value="">All Types</option>

                        <option value="load"
                            @selected(request('service_type')==='load' )>
                            Per Load
                        </option>

                        <option value="piece"
                            @selected(request('service_type')==='piece' )>
                            Per Piece
                        </option>

                        <option value="other"
                            @selected(request('service_type')==='other' )>
                            Additional Service
                        </option>
                    </select>

                    <select
                        name="status"
                        class="rounded-md border-gray-300 text-sm">
                        <option value="">All Statuses</option>

                        <option value="active"
                            @selected(request('status')==='active' )>
                            Active
                        </option>

                        <option value="inactive"
                            @selected(request('status')==='inactive' )>
                            Inactive
                        </option>
                    </select>

                    <div class="flex items-center gap-3">
                        <x-primary-button>
                            Filter
                        </x-primary-button>

                        <a
                            href="{{ route('inventory.laundry-services.index') }}"
                            class="text-sm text-gray-600 hover:underline">
                            Reset
                        </a>
                    </div>

                </form>

                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-gray-200">

                        <thead class="bg-gray-50">
                            <tr class="text-left text-xs font-semibold uppercase text-gray-600">
                                <th class="px-4 py-3">Service Name</th>
                                <th class="px-4 py-3">Price</th>
                                <th class="px-4 py-3">Type</th>
                                <th class="px-4 py-3">Consumables</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Actions</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200">

                            @forelse($services as $service)

                            <tr class="text-sm text-gray-700">

                                <td class="px-4 py-4 font-medium">
                                    {{ $service->item_name }}
                                </td>

                                <td class="px-4 py-4">
                                    ₱{{ number_format($service->current_price, 2) }}
                                </td>

                                <td class="px-4 py-4">
                                    @if($service->counts_as_load)
                                    Per Load
                                    @elseif($service->counts_as_piece)
                                    Per Piece
                                    @else
                                    Additional Service
                                    @endif
                                </td>

                                <td class="px-4 py-4">
                                    @if($service->service_consumables_count > 0)
                                    <span class="text-green-700">
                                        {{ $service->service_consumables_count }}
                                        configured
                                    </span>
                                    @else
                                    <span class="text-yellow-700">
                                        Not configured
                                    </span>
                                    @endif
                                </td>

                                <td class="px-4 py-4">
                                    @if($service->is_active)
                                    <span class="rounded-full bg-green-100 px-2 py-1 text-xs text-green-800">
                                        Active
                                    </span>
                                    @else
                                    <span class="rounded-full bg-gray-100 px-2 py-1 text-xs text-gray-700">
                                        Inactive
                                    </span>
                                    @endif
                                </td>

                                <td class="px-4 py-4">
                                    <div class="flex items-center gap-3">
                                        <a
                                            href="{{ route('inventory.laundry-services.consumables.index', $service) }}"
                                            class="text-blue-600 hover:underline">
                                            Consumables
                                        </a>
                                        <a
                                            href="{{ route('inventory.laundry-services.edit', $service) }}"
                                            class="text-blue-600 hover:underline">
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="{{ route('inventory.laundry-services.update-status', $service) }}">
                                            @csrf
                                            @method('PATCH')

                                            <input
                                                type="hidden"
                                                name="is_active"
                                                value="{{ $service->is_active ? 0 : 1 }}">

                                            <button
                                                type="submit"
                                                class="{{ $service->is_active ? 'text-red-600' : 'text-green-600' }} hover:underline">
                                                {{ $service->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>

                                    </div>
                                </td>

                            </tr>

                            @empty

                            <tr>
                                <td
                                    colspan="6"
                                    class="px-4 py-8 text-center text-sm text-gray-500">
                                    No laundry services found.
                                </td>
                            </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

                <div class="mt-6">
                    {{ $services->links() }}
                </div>

            </div>

        </div>
    </div>

</x-app-layout>