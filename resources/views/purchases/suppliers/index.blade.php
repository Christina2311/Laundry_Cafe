<x-app-layout>

    <x-slot name="header">
        <h1>Purchase Management</h1>
        <p>Manage suppliers for inventory purchases.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            <div class="jlc-top-actions">
                <a href="{{ route('purchases.suppliers.create') }}" class="jlc-add">
                    + Add Supplier
                </a>
            </div>

            @include('purchases._navigation')

            {{-- Success Message --}}
            @if (session('success'))
            <div class="jlc-alert-success mb-4">
                {{ session('success') }}
            </div>
            @endif

            @error('search')
            <div class="jlc-alert-danger mb-4">
                {{ $message }}
            </div>
            @enderror

            {{-- Search --}}
            <form
                method="GET"
                action="{{ route('purchases.suppliers.index') }}"
                class="flex flex-wrap items-center gap-3 mb-5">

                <x-search-input placeholder="Search suppliers..." />

                <button type="submit">
                    Search
                </button>

                <a href="{{ route('purchases.suppliers.index') }}">
                    Reset
                </a>
            </form>

            {{-- Suppliers Table --}}
            <div class="overflow-x-auto">
                <table>
                    <thead>
                        <tr>
                            <th>Supplier Name</th>
                            <th>Contact Number</th>
                            <th>Address</th>
                            <th>Purchases</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($suppliers as $supplier)
                        <tr>
                            <td class="font-semibold text-slate-900">
                                {{ $supplier->supplier_name }}
                            </td>

                            <td>
                                {{ $supplier->contact_number ?? '—' }}
                            </td>

                            <td class="text-slate-600">
                                {{ $supplier->address ?? '—' }}
                            </td>

                            <td>
                                <span class="jlc-meta-chip">
                                    {{ $supplier->purchases_count }}
                                </span>
                            </td>

                            <td>
                                <a href="{{ route('purchases.suppliers.edit', $supplier) }}"
                                    class="text-blue-600">
                                    Edit
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="p-8 text-center text-slate-500">
                                No suppliers found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="mt-5">
                {{ $suppliers->links() }}
            </div>

        </div>
    </div>

</x-app-layout>
