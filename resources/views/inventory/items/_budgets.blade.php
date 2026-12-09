{{-- Area budgets and stock counts --}}
<div class="mb-4 grid grid-cols-1 gap-4 lg:grid-cols-2">

    @foreach ($budgets as $budget)

    <div x-data="{ editing: false }"
        class="rounded-xl border border-[#d4cfc9] p-4 shadow-sm">

        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-[#142630]">
                    {{ $budget['label'] }} Budget
                </h3>
                <p class="text-xs font-semibold text-[#948577]">
                    {{ $budget['period_label'] }}
                </p>
            </div>

            <div class="text-right">
                @if (! $budget['is_set'])
                <p class="text-lg font-bold text-gray-500">Not set</p>
                @elseif ($budget['is_over'])
                <p class="text-xl font-bold text-[#9b3a20]">
                    ₱{{ number_format(abs($budget['left']), 2) }} over
                </p>
                @else
                <p class="text-xl font-bold text-[#142630]">
                    ₱{{ number_format($budget['left'], 2) }} left
                </p>
                @endif
            </div>
        </div>

        <div class="my-3 h-2.5 overflow-hidden rounded-full bg-[#e6e1db]">
            <div class="h-full rounded-full {{ $budget['is_over'] ? 'bg-[#9b3a20]' : 'bg-[#19374b]' }}"
                style="width: {{ $budget['percent'] }}%"></div>
        </div>

        <div class="flex items-center justify-between text-sm font-semibold text-[#142630]">
            <span>₱{{ number_format($budget['used'], 2) }} used</span>
            <span>Total: ₱{{ number_format($budget['amount'], 2) }}</span>
        </div>

        @if ($budget['is_over'])
        <p class="mt-3 rounded-lg bg-yellow-100 px-3 py-2 text-xs font-bold text-yellow-800">
            ⚠ Over budget. Purchases can still be saved.
        </p>
        @endif

        <div class="mt-3">
            <button type="button" x-show="!editing" x-on:click="editing = true"
                class="text-sm text-blue-600 hover:underline">
                Edit budget
            </button>

            <form x-show="editing" x-cloak method="POST"
                action="{{ route('inventory.budgets.update', $budget['area']) }}"
                class="flex flex-wrap items-center gap-2">
                @csrf
                @method('PATCH')

                <label for="period_{{ $budget['area'] }}" class="text-sm text-gray-600">
                    Budget period
                </label>

                <select id="period_{{ $budget['area'] }}" name="period" required
                    class="rounded-md border-gray-300 text-sm">
                    <option value="weekly" @selected($budget['period'] === 'weekly')>Weekly (Mon–Sun)</option>
                    <option value="monthly" @selected($budget['period'] === 'monthly')>Monthly</option>
                </select>

                <label for="amount_{{ $budget['area'] }}" class="text-sm text-gray-600">
                    Amount per period (₱)
                </label>

                <input id="amount_{{ $budget['area'] }}" name="amount" type="number"
                    min="0" max="9999999999.99" step="0.01" required
                    value="{{ number_format($budget['amount'], 2, '.', '') }}"
                    class="w-32 rounded-md border-gray-300 text-sm">

                <x-primary-button>Save</x-primary-button>

                <button type="button" x-on:click="editing = false"
                    class="text-sm text-gray-600 hover:underline">
                    Cancel
                </button>
            </form>
        </div>
    </div>

    @endforeach

</div>

<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    @foreach ([
        ['Total Items', $counts['total'], 'border-t-[#19374b]'],
        ['Low Stock', $counts['low'], 'border-t-yellow-600'],
        ['Out of Stock', $counts['out'], 'border-t-[#9b3a20]'],
        ['Categories', $counts['categories'], 'border-t-[#19374b]'],
    ] as [$label, $value, $border])
    <div class="rounded-lg border border-t-[3px] border-gray-200 {{ $border }} px-4 py-3">
        <p class="text-xs font-bold uppercase tracking-wide text-[#948577]">{{ $label }}</p>
        <p class="text-right text-2xl font-bold text-[#142630]">{{ $value }}</p>
    </div>
    @endforeach
</div>
