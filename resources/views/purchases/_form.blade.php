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
    <div class="jlc-form-grid is-three">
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
                    {{ $supplier->supplier_name }}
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
            <label for="purchase_date" class="jlc-field-label">
                <span>Purchase Date <span class="is-req">*</span></span>
            </label>

            <input
                id="purchase_date"
                name="purchase_date"
                type="datetime-local"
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
                        <th>Quantity</th>
                        <th>Unit</th>
                        <th>Base Quantity</th>
                        <th>Unit Cost (₱)</th>
                        <th>Total</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <template x-for="(row, index) in rows" :key="row.key">
                        <tr>
                            <td>
                                <select
                                    :name="`items[${index}][inventory_item_id]`"
                                    x-model="row.inventory_item_id"
                                    x-on:change="selectItem(row)"
                                    class="jlc-control min-w-[190px]"
                                    required>
                                    <option value="">Select Item</option>

                                    @foreach ($inventoryItems as $item)
                                    <option value="{{ $item->inventory_item_id }}">
                                        {{ $item->item_name }}
                                    </option>
                                    @endforeach
                                </select>
                            </td>

                            <td>
                                <input
                                    type="number"
                                    :name="`items[${index}][quantity_purchased]`"
                                    x-model="row.quantity_purchased"
                                    min="0.0001"
                                    max="99999999999.9999"
                                    step="0.0001"
                                    class="jlc-control min-w-[100px]"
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
                                <input
                                    type="number"
                                    :name="`items[${index}][unit_cost]`"
                                    x-model="row.unit_cost"
                                    min="0"
                                    max="9999999999.99"
                                    step="0.01"
                                    class="jlc-control min-w-[110px]"
                                    required>
                            </td>

                            <td class="whitespace-nowrap font-semibold text-slate-900"
                                x-text="money(lineTotal(row))"></td>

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

    {{-- Total --}}
    <div class="jlc-purchase-total-bar">
        <div>
            <span>Line Items</span>
            <small class="text-slate-500 font-medium">
                <span class="inline font-semibold text-slate-700" x-text="rows.length"></span> item(s) in purchase
            </small>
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
