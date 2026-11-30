<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">
            Purchase Management — New Purchase
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white shadow-sm rounded-lg p-6">

                @include('purchases._navigation')

                <h3 class="text-lg font-semibold mb-6">
                    New Purchase
                </h3>

                <form method="POST"
                    action="{{ route('purchases.store') }}">

                    @csrf

                    @include('purchases._form', [
                    'buttonText' => 'Save Purchase',
                    ])

                </form>

            </div>

        </div>
    </div>

</x-app-layout>