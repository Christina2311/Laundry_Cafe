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

        // Budget periods only count the current week or month, so the
        // warning shows when this purchase falls in the current period.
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
    class="space-y-6">

    @if ($errors->any())
    <div class="rounded-md bg-red-50 p-4 text-sm text-red-700">
        <ul class="list-disc pl-5">
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- Purchase Information --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

        <div>
            <x-input-label for="source_type" value="Source Type" />

            <select
                id="source_type"
                name="source_type"
                x-model="sourceType"
                class="mt-1 block w-full rounded-md border-gray-300">
                <option value="supplier">Supplier</option>
                <option value="store">Store</option>
                <option value="other">Other</option>
            </select>
        </div>

        <div x-show="sourceType === 'supplier'">

            <x-input-label for="supplier_id" value="Supplier" />

            <select
                id="supplier_id"
                name="supplier_id"
                :disabled="sourceType !== 'supplier'"
                :required="sourceType === 'supplier'"
                class="mt-1 block w-full rounded-md border-gray-300">
                <option value="">Select Supplier</option>

                @foreach ($suppliers as $supplier)
                <option
                    value="{{ $supplier->supplier_id }}"
                    @selected(
                    old('supplier_id', $purchase->supplier_id ?? '')
                    == $supplier->supplier_id
                    )
                    >
                    {{ $supplier->supplier_name }}
                </option>
                @endforeach
            </select>

        </div>

        <div x-show="sourceType !== 'supplier'">

            <x-input-label for="source_name" value="Source Name" />

            <x-text-input
                id="source_name"
                name="source_name"
                type="text"
                maxlength="150"
                :value="old('source_name', $purchase->source_name ?? '')"
                x-bind:disabled="sourceType === 'supplier'"
                x-bind:required="sourceType !== 'supplier'"
                class="mt-1 block w-full" />

        </div>

        <div>
            <x-input-label for="receipt_number" value="Receipt / Invoice No. (Optional)" />

            <x-text-input
                id="receipt_number"
                name="receipt_number"
                type="text"
                maxlength="50"
                :value="old('receipt_number', $purchase->receipt_number ?? '')"
                class="mt-1 block w-full" />
        </div>

        <div>
            <x-input-label for="purchase_date" value="Purchase Date" />

            <x-text-input
                id="purchase_date"
                name="purchase_date"
                type="datetime-local"
                :value="old(
                    'purchase_date',
                    isset($purchase)
                        ? $purchase->purchase_date->format('Y-m-d\TH:i')
                        : now()->format('Y-m-d\TH:i')
                )"
                x-model="purchaseDate"
                class="mt-1 block w-full"
                required />
        </div>

    </div>

    {{-- Purchased Items --}}
    <div class="border-t pt-6">

        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold">
                Purchased Items
            </h3>

            <button
                type="button"
                x-on:click="addRow()"
                :disabled="rows.length >= 100"
                class="text-sm text-blue-600 font-semibold">
                + Add Item
            </button>
        </div>

        <div class="overflow-x-auto">

            <table class="min-w-full text-sm">

                <thead class="bg-gray-50 text-left">
                    <tr>
                        <th class="p-3">Inventory Item</th>
                        <th class="p-3">Area</th>
                        <th class="p-3">Quantity</th>
                        <th class="p-3">Unit</th>
                        <th class="p-3">Base Quantity</th>
                        <th class="p-3">Unit Cost</th>
                        <th class="p-3">Total</th>
                        <th class="p-3">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y">

                    <template x-for="(row, index) in rows" :key="row.key">

                        <tr>

                            <td class="p-2">
                                <select
                                    :name="`items[${index}][inventory_item_id]`"
                                    x-searchable
                                    x-model="row.inventory_item_id"
                                    x-on:change="selectItem(row)"
                                    class="w-48 rounded-md border-gray-300 text-sm"
                                    required>
                                    <option value="">Select Item</option>

                                    @foreach ($inventoryItems as $item)
                                    <option value="{{ $item->inventory_item_id }}">
                                        {{ $item->item_name }}
                                    </option>
                                    @endforeach
                                </select>
                            </td>

                            <td class="p-2 whitespace-nowrap">
                                <span x-show="areaOf(row)" x-cloak
                                    x-text="areaOf(row) === 'cafe' ? 'Cafe' : 'Laundry'"
                                    class="text-sm font-semibold"
                                    :class="areaOf(row) === 'cafe'
                                        ? 'text-[#19374b]'
                                        : 'text-[#9b3a20]'"></span>
                            </td>

                            <td class="p-2">
                                <input
                                    type="number"
                                    :name="`items[${index}][quantity_purchased]`"
                                    x-model="row.quantity_purchased"
                                    min="0.0001"
                                    max="99999999999.9999"
                                    step="0.0001"
                                    class="w-28 rounded-md border-gray-300 text-sm"
                                    required>
                            </td>

                            <td class="p-2">
                                <select
                                    :name="`items[${index}][purchase_unit_id]`"
                                    x-model="row.purchase_unit_id"
                                    class="w-32 rounded-md border-gray-300 text-sm"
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

                            <td class="p-2 whitespace-nowrap">
                                <span x-text="baseQuantity(row).toLocaleString(
                                    'en-PH', { maximumFractionDigits: 4 }
                                )"></span>

                                <span x-text="itemMap[row.inventory_item_id]?.base_unit ?? ''">
                                </span>
                            </td>

                            <td class="p-2">
                                <input
                                    type="number"
                                    :name="`items[${index}][unit_cost]`"
                                    x-model="row.unit_cost"
                                    min="0"
                                    max="9999999999.99"
                                    step="0.01"
                                    class="w-28 rounded-md border-gray-300 text-sm"
                                    required>
                            </td>

                            <td
                                class="p-2 whitespace-nowrap font-medium"
                                x-text="money(lineTotal(row))"></td>

                            <td class="p-2">
                                <button
                                    type="button"
                                    x-on:click="removeRow(index)"
                                    :disabled="rows.length === 1"
                                    class="text-red-600 disabled:opacity-30">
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
        <div class="rounded-md bg-yellow-100 p-3 text-sm font-semibold text-yellow-800"
            x-text="'⚠ ' + message"></div>
    </template>

    {{-- Total --}}
    <div class="flex justify-end border-t pt-6">

        <div class="text-right">

            <p class="text-sm text-gray-500">
                Total Purchase Amount
            </p>

            <p
                class="text-2xl font-bold"
                x-text="money(total())"></p>

        </div>

    </div>

    <div class="flex items-center justify-end gap-4">

        <a href="{{ route('purchases.index') }}"
            class="text-sm text-gray-600 hover:underline">
            Cancel
        </a>

        <x-primary-button>
            {{ $buttonText ?? 'Save Purchase' }}
        </x-primary-button>

    </div>

</div>