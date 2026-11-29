<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Create Laundry Service
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @include('inventory._navigation')

            <div class="mt-6 bg-white shadow-sm sm:rounded-lg p-6">

                <form
                    method="POST"
                    action="{{ route('inventory.laundry-services.store') }}">
                    @csrf

                    @include('inventory.laundry-services._form')
                </form>

            </div>

        </div>
    </div>

</x-app-layout>