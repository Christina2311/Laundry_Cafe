<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">
            Purchase Management — Edit Purchase
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white shadow-sm rounded-lg p-6">

                @include('purchases._navigation')

                <h3 class="text-lg font-semibold mb-6">
                    Edit Purchase #{{ $purchase->purchase_id }}
                </h3>

                <form method="POST"
                    action="{{ route('purchases.update', $purchase) }}">

                    @csrf
                    @method('PUT')

                    @include('purchases._form', [
                    'buttonText' => 'Update Purchase',
                    ])

                </form>

            </div>

        </div>
    </div>

</x-app-layout>