<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Purchase Management — Edit Supplier
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white shadow-sm sm:rounded-lg p-6">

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
    </div>

</x-app-layout>