<x-app-layout>

    <x-slot name="header">
        <h1>Purchase Management</h1>
        <p>Update supplier details.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">

                @include('purchases._navigation')

                <h3 class="text-lg font-semibold mb-6">
                    Edit Supplier
                </h3>

                <form
                    method="POST"
                    action="{{ route('purchases.suppliers.update', $supplier) }}"
                    class="max-w-xl">
                    @csrf
                    @method('PUT')

                    @include('purchases.suppliers._form', [
                    'buttonText' => 'Update Supplier',
                    ])

                </form>
        </div>
    </div>

</x-app-layout>
