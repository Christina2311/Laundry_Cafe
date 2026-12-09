<x-app-layout>

    <x-slot name="header">
        <h1>Purchase Management</h1>
        <p>Add a new supplier.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">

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

</x-app-layout>
