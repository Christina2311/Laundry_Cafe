<x-app-layout>

    <x-slot name="header">
        <h1>Purchase Management</h1>
        <p>Record a new purchase.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">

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

</x-app-layout>
