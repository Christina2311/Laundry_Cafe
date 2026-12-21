<x-app-layout>

    <x-slot name="header">
        <h1>Edit Recipe Ingredient</h1>
        <p>Update the ingredient quantity and unit.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">

            <div class="jlc-form-shell">
                <div class="jlc-form-topbar">
                    <a href="{{ route('inventory.recipes.ingredients.index', $recipe) }}" class="jlc-back-link">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to Recipe Ingredients
                    </a>
                    <span class="jlc-mode-badge">Editing Ingredient</span>
                </div>

                @if ($errors->any())
                <div class="jlc-alert-danger mb-4">
                    @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                    @endforeach
                </div>
                @endif

                <div class="jlc-form-card">
                    <div class="jlc-form-card-head">
                        <div>
                            <h2>{{ $recipe->sellableItem->item_name }}</h2>
                            <p>Recipe: {{ $recipe->recipe_name }}</p>
                        </div>
                        <div class="jlc-form-meta">
                            <span class="jlc-meta-chip">{{ $ingredient->inventoryItem->item_name }}</span>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('inventory.recipes.ingredients.update', [
                            $recipe,
                            $ingredient,
                        ]) }}"
                        class="jlc-form-body">

                        @csrf
                        @method('PUT')

                        <div class="jlc-form-stack"
                            x-data="{
                                units: @js($units),
                                selectedUnit: @js((string) old('unit_id', $ingredient->unit_id)),
                                qty: @js((string) old('quantity_required', $ingredient->quantity_required)),
                                bulkAbbrs: ['btl', 'pack', 'box', 'gal', 'roll', 'bag', 'kg', 'L'],
                                get unitObj() {
                                    return this.units.find(u => String(u.id) === String(this.selectedUnit)) || null;
                                },
                                get isContainer() {
                                    return !!this.unitObj && (Number(this.unitObj.factor || 1) > 1 || this.bulkAbbrs.includes(this.unitObj.abbr));
                                },
                                get deductionText() {
                                    const q = Number(this.qty || 0);
                                    if (!this.unitObj || q <= 0) return '';
                                    const base = +(q * Number(this.unitObj.factor || 1)).toFixed(4);
                                    return this.isContainer
                                        ? `⚠ Deducts ${base} ${this.unitObj.base_abbr} per serving (container unit)`
                                        : `= Deducts ${base} ${this.unitObj.base_abbr} per serving`;
                                }
                            }">
                            <div class="jlc-form-grid">
                                {{-- Ingredient --}}
                                <div class="jlc-field is-full">
                                    <label class="jlc-field-label">Inventory Item</label>
                                    <div class="jlc-readonly">
                                        <span>{{ $ingredient->inventoryItem->item_name }}</span>
                                        <span class="jlc-lock-pill">Locked</span>
                                    </div>
                                </div>

                                {{-- Quantity --}}
                                <div class="jlc-field">
                                    <label for="quantity_required" class="jlc-field-label">
                                        <span>Quantity per Serving <span class="is-req">*</span></span>
                                    </label>
                                    <input
                                        id="quantity_required"
                                        name="quantity_required"
                                        type="number"
                                        step="0.0001"
                                        min="0.0001"
                                        max="99999999999.9999"
                                        x-model="qty"
                                        class="jlc-control"
                                        required>
                                </div>

                                {{-- Measurement Unit --}}
                                <div class="jlc-field">
                                    <label for="unit_id" class="jlc-field-label">
                                        <span>Measurement Unit <span class="is-req">*</span></span>
                                    </label>
                                    <select
                                        id="unit_id"
                                        name="unit_id"
                                        x-model="selectedUnit"
                                        class="jlc-control"
                                        required>
                                        @foreach ($units as $unit)
                                        <option
                                            value="{{ $unit['id'] }}"
                                            @selected(old('unit_id', $ingredient->unit_id) == $unit['id'])>
                                            {{ $unit['label'] }}
                                        </option>
                                        @endforeach
                                    </select>
                                    <p x-show="deductionText" x-cloak
                                        class="mt-1 text-xs font-semibold"
                                        :class="isContainer ? 'text-amber-700' : 'text-slate-600'"
                                        x-text="deductionText"></p>
                                </div>
                            </div>

                            <div class="jlc-form-actions">
                                <a href="{{ route('inventory.recipes.ingredients.index', $recipe) }}"
                                    class="jlc-btn-secondary">
                                    Cancel
                                </a>
                                <button type="submit" class="jlc-btn-primary">
                                    Update Ingredient
                                </button>
                            </div>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
