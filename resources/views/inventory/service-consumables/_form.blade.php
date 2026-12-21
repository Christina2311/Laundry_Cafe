<div
    class="jlc-form-stack"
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

    <div class="jlc-form-grid">
        <div class="jlc-field is-full">
            <label class="jlc-field-label">
                <span>Inventory Item @empty($consumable)<span class="is-req">*</span>@endempty</span>
            </label>

            @if(isset($consumable))
            <div class="jlc-readonly">
                <span>{{ $consumable->inventoryItem->item_name }}</span>
                <span class="jlc-lock-pill">Locked</span>
            </div>

            <p class="jlc-field-hint">
                The inventory item cannot be changed.
            </p>
            @else
            <select
                x-searchable
                name="inventory_item_id"
                x-model="inventoryItemId"
                @change="updateUnits()"
                class="jlc-control"
                required>
                <option value="">Select inventory item</option>

                @foreach($inventoryItems as $item)
                <option value="{{ $item->inventory_item_id }}">
                    {{ $item->item_name }} ({{ $item->baseUnit->abbreviation }})
                </option>
                @endforeach
            </select>
            @endif

            @error('inventory_item_id')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="jlc-field">
            <label for="quantity_required" class="jlc-field-label">
                <span>Quantity Required <span class="is-req">*</span></span>
            </label>

            <input
                id="quantity_required"
                name="quantity_required"
                type="number"
                step="0.0001"
                min="0.0001"
                class="jlc-control"
                value="{{ old(
                    'quantity_required',
                    $consumable->quantity_required ?? ''
                ) }}"
                required>

            @error('quantity_required')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="jlc-field">
            <label for="unit_id" class="jlc-field-label">
                <span>Measurement Unit <span class="is-req">*</span></span>
            </label>

            <select
                id="unit_id"
                name="unit_id"
                x-model="unitId"
                class="jlc-control"
                required>
                <option value="">Select unit</option>

                <template
                    x-for="unit in availableUnits"
                    :key="unit.id">
                    <option :value="unit.id" x-text="unit.label"></option>
                </template>
            </select>

            @error('unit_id')
            <p class="jlc-field-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <p class="jlc-field-hint">
        Enter the amount consumed per
        @if($service->counts_as_load)
        laundry load.
        @elseif($service->counts_as_piece)
        individual piece.
        @else
        service unit.
        @endif
    </p>

    <div class="jlc-form-actions">
        @if(isset($consumable))
        <a
            href="{{ route(
                    'inventory.laundry-services.consumables.index',
                    $service
                ) }}"
            class="jlc-btn-secondary">
            Cancel
        </a>
        @endif

        <button type="submit" class="jlc-btn-primary">
            {{ isset($consumable) ? 'Save Changes' : 'Add Consumable' }}
        </button>
    </div>

</div>
