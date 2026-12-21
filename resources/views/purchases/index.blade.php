<x-app-layout>

    <x-slot name="header">
        <h1>Purchase Management</h1>
        <p>Manage inventory purchases, receiving, and supplier records.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            <div class="jlc-top-actions">
                <a href="{{ route('purchases.create') }}" class="jlc-add">
                    + New Purchase
                </a>
            </div>

            @include('purchases._navigation')

            @if (session('success'))
            <div class="jlc-alert-success mb-4">
                {{ session('success') }}
            </div>
            @endif

            @if ($errors->any())
            <div class="jlc-alert-danger mb-4">
                {{ $errors->first() }}
            </div>
            @endif

            @include('purchases._budgets')

            {{-- Summary KPIs --}}
            <div class="jlc-kpi-grid mb-5">
                <div class="jlc-kpi-card is-hero">
                    <div class="jlc-kpi-head">
                        <div>
                            <span class="jlc-kpi-label">Received Value</span>
                            <p class="jlc-kpi-sub">Filtered total</p>
                        </div>
                        <span class="jlc-kpi-icon">
                            <svg viewBox="0 0 24 24"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        </span>
                    </div>
                    <strong class="jlc-kpi-value">₱{{ number_format($filteredSummary['received_total'], 2) }}</strong>
                    <span class="jlc-kpi-meta">Received orders only</span>
                </div>

                <a href="{{ route('purchases.index') }}"
                    class="jlc-kpi-link {{ empty($filters['status']) ? 'is-active-kpi' : '' }}">
                    <div class="jlc-kpi-card is-blue">
                        <div class="jlc-kpi-head">
                            <div>
                                <span class="jlc-kpi-label">Matching Records</span>
                                <p class="jlc-kpi-sub">Current view</p>
                            </div>
                            <span class="jlc-kpi-icon">
                                <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h8"/></svg>
                            </span>
                        </div>
                        <strong class="jlc-kpi-value">{{ number_format($filteredSummary['count']) }}</strong>
                        <span class="jlc-kpi-meta">Show all purchases</span>
                    </div>
                </a>

                <a href="{{ route('purchases.index', ['status' => 'pending']) }}"
                    class="jlc-kpi-link {{ ($filters['status'] ?? '') === 'pending' ? 'is-active-kpi' : '' }}">
                    <div class="jlc-kpi-card is-amber">
                        <div class="jlc-kpi-head">
                            <div>
                                <span class="jlc-kpi-label">Pending</span>
                                <p class="jlc-kpi-sub">Awaiting receipt</p>
                            </div>
                            <span class="jlc-kpi-icon">
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            </span>
                        </div>
                        <strong class="jlc-kpi-value">{{ number_format($summary['pending'] ?? 0) }}</strong>
                        <span class="jlc-kpi-meta">Show pending only</span>
                    </div>
                </a>

                <a href="{{ route('purchases.index', ['status' => 'received']) }}"
                    class="jlc-kpi-link {{ ($filters['status'] ?? '') === 'received' ? 'is-active-kpi' : '' }}">
                    <div class="jlc-kpi-card is-emerald">
                        <div class="jlc-kpi-head">
                            <div>
                                <span class="jlc-kpi-label">Received</span>
                                <p class="jlc-kpi-sub">Stock added</p>
                            </div>
                            <span class="jlc-kpi-icon">
                                <svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>
                            </span>
                        </div>
                        <strong class="jlc-kpi-value">{{ number_format($summary['received'] ?? 0) }}</strong>
                        <span class="jlc-kpi-meta">Show received only</span>
                    </div>
                </a>

                <a href="{{ route('purchases.index', ['status' => 'cancelled']) }}"
                    class="jlc-kpi-link {{ ($filters['status'] ?? '') === 'cancelled' ? 'is-active-kpi' : '' }}">
                    <div class="jlc-kpi-card is-rose">
                        <div class="jlc-kpi-head">
                            <div>
                                <span class="jlc-kpi-label">Cancelled</span>
                                <p class="jlc-kpi-sub">Voided orders</p>
                            </div>
                            <span class="jlc-kpi-icon">
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>
                            </span>
                        </div>
                        <strong class="jlc-kpi-value">{{ number_format($summary['cancelled'] ?? 0) }}</strong>
                        <span class="jlc-kpi-meta">Show cancelled only</span>
                    </div>
                </a>
            </div>

            {{-- Filters --}}
            <form method="GET"
                action="{{ route('purchases.index') }}"
                class="jlc-purchase-filters mb-5">

                <div class="jlc-field">
                    <label for="search" class="jlc-field-label">Search</label>
                    <input
                        id="search"
                        name="search"
                        type="text"
                        class="jlc-control"
                        placeholder="ID, receipt or source"
                        value="{{ $filters['search'] ?? '' }}">
                </div>

                <div class="jlc-field">
                    <label for="status" class="jlc-field-label">Status</label>
                    <select id="status" name="status" class="jlc-control">
                        <option value="">All Statuses</option>
                        @foreach (['pending', 'received', 'cancelled'] as $status)
                        <option value="{{ $status }}"
                            @selected(($filters['status'] ?? '') === $status)>
                            {{ ucfirst($status) }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="jlc-field">
                    <label for="source_type" class="jlc-field-label">Source Type</label>
                    <select id="source_type" name="source_type" class="jlc-control">
                        <option value="">All Sources</option>
                        @foreach (['supplier', 'store', 'other'] as $source)
                        <option value="{{ $source }}"
                            @selected(($filters['source_type'] ?? '') === $source)>
                            {{ ucfirst($source) }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="jlc-field">
                    <label for="date_from" class="jlc-field-label">From Date</label>
                    <input
                        id="date_from"
                        name="date_from"
                        type="date"
                        class="jlc-control"
                        value="{{ $filters['date_from'] ?? '' }}">
                </div>

                <div class="jlc-field">
                    <label for="date_to" class="jlc-field-label">To Date</label>
                    <input
                        id="date_to"
                        name="date_to"
                        type="date"
                        class="jlc-control"
                        value="{{ $filters['date_to'] ?? '' }}">
                </div>

                <div class="jlc-purchase-filter-actions">
                    <button type="submit">Filter</button>
                    <a href="{{ route('purchases.index') }}">Reset</a>
                </div>
            </form>

            {{-- Table --}}
            <div class="overflow-x-auto">
                <table>
                    <thead>
                        <tr>
                            <th>Purchase ID</th>
                            <th>Receipt No.</th>
                            <th>Date</th>
                            <th>Source</th>
                            <th>Items</th>
                            <th>Total Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($purchases as $purchase)
                        <tr>
                            <td class="font-semibold font-mono">
                                #{{ $purchase->purchase_id }}
                            </td>

                            <td>
                                {{ $purchase->receipt_number ?? '—' }}
                            </td>

                            <td class="whitespace-nowrap">
                                {{ $purchase->purchase_date->format('M d, Y') }}
                            </td>

                            <td>
                                <span class="font-semibold text-slate-900">
                                    {{ $purchase->supplier?->supplier_name
                                        ?? $purchase->source_name
                                        ?? '—' }}
                                </span>
                                <span class="jlc-sub-meta">
                                    {{ ucfirst($purchase->source_type) }}
                                </span>
                            </td>

                            <td>
                                {{ $purchase->purchase_details_count }}
                            </td>

                            <td class="whitespace-nowrap font-semibold">
                                ₱{{ number_format($purchase->total_amount, 2) }}
                            </td>

                            <td>
                                <span @class([
                                    'jlc-status',
                                    'is-waiting' => $purchase->purchase_status === 'pending',
                                    'is-active' => $purchase->purchase_status === 'received',
                                ])>
                                    {{ ucfirst($purchase->purchase_status) }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('purchases.show', $purchase) }}"
                                        class="text-blue-600">
                                        View
                                    </a>

                                    @if ($purchase->purchase_status === 'pending')
                                    <a href="{{ route('purchases.edit', $purchase) }}"
                                        class="text-blue-600">
                                        Edit
                                    </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="p-8 text-center text-slate-500">
                                No purchase records found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-5">
                {{ $purchases->links() }}
            </div>

        </div>
    </div>

</x-app-layout>
