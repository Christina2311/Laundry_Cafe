<div
    class="space-y-6"
    x-data="{
        inventoryItemId: @js((string) old(
            'inventory_item_id',
            $consumable->inventory_item_id ?? ''
        )),

        unitId: @js((string) old(
            'unit_id',
            $consumable->unit_id ?? ''
        )),

        unitMap: @js($unitMap),

        get availableUnits() {
            return this.unitMap[this.inventoryItemId] || [];
        },

        updateUnits() {
            this.unitId = this.availableUnits.length
                ? this.availableUnits[0].id
                : '';
        }
    }">

    <div>
        <x-input-label value="Inventory Item" />

        @if(isset($consumable))

        <div class="mt-1 rounded-md border border-gray-200 bg-gray-50 p-3 text-sm">
            {{ $consumable->inventoryItem->item_name }}
        </div>

        <p class="mt-2 text-xs text-gray-500">
            The inventory item cannot be changed.
        </p>

        @else

        <select
            name="inventory_item_id"
            x-searchable
            x-model="inventoryItemId"
            @change="updateUnits()"
            class="mt-1 block w-full rounded-md border-gray-300"
            required>
            <option value="">
                Select inventory item
            </option>

            @foreach($inventoryItems as $item)
            <option value="{{ $item->inventory_item_id }}">
                {{ $item->item_name }}
                ({{ $item->baseUnit->abbreviation }})
            </option>
            @endforeach

        </select>

        @endif

        <x-input-error
            :messages="$errors->get('inventory_item_id')"
            class="mt-2" />
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

        <div>
            <x-input-label
                for="quantity_required"
                value="Quantity Required" />

            <x-text-input
                id="quantity_required"
                name="quantity_required"
                type="number"
                step="0.0001"
                min="0.0001"
                class="mt-1 block w-full"
                :value="old(
                    'quantity_required',
                    $consumable->quantity_required ?? ''
                )"
                required />

            <x-input-error
                :messages="$errors->get('quantity_required')"
                class="mt-2" />
        </div>

        <div>
            <x-input-label
                for="unit_id"
                value="Measurement Unit" />

            <select
                id="unit_id"
                name="unit_id"
                x-model="unitId"
                class="mt-1 block w-full rounded-md border-gray-300"
                required>
                <option value="">
                    Select unit
                </option>

                <template
                    x-for="unit in availableUnits"
                    :key="unit.id">
                    <option
                        :value="unit.id"
                        x-text="unit.label"></option>
                </template>

            </select>

            <x-input-error
                :messages="$errors->get('unit_id')"
                class="mt-2" />
        </div>

    </div>

    <p class="text-sm text-gray-500">
        Enter the amount consumed per

        @if($service->counts_as_load)
        laundry load.
        @elseif($service->counts_as_piece)
        individual piece.
        @else
        service unit.
        @endif
    </p>

    <div class="flex items-center gap-4">

        <x-primary-button>
            {{ isset($consumable) ? 'Save Changes' : 'Add Consumable' }}
        </x-primary-button>

        @if(isset($consumable))
        <a
            href="{{ route(
                    'inventory.laundry-services.consumables.index',
                    $service
                ) }}"
            class="text-sm text-gray-600 hover:underline">
            Cancel
        </a>
        @endif

    </div>

</div>