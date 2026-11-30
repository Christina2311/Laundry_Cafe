<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Purchase Management — Add Supplier
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white shadow-sm sm:rounded-lg p-6">

                @include('purchases._navigation')

                <h3 class="text-lg font-semibold mb-6">
                    Add Supplier
                </h3>

                <form
                    method="POST"
                    action="{{ route('purchases.suppliers.store') }}"
                    class="max-w-xl">
                    @csrf

                    @include('purchases.suppliers._form', [
                    'buttonText' => 'Save Supplier',
                    ])

                </form>

            </div>

        </div>
    </div>

</x-app-layout>