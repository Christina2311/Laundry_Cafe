@php
$initialItems = old(
'items',
isset($purchase)
? $purchase->purchaseDetails->map(fn ($detail) => [
'inventory_item_id' => (string) $detail->inventory_item_id,
'quantity_purchased' => $detail->quantity_purchased,
'purchase_unit_id' => (string) $detail->purchase_unit_id,
'unit_cost' => $detail->unit_cost,
])->values()->all()
: [[
'inventory_item_id' => '',
'quantity_purchased' => '1',
'purchase_unit_id' => '',
'unit_cost' => '0',
]]
);
@endphp

<div
    x-data="{
        sourceType: @js(old('source_type', $purchase->source_type ?? 'supplier')),
        itemMap: @js($itemMap),
        budgets: @js($budgets),
        purchaseDate: @js(old('purchase_date', isset($purchase) ? $purchase->purchase_date->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i'))),
        rows: @js(array_values($initialItems)).map((row, index) => ({
            ...row,
            key: index
        })),
        nextKey: {{ count($initialItems) }},

        addRow() {
            this.rows.push({
                key: this.nextKey++,
                inventory_item_id: '',
                quantity_purchased: '1',
                purchase_unit_id: '',
                unit_cost: '0'
            });
        },

        removeRow(index) {
            if (this.rows.length > 1) {
                this.rows.splice(index, 1);
            }
        },

        units(row) {
            return this.itemMap[row.inventory_item_id]?.units ?? [];
        },

        selectItem(row) {
            row.purchase_unit_id = this.units(row)[0]?.id ?? '';
        },

        baseQuantity(row) {
            const unit = this.units(row).find(
                unit => unit.id === String(row.purchase_unit_id)
            );

            return Number(row.quantity_purchased || 0)
                * Number(unit?.factor || 0);
        },

        unitAbbr(row) {
            const unit = this.units(row).find(
                unit => unit.id === String(row.purchase_unit_id)
            );
            return unit?.abbr ?? '';
        },

        costPerBase(row) {
            const base = this.baseQuantity(row);
            const tot = this.lineTotal(row);
            const abbr = this.itemMap[row.inventory_item_id]?.base_unit ?? '';
            if (base <= 0 || tot <= 0 || !abbr) return '';
            const per = tot / base;
            const formatted = per < 1
                ? per.toFixed(4).replace(/0+$/, '').replace(/\.$/, '')
                : per.toFixed(2);
            return `₱${formatted} / ${abbr}`;
        },

        lineTotal(row) {
            return Math.round(
                Number(row.quantity_purchased || 0)
                * Number(row.unit_cost || 0)
                * 100
            ) / 100;
        },

        total() {
            return this.rows.reduce(
                (total, row) => total + this.lineTotal(row), 0
            );
        },

        areaOf(row) {
            return this.itemMap[row.inventory_item_id]?.area ?? '';
        },

        areaTotal(area) {
            return this.rows
                .filter(row => this.areaOf(row) === area)
                .reduce((total, row) => total + this.lineTotal(row), 0);
        },

        inCurrentPeriod() {
            const date = new Date(this.purchaseDate);
            const now = new Date();

            if (isNaN(date)) return false;

            return { weekly: this.sameWeek(date, now), monthly: this.sameMonth(date, now) };
        },

        sameMonth(a, b) {
            return a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth();
        },

        sameWeek(a, b) {
            const monday = d => {
                const x = new Date(d.getFullYear(), d.getMonth(), d.getDate());
                x.setDate(x.getDate() - ((x.getDay() + 6) % 7));
                return x.getTime();
            };
            return monday(a) === monday(b);
        },

        warnings() {
            const current = this.inCurrentPeriod();
            if (!current) return [];

            return Object.entries(this.budgets).flatMap(([area, budget]) => {
                const spend = this.areaTotal(area);
                if (!budget.is_set || spend <= 0 || !current[budget.period]) return [];

                const over = spend - budget.left;
                if (over <= 0) return [];

                return [budget.label + ' budget: if received, this purchase puts you '
                    + this.money(over) + ' over the ' + budget.period + ' budget. You can still save it.'];
            });
        },

        money(amount) {
            return Number(amount).toLocaleString('en-PH', {
                style: 'currency',
                currency: 'PHP'
            });
        }
    }"
    class="jlc-form-stack">

    @if ($errors->any())
    <div class="jlc-alert-danger">
        <ul class="list-disc pl-5 space-y-1">
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- Purchase Information --}}
    <div class="jlc-form-grid is-four">
        <div class="jlc-field">
            <label for="source_type" class="jlc-field-label">
                <span>Source Type <span class="is-req">*</span></span>
            </label>

            <select
                id="source_type"
                name="source_type"
                x-model="sourceType"
                class="jlc-control">
                <option value="supplier">Supplier</option>
                <option value="store">Store</option>
                <option value="other">Other</option>
            </select>
        </div>

        <div class="jlc-field" x-show="sourceType === 'supplier'">
            <label for="supplier_id" class="jlc-field-label">
                <span>Supplier <span class="is-req">*</span></span>
            </label>

            <select
                id="supplier_id"
                name="supplier_id"
                :disabled="sourceType !== 'supplier'"
                :required="sourceType === 'supplier'"
                class="jlc-control">
                <option value="">Select Supplier</option>

                @foreach ($suppliers as $supplier)
                <option
                    value="{{ $supplier->supplier_id }}"
                    @selected(
                    old('supplier_id', $purchase->supplier_id ?? '')
                    == $supplier->supplier_id
                    )>
                    {{ $supplier->supplier_name }}{{ !$supplier->is_active ? ' (Inactive)' : '' }}
                </option>
                @endforeach
            </select>
        </div>

        <div class="jlc-field" x-show="sourceType !== 'supplier'">
            <label for="source_name" class="jlc-field-label">
                <span>Source Name <span class="is-req">*</span></span>
            </label>

            <input
                id="source_name"
                name="source_name"
                type="text"
                maxlength="150"
                value="{{ old('source_name', $purchase->source_name ?? '') }}"
                x-bind:disabled="sourceType === 'supplier'"
                x-bind:required="sourceType !== 'supplier'"
                placeholder="e.g. Local Supermarket"
                class="jlc-control">
        </div>

        <div class="jlc-field">
            <label for="receipt_number" class="jlc-field-label">
                <span>Receipt / Invoice No. (Optional)</span>
            </label>

            <input
                id="receipt_number"
                name="receipt_number"
                type="text"
                maxlength="50"
                value="{{ old('receipt_number', $purchase->receipt_number ?? '') }}"
                placeholder="e.g. OR-10234"
                class="jlc-control">
        </div>

        <div class="jlc-field">
            <label for="purchase_date" class="jlc-field-label">
                <span>Purchase Date <span class="is-req">*</span></span>
            </label>

            <input
                id="purchase_date"
                name="purchase_date"
                type="datetime-local"
                x-model="purchaseDate"
                value="{{ old(
                    'purchase_date',
                    isset($purchase)
                        ? $purchase->purchase_date->format('Y-m-d\TH:i')
                        : now()->format('Y-m-d\TH:i')
                ) }}"
                class="jlc-control"
                required>
        </div>
    </div>

    {{-- Purchased Items --}}
    <div class="pt-2">
        <div class="jlc-purchase-items-head">
            <div>
                <h3>Purchased Items</h3>
                <p>Add inventory items, purchase units, and unit costs.</p>
            </div>

            <button
                type="button"
                x-on:click="addRow()"
                :disabled="rows.length >= 100"
                class="jlc-btn-secondary">
                + Add Item
            </button>
        </div>

        <div class="overflow-x-auto jlc-purchase-items-table">
            <table>
                <thead>
                    <tr>
                        <th>Inventory Item</th>
                        <th>Area</th>
                        <th>Quantity</th>
                        <th>Unit</th>
                        <th>Base Quantity</th>
                        <th>Cost per Unit (₱)</th>
                        <th>Total</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <template x-for="(row, index) in rows" :key="row.key">
                        <tr>
                            <td>
                                <select
                                    x-searchable
                                    aria-label="Inventory item"
                                    :name="`items[${index}][inventory_item_id]`"
                                    x-model="row.inventory_item_id"
                                    x-on:change="selectItem(row)"
                                    class="jlc-control min-w-[155px]"
                                    required>
                                    <option value="">Select Item</option>

                                    @foreach ($inventoryItems as $item)
                                    <option value="{{ $item->inventory_item_id }}">
                                        {{ $item->item_name }}
                                    </option>
                                    @endforeach
                                </select>
                            </td>

                            <td class="whitespace-nowrap">
                                <span x-show="areaOf(row)" x-cloak
                                    x-text="areaOf(row) === 'cafe' ? 'Café' : 'Laundry'"
                                    class="text-sm font-semibold"
                                    :class="areaOf(row) === 'cafe'
                                        ? 'text-[#19374b]'
                                        : 'text-[#9b3a20]'"></span>
                            </td>

                            <td>
                                <input
                                    type="number"
                                    :name="`items[${index}][quantity_purchased]`"
                                    x-model="row.quantity_purchased"
                                    min="0.0001"
                                    max="99999999999.9999"
                                    step="0.0001"
                                    class="jlc-control min-w-[80px]"
                                    required>
                            </td>

                            <td>
                                <select
                                    :name="`items[${index}][purchase_unit_id]`"
                                    x-model="row.purchase_unit_id"
                                    class="jlc-control min-w-[130px]"
                                    required>
                                    <option value="">Select Unit</option>

                                    <template x-for="unit in units(row)" :key="unit.id">
                                        <option
                                            :value="unit.id"
                                            x-text="unit.label"
                                            :selected="String(row.purchase_unit_id) === unit.id"></option>
                                    </template>
                                </select>
                            </td>

                            <td class="whitespace-nowrap font-medium text-slate-700">
                                <span x-text="baseQuantity(row).toLocaleString('en-PH', { maximumFractionDigits: 4 })"></span>
                                <span x-text="itemMap[row.inventory_item_id]?.base_unit ?? ''"></span>
                            </td>

                            <td>
                                <div class="flex items-center gap-1.5">
                                    <input
                                        type="number"
                                        :name="`items[${index}][unit_cost]`"
                                        x-model="row.unit_cost"
                                        min="0"
                                        max="9999999999.99"
                                        step="0.01"
                                        class="jlc-control min-w-[85px]"
                                        required>
                                    <span x-show="unitAbbr(row)" x-cloak
                                        class="text-xs font-semibold text-slate-500 whitespace-nowrap"
                                        x-text="'/ ' + unitAbbr(row)"></span>
                                </div>
                            </td>

                            <td class="whitespace-nowrap">
                                <span class="font-semibold text-slate-900" x-text="money(lineTotal(row))"></span>
                                <span x-show="costPerBase(row) && unitAbbr(row) !== (itemMap[row.inventory_item_id]?.base_unit ?? '')" x-cloak
                                    class="block text-xs text-slate-500"
                                    x-text="costPerBase(row)"></span>
                            </td>

                            <td>
                                <button
                                    type="button"
                                    x-on:click="removeRow(index)"
                                    :disabled="rows.length === 1"
                                    class="jlc-remove-row-btn">
                                    Remove
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Over-budget warning (never blocks saving) --}}
    <template x-for="message in warnings()" :key="message">
        <div class="jlc-alert-warn font-semibold" role="status"
            x-text="'⚠ ' + message"></div>
    </template>

    {{-- Total --}}
    <div class="jlc-purchase-total-bar">
        <div>
            <span>Line Items</span>
            <small class="text-slate-500 font-medium"
                x-text="`${rows.length} item(s) in purchase`"></small>
        </div>
        <div class="text-right">
            <span>Total Purchase Amount</span>
            <strong x-text="money(total())"></strong>
        </div>
    </div>

    <div class="jlc-form-actions">
        <a href="{{ route('purchases.index') }}" class="jlc-btn-secondary">
            Cancel
        </a>
        <button type="submit" class="jlc-btn-primary">
            {{ $buttonText ?? 'Save Purchase' }}
        </button>
    </div>

</div>
