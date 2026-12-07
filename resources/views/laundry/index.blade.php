@php
    use App\Services\LaundryOrderService;

    $methods = ['cash' => 'Cash', 'gcash' => 'GCash', 'maya' => 'Maya', 'bank_transfer' => 'Bank Transfer'];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1>Laundry</h1>
        <p>Collect payment and update the status of laundry orders.</p>
    </x-slot>

    <div class="jlc-page" x-data="laundryPage()">
        <div class="jlc-surface jlc-laundry">

            {{-- Summary --}}
            <div class="jlc-role-cards">
                <article class="jlc-role-card">
                    <h2>Unpaid Orders</h2>
                    <strong>{{ $summary['unpaid_count'] }}</strong>
                </article>
                <article class="jlc-role-card">
                    <h2>To Collect</h2>
                    <strong>&#8369; {{ number_format($summary['unpaid_total'], 2) }}</strong>
                </article>
                <article class="jlc-role-card">
                    <h2>In Progress</h2>
                    <strong>{{ $summary['in_progress'] }}</strong>
                </article>
                <article class="jlc-role-card">
                    <h2>Ready for Pickup</h2>
                    <strong>{{ $summary['ready'] }}</strong>
                </article>
            </div>

            {{-- Search and Filters --}}
            <form method="GET" action="{{ route('laundry.index') }}" class="mb-6 flex flex-wrap items-center gap-3">
                <x-search-input placeholder="Search customer, tag or order number" />

                <select name="view" aria-label="Show" class="rounded-md border-gray-300">
                    @foreach ($views as $value => $label)
                        <option value="{{ $value }}" @selected($filters['view'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>

                <x-primary-button>Filter</x-primary-button>

                <a href="{{ route('laundry.index') }}" class="text-sm text-gray-600 hover:underline">Reset</a>
            </form>

            {{-- Laundry Table --}}
            <section class="jlc-table-card">
                <header>
                    <h2>Laundry Orders</h2>
                    <p>Unpaid orders can be paid here. An order can only be claimed after it is paid.</p>
                </header>

                <div class="jlc-table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Tag</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th class="jlc-money">Total</th>
                                <th class="jlc-actions-cell">Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($orders as $laundry)
                                @php
                                    $order = $laundry->order;
                                    $number = str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT);
                                    $cancelled = $order->order_status === 'cancelled';
                                    $paid = LaundryOrderService::isPaid($order);
                                    $unpaid = LaundryOrderService::isUnpaid($order);
                                    $next = $cancelled ? null : LaundryOrderService::next($laundry);
                                    $status = $laundry->laundry_status;
                                @endphp

                                <tr>
                                    <td>#{{ $number }}</td>

                                    <td>{{ $laundry->customer_name }}</td>

                                    <td>{{ $laundry->basket_tag ?: '—' }}</td>

                                    <td>{{ $laundry->service_mode === 'self_service' ? 'Self Service' : 'Drop Off' }}</td>

                                    <td>
                                        <span @class([
                                            'jlc-status',
                                            'is-active' => $status === 'claimed',
                                            'is-progress' => $status === 'ready_for_pickup',
                                            'is-waiting' => in_array($status, ['pending', 'washing', 'drying', 'folding'], true),
                                        ])>{{ LaundryOrderService::label($status) }}</span>
                                    </td>

                                    <td>
                                        @if ($cancelled)
                                            <span class="jlc-status">Cancelled</span>
                                        @elseif ($unpaid)
                                            <span class="jlc-status">Unpaid</span>
                                        @elseif ($paid)
                                            <span class="jlc-pay-{{ $order->payment->payment_method }}">
                                                Paid &middot; {{ $methods[$order->payment->payment_method] ?? ucfirst($order->payment->payment_method) }}
                                            </span>
                                        @else
                                            <span class="jlc-status is-waiting">{{ ucfirst($order->payment->payment_status) }}</span>
                                        @endif
                                    </td>

                                    <td class="jlc-money">&#8369; {{ number_format((float) $order->total_amount, 2) }}</td>

                                    <td class="jlc-actions-cell">
                                        @if (! $unpaid && ! $next)
                                            <span class="jlc-pay-note">{{ $cancelled ? 'Cancelled' : 'Done' }}</span>
                                        @endif

                                        <div class="jlc-actions">
                                            @if ($unpaid)
                                                <button type="button" class="jlc-row-action is-primary"
                                                    x-on:click="openPayment(@js([
                                                        'action' => route('laundry.pay', $order),
                                                        'number' => $number,
                                                        'customer' => $laundry->customer_name,
                                                        'tag' => $laundry->basket_tag,
                                                        'total' => (string) $order->total_amount,
                                                    ]))">
                                                    Collect Payment
                                                </button>
                                            @endif

                                            @if ($next === 'claimed' && ! $paid && $laundry->service_mode === 'self_service')
                                                {{-- Self service: paying closes the order, so Collect Payment is the only action --}}
                                            @elseif ($next === 'claimed' && ! $paid)
                                                <button type="button" class="jlc-row-action" disabled
                                                    title="Collect payment first">
                                                    Mark as Claimed
                                                </button>
                                            @elseif ($next === 'claimed')
                                                <button type="button" class="jlc-row-action"
                                                    x-on:click="$dispatch('open-modal', 'claim-{{ $laundry->laundry_order_id }}')">
                                                    Mark as Claimed
                                                </button>

                                                <x-modal :name="'claim-' . $laundry->laundry_order_id" maxWidth="sm">
                                                    <form method="POST" action="{{ route('laundry.status', $laundry) }}"
                                                        class="whitespace-normal p-6 text-left">
                                                        @csrf
                                                        @method('PATCH')

                                                        <input type="hidden" name="from" value="{{ $status }}">

                                                        <h2 class="text-lg font-semibold text-gray-900">Mark as claimed?</h2>

                                                        <p class="mt-2 text-sm font-normal text-gray-600">
                                                            <strong>Order #{{ $number }}</strong>
                                                            @if ($laundry->basket_tag) &middot; Basket Tag {{ $laundry->basket_tag }} @endif
                                                            will be released to {{ $laundry->customer_name }}.
                                                            The basket tag can then be used again. This cannot be undone.
                                                        </p>

                                                        <div class="mt-6 flex justify-end gap-3">
                                                            <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
                                                            <button type="submit" class="jlc-button">Mark as Claimed</button>
                                                        </div>
                                                    </form>
                                                </x-modal>
                                            @elseif ($next)
                                                <form method="POST" action="{{ route('laundry.status', $laundry) }}">
                                                    @csrf
                                                    @method('PATCH')

                                                    <input type="hidden" name="from" value="{{ $status }}">

                                                    <button type="submit" class="jlc-row-action">
                                                        Mark as {{ LaundryOrderService::label($next) }}
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="jlc-table-empty">No laundry orders found.</td>
                                </tr>
                            @endforelse

                            {{-- Blank rows keep the table the same height --}}
                            @for ($i = max($orders->count(), 1); $i < $orders->perPage(); $i++)
                                <tr><td colspan="8"></td></tr>
                            @endfor
                        </tbody>
                    </table>
                </div>

                <x-dashboard.pager :paginator="$orders">
                    <span class="jlc-pages">
                        @foreach ($orders->onEachSide(1)->linkCollection()->slice(1, -1) as $link)
                            @if ($link['url'])
                                <a href="{{ $link['url'] }}" @class(['is-current' => $link['active']])>{{ $link['label'] }}</a>
                            @else
                                <span>&hellip;</span>
                            @endif
                        @endforeach
                    </span>
                </x-dashboard.pager>
            </section>
        </div>

        {{-- Collect payment popup. One popup is shared by every row. --}}
        <x-modal name="collect-payment" maxWidth="sm">
            <form method="POST" :action="order ? order.action : ''" class="whitespace-normal p-6 text-left"
                x-on:submit="submitting = true">
                @csrf

                <input type="hidden" name="payment_method" :value="method">

                <h2 class="text-lg font-semibold text-gray-900">Collect Payment</h2>

                <p class="mt-1 text-sm font-normal text-gray-600"
                    x-text="order ? 'Order #' + order.number + ' · ' + order.customer + (order.tag ? ' · ' + order.tag : '') : ''"></p>

                <div class="jlc-totals mt-4">
                    <div class="jlc-total"><span>Total</span><span x-text="peso(totalCents)"></span></div>
                </div>

                <div class="jlc-segment mt-4">
                    <button type="button" :class="{ 'is-active': method === 'cash' }"
                        x-on:click="setMethod('cash')">Cash</button>
                    <button type="button" :class="{ 'is-active': method === 'gcash' }"
                        x-on:click="setMethod('gcash')">GCash</button>
                </div>

                <div class="jlc-fields mt-4" x-show="method === 'cash'">
                    <label>Amount Received
                        <input type="number" name="amount_received" min="0" step="0.01" inputmode="decimal"
                            placeholder="₱ 0.00" x-model="received" :disabled="method !== 'cash'"
                            class="mt-1 block w-full rounded-md border-gray-300 text-sm font-normal">
                    </label>
                    <div class="jlc-change"><strong>Change</strong><span x-text="peso(changeCents)"></span></div>
                </div>

                <div class="jlc-fields mt-4" x-show="method === 'gcash'">
                    <label>GCash Reference Number (4 digits)
                        <input type="text" name="gcash_reference" inputmode="numeric" maxlength="4"
                            autocomplete="off" placeholder="0000" x-model="reference"
                            x-on:input="cleanReference()" :disabled="method !== 'gcash'"
                            class="mt-1 block w-full rounded-md border-gray-300 text-sm font-normal">
                    </label>
                </div>

                <label class="jlc-confirm mt-3" x-show="method === 'gcash'">
                    <input type="checkbox" name="gcash_confirmed" value="1" x-model="confirmed"
                        :disabled="method !== 'gcash'">
                    I confirmed that the GCash payment was received.
                </label>

                <div class="mt-6 flex justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
                    <button type="submit" class="jlc-button" :disabled="!canSubmit">Collect Payment</button>
                </div>
            </form>
        </x-modal>
    </div>

    @push('alerts')
        @if (session('success'))
            <x-alert type="success" title="Success" :message="session('success')" />
        @endif

        @if ($errors->any())
            <x-alert type="error" title="Action not completed" :message="$errors->first()" :timeout="0" />
        @endif
    @endpush
</x-app-layout>
