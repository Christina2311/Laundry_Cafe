{{-- Area Budgets (Café & Laundry) --}}
<div class="jlc-budget-grid">
    @foreach ($budgets as $budget)
        <article x-data="{ editing: false }" class="jlc-budget-card {{ $budget['is_over'] ? 'is-over' : '' }}">
            <div class="jlc-budget-head">
                <div>
                    <h3>{{ $budget['label'] }} Budget</h3>
                    <p class="jlc-budget-period">{{ $budget['period_label'] }}</p>
                </div>

                <div class="jlc-budget-status">
                    @if (! $budget['is_set'])
                        <span class="jlc-budget-value is-unset">Not set</span>
                    @elseif ($budget['is_over'])
                        <span class="jlc-budget-value is-over">
                            ₱{{ number_format(abs($budget['left']), 2) }} over
                        </span>
                    @else
                        <span class="jlc-budget-value">
                            ₱{{ number_format($budget['left'], 2) }} left
                        </span>
                    @endif
                </div>
            </div>

            <div class="jlc-budget-bar" aria-hidden="true">
                <div class="jlc-budget-fill {{ $budget['is_over'] ? 'is-over' : '' }}"
                    style="width: {{ $budget['percent'] }}%"></div>
            </div>

            <div class="jlc-budget-meta">
                <span>₱{{ number_format($budget['used'], 2) }} used</span>
                <span>Total: ₱{{ number_format($budget['amount'], 2) }}</span>
            </div>

            @if ($budget['is_over'])
                <div class="jlc-budget-warn" role="status">
                    Over budget for this {{ $budget['period'] }} period. Purchases can still be saved.
                </div>
            @endif

            <div class="jlc-budget-actions">
                <button type="button" x-show="!editing" x-on:click="editing = true" class="jlc-budget-edit-btn">
                    Edit budget
                </button>

                <form x-show="editing" x-cloak method="POST"
                    action="{{ route('purchases.budgets.update', $budget['area']) }}"
                    class="jlc-budget-form">
                    @csrf
                    @method('PATCH')

                    <div class="jlc-budget-field">
                        <label for="period_{{ $budget['area'] }}">Period</label>
                        <select id="period_{{ $budget['area'] }}" name="period" required class="jlc-control">
                            <option value="weekly" @selected($budget['period'] === 'weekly')>Weekly (Mon–Sun)</option>
                            <option value="monthly" @selected($budget['period'] === 'monthly')>Monthly</option>
                        </select>
                    </div>

                    <div class="jlc-budget-field">
                        <label for="amount_{{ $budget['area'] }}">Amount (₱)</label>
                        <input id="amount_{{ $budget['area'] }}" name="amount" type="number"
                            min="0" max="9999999999.99" step="0.01" required
                            value="{{ number_format($budget['amount'], 2, '.', '') }}"
                            class="jlc-control">
                    </div>

                    <div class="jlc-budget-form-btns">
                        <button type="submit" class="jlc-btn-primary">Save</button>
                        <button type="button" x-on:click="editing = false" class="jlc-btn-secondary">Cancel</button>
                    </div>
                </form>
            </div>
        </article>
    @endforeach
</div>
