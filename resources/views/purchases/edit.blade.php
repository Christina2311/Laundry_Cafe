<x-app-layout>

    <x-slot name="header">
        <h1>Purchase Management</h1>
        <p>Update a pending purchase.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">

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

</x-app-layout>
