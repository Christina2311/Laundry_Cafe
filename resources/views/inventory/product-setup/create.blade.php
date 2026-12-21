@php
    $defaultVariants = [[
        'item_name' => '',
        'current_price' => '',
        'include_recipe' => true,
        'recipe_name' => 'Standard Recipe',
        'ingredients' => [[
            'inventory_item_id' => '',
            'quantity_required' => '',
            'unit_id' => '',
        ]],
    ]];

    $initialVariants = old('variants', $defaultVariants);
    if (!is_array($initialVariants) || empty($initialVariants)) {
        $initialVariants = $defaultVariants;
    }

    $selectedMenuCategory = (string) old('category', '');
    $menuCategoryList = collect($menuCategories ?? []);
    $isCustomMenuCat = $selectedMenuCategory !== '' && !$menuCategoryList->contains($selectedMenuCategory);
@endphp

<x-app-layout>

    <x-slot name="header">
        <h1>Quick Café Product Setup</h1>
        <p>Create a menu item, its POS product variants, active recipes, and ingredients in one step.</p>
    </x-slot>

    <div class="jlc-page">
        <div class="jlc-surface">
            <div class="jlc-form-shell is-wide" x-data="cafeProductSetup()">

                <div class="jlc-form-topbar">
                    <a href="{{ route('inventory.sellable-items.index') }}" class="jlc-back-link">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to Café Products
                    </a>
                    <span class="jlc-mode-badge">All-in-One Setup</span>
                </div>

                @if ($errors->any())
                    <div class="jlc-alert-danger mb-4">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('inventory.product-setup.store') }}" class="jlc-form-stack">
                    @csrf

                    {{-- Step 1: Menu Item --}}
                    <section class="jlc-form-card">
                        <div class="jlc-form-card-head">
                            <div>
                                <h2>1. Menu Item</h2>
                                <p>Create a new menu group or add variants to an existing one.</p>
                            </div>

                            <div class="jlc-setup-mode" role="group" aria-label="Menu item mode">
                                <input type="hidden" name="menu_mode" :value="menuMode">
                                <button type="button"
                                    :class="{ 'is-active': menuMode === 'new' }"
                                    x-on:click="menuMode = 'new'; syncFirstVariantName()">
                                    Create New Menu Item
                                </button>
                                <button type="button"
                                    :class="{ 'is-active': menuMode === 'existing' }"
                                    x-on:click="menuMode = 'existing'">
                                    Use Existing Menu Item
                                </button>
                            </div>
                        </div>

                        <div class="jlc-form-body">
                            {{-- New Menu Item Fields --}}
                            <div x-show="menuMode === 'new'" class="jlc-form-grid">
                                <div class="jlc-field">
                                    <label for="menu_item_name" class="jlc-field-label">
                                        <span>Menu Item Name <span class="is-req">*</span></span>
                                    </label>
                                    <input
                                        id="menu_item_name"
                                        name="menu_item_name"
                                        type="text"
                                        class="jlc-control"
                                        x-model="menuItemName"
                                        x-on:input="syncFirstVariantName()"
                                        :disabled="menuMode !== 'new'"
                                        :required="menuMode === 'new'"
                                        placeholder="e.g. Spanish Latte"
                                        maxlength="150">
                                </div>

                                <div class="jlc-field">
                                    <label for="category_select" class="jlc-field-label">
                                        <span>Category <span class="is-req">*</span></span>
                                    </label>
                                    <input type="hidden" name="category" :value="finalCategory" :disabled="menuMode !== 'new'">
                                    <select
                                        id="category_select"
                                        x-model="catSelected"
                                        class="jlc-control"
                                        :disabled="menuMode !== 'new'"
                                        :required="menuMode === 'new' && catSelected !== '__custom__'">
                                        <option value="">Select Category</option>
                                        @foreach ($menuCategories as $catOption)
                                            <option value="{{ $catOption }}">{{ $catOption }}</option>
                                        @endforeach
                                        <option value="__custom__">+ Add new category...</option>
                                    </select>

                                    <div x-show="catSelected === '__custom__'" x-cloak class="mt-2">
                                        <input
                                            type="text"
                                            x-model="catCustom"
                                            class="jlc-control"
                                            maxlength="100"
                                            :disabled="menuMode !== 'new' || catSelected !== '__custom__'"
                                            :required="menuMode === 'new' && catSelected === '__custom__'"
                                            placeholder="Enter new category name">
                                    </div>
                                </div>

                                <div class="jlc-field is-full">
                                    <label for="description" class="jlc-field-label">
                                        <span>Description</span>
                                        <span class="jlc-field-hint">Optional</span>
                                    </label>
                                    <input
                                        id="description"
                                        name="description"
                                        type="text"
                                        class="jlc-control"
                                        value="{{ old('description', '') }}"
                                        :disabled="menuMode !== 'new'"
                                        maxlength="2000"
                                        placeholder="Brief description of this item">
                                </div>
                            </div>

                            {{-- Existing Menu Item Selector --}}
                            <div x-show="menuMode === 'existing'" x-cloak class="jlc-form-grid">
                                <div class="jlc-field is-full">
                                    <label for="menu_item_id" class="jlc-field-label">
                                        <span>Select Menu Item <span class="is-req">*</span></span>
                                    </label>
                                    <select
                                        id="menu_item_id"
                                        name="menu_item_id"
                                        x-model="menuItemId"
                                        class="jlc-control"
                                        :disabled="menuMode !== 'existing'"
                                        :required="menuMode === 'existing'">
                                        <option value="">Choose an active menu item...</option>
                                        @foreach ($menuItems as $mi)
                                            <option value="{{ $mi->menu_item_id }}">
                                                {{ $mi->menu_item_name }} ({{ $mi->category }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- Step 2: Variants & Recipes --}}
                    <section class="jlc-form-card">
                        <div class="jlc-form-card-head">
                            <div>
                                <h2>2. Product Variants &amp; Recipes</h2>
                                <p>Add sizes or variants (e.g. Iced, Hot) along with their ingredients—saved and activated together.</p>
                            </div>

                            <button type="button" x-on:click="addVariant()" :disabled="variants.length >= 20" class="jlc-btn-secondary">
                                + Add Another Variant
                            </button>
                        </div>

                        <div class="jlc-form-body jlc-form-stack">
                            <template x-for="(variant, vIdx) in variants" :key="variant.key">
                                <div class="jlc-setup-variant">
                                    <div class="jlc-setup-variant-head">
                                        <strong x-text="'Variant #' + (vIdx + 1)"></strong>
                                        <button type="button"
                                            x-show="variants.length > 1"
                                            x-on:click="removeVariant(vIdx)"
                                            class="jlc-remove-row-btn">
                                            Remove Variant
                                        </button>
                                    </div>

                                    <div class="jlc-form-grid is-three">
                                        <div class="jlc-field">
                                            <label :for="'v_name_' + variant.key" class="jlc-field-label">
                                                <span>POS Product Name <span class="is-req">*</span></span>
                                            </label>
                                            <input
                                                :id="'v_name_' + variant.key"
                                                type="text"
                                                :name="`variants[${vIdx}][item_name]`"
                                                x-model="variant.item_name"
                                                x-on:input="variant.nameEdited = true"
                                                class="jlc-control"
                                                maxlength="150"
                                                placeholder="e.g. Spanish Latte - Iced"
                                                required>
                                        </div>

                                        <div class="jlc-field">
                                            <label :for="'v_price_' + variant.key" class="jlc-field-label">
                                                <span>Selling Price (₱) <span class="is-req">*</span></span>
                                            </label>
                                            <input
                                                :id="'v_price_' + variant.key"
                                                type="number"
                                                :name="`variants[${vIdx}][current_price]`"
                                                x-model="variant.current_price"
                                                min="0.01"
                                                max="9999999999.99"
                                                step="0.01"
                                                class="jlc-control"
                                                placeholder="0.00"
                                                required>
                                        </div>

                                        <div class="jlc-field">
                                            <label :for="'v_recipe_' + variant.key" class="jlc-field-label">
                                                <span>Recipe Name</span>
                                                <span class="jlc-field-hint">Auto-filled</span>
                                            </label>
                                            <input
                                                :id="'v_recipe_' + variant.key"
                                                type="text"
                                                :name="`variants[${vIdx}][recipe_name]`"
                                                x-model="variant.recipe_name"
                                                :disabled="!variant.include_recipe"
                                                class="jlc-control"
                                                maxlength="150"
                                                placeholder="Standard Recipe">
                                        </div>
                                    </div>

                                    {{-- Recipe Toggle + Ingredients Table --}}
                                    <div class="jlc-setup-ingredients">
                                        <div class="jlc-setup-ing-head">
                                            <label class="jlc-setup-toggle">
                                                <input type="hidden" :name="`variants[${vIdx}][include_recipe]`" :value="variant.include_recipe ? 1 : 0">
                                                <input type="checkbox" x-model="variant.include_recipe">
                                                <span>Configure &amp; activate recipe now (deducts inventory on sale)</span>
                                            </label>

                                            <div class="flex flex-wrap items-center gap-2" x-show="variant.include_recipe">
                                                <button type="button"
                                                    x-on:click="openQuickIngredient(variant)"
                                                    class="jlc-btn-secondary">
                                                    + New Inventory Item
                                                </button>
                                                <button type="button"
                                                    x-on:click="addIngredient(variant)"
                                                    class="jlc-btn-secondary">
                                                    + Add Ingredient Row
                                                </button>
                                            </div>
                                        </div>

                                        <div x-show="variant.include_recipe" class="overflow-x-auto jlc-purchase-items-table">
                                            <table>
                                                <thead>
                                                    <tr>
                                                        <th>Ingredient (Inventory Item)</th>
                                                        <th>Qty per Serving</th>
                                                        <th>Unit</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <template x-for="(ing, iIdx) in variant.ingredients" :key="ing.key">
                                                        <tr>
                                                            <td>
                                                                <select
                                                                    x-searchable
                                                                    aria-label="Ingredient"
                                                                    :name="`variants[${vIdx}][ingredients][${iIdx}][inventory_item_id]`"
                                                                    x-model="ing.inventory_item_id"
                                                                    x-on:change="onIngredientChange(ing)"
                                                                    :disabled="!variant.include_recipe"
                                                                    :required="variant.include_recipe"
                                                                    class="jlc-control min-w-[200px]">
                                                                    <option value="">Select Ingredient</option>
                                                                    <template x-for="opt in inventoryOptions" :key="opt.id">
                                                                        <option :value="String(opt.id)" x-text="opt.name" :selected="String(ing.inventory_item_id) === String(opt.id)"></option>
                                                                    </template>
                                                                </select>
                                                            </td>
                                                            <td>
                                                                <input
                                                                    type="number"
                                                                    :name="`variants[${vIdx}][ingredients][${iIdx}][quantity_required]`"
                                                                    x-model="ing.quantity_required"
                                                                    min="0.0001"
                                                                    max="99999999999.9999"
                                                                    step="0.0001"
                                                                    :disabled="!variant.include_recipe"
                                                                    :required="variant.include_recipe"
                                                                    placeholder="0"
                                                                    class="jlc-control min-w-[110px]">
                                                            </td>
                                                            <td>
                                                                <select
                                                                    :name="`variants[${vIdx}][ingredients][${iIdx}][unit_id]`"
                                                                    x-model="ing.unit_id"
                                                                    :disabled="!variant.include_recipe || !ing.inventory_item_id"
                                                                    :required="variant.include_recipe"
                                                                    class="jlc-control min-w-[140px]">
                                                                    <option value="">Select Unit</option>
                                                                    <template x-for="u in unitsFor(ing.inventory_item_id)" :key="u.id">
                                                                        <option :value="String(u.id)" x-text="u.label" :selected="String(ing.unit_id) === String(u.id)"></option>
                                                                    </template>
                                                                </select>
                                                                <p x-show="deductionText(ing)" x-cloak
                                                                    class="mt-1 text-xs font-semibold"
                                                                    :class="isContainerUnit(ing) ? 'text-amber-700' : 'text-slate-600'"
                                                                    x-text="deductionText(ing)"></p>
                                                            </td>
                                                            <td>
                                                                <button type="button"
                                                                    x-on:click="removeIngredient(variant, iIdx)"
                                                                    :disabled="variant.ingredients.length === 1"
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
                                </div>
                            </template>

                            <div class="jlc-form-actions">
                                <a href="{{ route('inventory.sellable-items.index') }}" class="jlc-btn-secondary">
                                    Cancel
                                </a>
                                <button type="submit" class="jlc-btn-primary">
                                    Save Product Setup
                                </button>
                            </div>
                        </div>
                    </section>
                </form>

                {{-- Quick New Inventory Item Modal --}}
                <div class="jlc-overlay jlc-overlay-center" x-show="quickOpen" x-cloak x-on:click.self="quickOpen = false">
                    <div class="jlc-pos-modal jlc-setup-modal" role="dialog" aria-modal="true" aria-labelledby="quick-item-title">
                        <div class="jlc-setup-modal-head">
                            <div>
                                <h3 id="quick-item-title">New Inventory Item</h3>
                                <p>Create a raw ingredient without leaving product setup.</p>
                            </div>
                            <button type="button" aria-label="Close" x-on:click="quickOpen = false">&times;</button>
                        </div>

                        <div x-show="quickError" x-cloak class="jlc-alert-danger mb-3" x-text="quickError"></div>

                        <div class="jlc-form-stack">
                            <div class="jlc-field">
                                <label for="q_name" class="jlc-field-label"><span>Item Name <span class="is-req">*</span></span></label>
                                <input id="q_name" type="text" x-model="quickForm.item_name" class="jlc-control" maxlength="150" placeholder="e.g. Caramel Syrup">
                            </div>

                            <div class="jlc-form-grid">
                                <div class="jlc-field">
                                    <label for="q_cat" class="jlc-field-label"><span>Category <span class="is-req">*</span></span></label>
                                    <select id="q_cat" x-model="quickForm.category_id" class="jlc-control">
                                        <option value="">Select Category</option>
                                        @foreach ($inventoryCategories as $cat)
                                            <option value="{{ $cat->category_id }}">{{ $cat->category_name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="jlc-field">
                                    <label for="q_unit" class="jlc-field-label"><span>Base Unit <span class="is-req">*</span></span></label>
                                    <select id="q_unit" x-model="quickForm.base_unit_id" class="jlc-control">
                                        <option value="">Select Base Unit</option>
                                        @foreach ($measurementUnits as $unit)
                                            <option value="{{ $unit->unit_id }}">{{ $unit->unit_name }} ({{ $unit->abbreviation }})</option>
                                        @endforeach
                                    </select>
                                    <p class="jlc-field-hint">Use smallest serving unit (e.g. mL, g, pcs).</p>
                                </div>
                            </div>

                            <div x-show="quickIsBulkBase" x-cloak class="jlc-alert-warn text-xs">
                                <strong>Tip:</strong> Selecting a container as Base Unit tracks whole containers (recipes cannot deduct mL or g). Pick <strong>mL</strong> or <strong>g</strong> above, then set Bottle/Pack below.
                            </div>

                            <div class="jlc-field">
                                <label for="q_reorder" class="jlc-field-label">
                                    <span>Reorder Level <span class="is-req">*</span></span>
                                    <span class="jlc-field-hint" x-text="'In ' + quickBaseAbbr"></span>
                                </label>
                                <input id="q_reorder" type="number" x-model="quickForm.reorder_level" min="0" step="0.0001" class="jlc-control">
                            </div>

                            <div class="jlc-setup-ingredients">
                                <label class="jlc-setup-toggle">
                                    <input type="checkbox" x-model="quickForm.has_conversion">
                                    <span class="text-sm">Also bought in larger containers/packs? (e.g. Bottle)</span>
                                </label>

                                <div x-show="quickForm.has_conversion" x-cloak class="jlc-form-grid">
                                    <div class="jlc-field">
                                        <label for="q_buy_unit" class="jlc-field-label"><span>Buying Unit <span class="is-req">*</span></span></label>
                                        <select id="q_buy_unit" x-model="quickForm.buying_unit_id" class="jlc-control">
                                            <option value="">Select Unit</option>
                                            @foreach ($measurementUnits as $unit)
                                                <option value="{{ $unit->unit_id }}" :disabled="String('{{ $unit->unit_id }}') === String(quickForm.base_unit_id)">{{ $unit->unit_name }} ({{ $unit->abbreviation }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="jlc-field">
                                        <label for="q_factor" class="jlc-field-label">
                                            <span x-text="'Contents (' + quickBaseAbbr + ') *'"></span>
                                        </label>
                                        <input id="q_factor" type="number" x-model="quickForm.conversion_factor" min="0.00000001" step="0.00000001" placeholder="e.g. 750" class="jlc-control">
                                    </div>
                                </div>
                            </div>

                            <div class="jlc-form-actions">
                                <button type="button" class="jlc-btn-secondary" x-on:click="quickOpen = false">Cancel</button>
                                <button type="button" class="jlc-btn-primary" :disabled="quickSaving" x-on:click="saveQuickIngredient()">
                                    <span x-text="quickSaving ? 'Saving...' : 'Create &amp; Select'"></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.cafeProductSetup = function () {
            const initialVariants = @json(array_values($initialVariants));
            const hadOldVariants = @json(old('variants') !== null);
            const unitMeta = @json($measurementUnits->mapWithKeys(fn ($u) => [(string) $u->unit_id => ['name' => $u->unit_name, 'abbr' => $u->abbreviation]]));
            const bulkAbbrs = ['btl', 'pack', 'box', 'gal', 'roll', 'bag', 'kg', 'L'];

            return {
                menuMode: @json(old('menu_mode', 'new')),
                menuItemId: @json((string) old('menu_item_id', '')),
                menuItemName: @json((string) old('menu_item_name', '')),
                catSelected: @json($isCustomMenuCat ? '__custom__' : $selectedMenuCategory),
                catCustom: @json($isCustomMenuCat ? $selectedMenuCategory : ''),
                get finalCategory() {
                    return this.catSelected === '__custom__' ? this.catCustom : this.catSelected;
                },

                inventoryOptions: @json($inventoryOptions),
                variants: initialVariants.map((v, idx) => ({
                    key: idx + 1,
                    item_name: v.item_name ?? '',
                    nameEdited: hadOldVariants || Boolean(v.item_name),
                    current_price: v.current_price ?? '',
                    include_recipe: v.include_recipe === undefined ? true : (v.include_recipe === true || v.include_recipe === 1 || v.include_recipe === '1'),
                    recipe_name: v.recipe_name || 'Standard Recipe',
                    ingredients: (Array.isArray(v.ingredients) && v.ingredients.length ? v.ingredients : [{ inventory_item_id: '', quantity_required: '', unit_id: '' }]).map((ing, iIdx) => ({
                        key: (idx + 1) * 1000 + iIdx + 1,
                        inventory_item_id: String(ing.inventory_item_id ?? ''),
                        quantity_required: ing.quantity_required ?? '',
                        unit_id: String(ing.unit_id ?? ''),
                    })),
                })),
                nextKey: 100,

                quickOpen: false,
                quickSaving: false,
                quickError: '',
                quickTarget: null,
                quickForm: {
                    item_name: '',
                    category_id: '',
                    base_unit_id: '',
                    reorder_level: '0',
                    has_conversion: false,
                    buying_unit_id: '',
                    conversion_factor: '',
                },
                get quickBaseAbbr() {
                    return unitMeta[String(this.quickForm.base_unit_id)]?.abbr || 'unit';
                },
                get quickIsBulkBase() {
                    return bulkAbbrs.includes(unitMeta[String(this.quickForm.base_unit_id)]?.abbr || '');
                },

                syncFirstVariantName() {
                    if (this.menuMode === 'new' && this.variants.length > 0 && !this.variants[0].nameEdited) {
                        this.variants[0].item_name = this.menuItemName;
                    }
                },

                addVariant() {
                    const baseName = this.menuMode === 'new' ? this.menuItemName.trim() : '';
                    this.variants.push({
                        key: this.nextKey++,
                        item_name: baseName ? baseName + ' - ' : '',
                        nameEdited: Boolean(baseName),
                        current_price: '',
                        include_recipe: true,
                        recipe_name: 'Standard Recipe',
                        ingredients: [{
                            key: this.nextKey++,
                            inventory_item_id: '',
                            quantity_required: '',
                            unit_id: '',
                        }],
                    });
                },

                removeVariant(vIdx) {
                    if (this.variants.length > 1) {
                        this.variants.splice(vIdx, 1);
                    }
                },

                addIngredient(variant) {
                    variant.ingredients.push({
                        key: this.nextKey++,
                        inventory_item_id: '',
                        quantity_required: '',
                        unit_id: '',
                    });
                },

                removeIngredient(variant, iIdx) {
                    if (variant.ingredients.length > 1) {
                        variant.ingredients.splice(iIdx, 1);
                    }
                },

                unitsFor(itemId) {
                    return this.inventoryOptions.find(i => String(i.id) === String(itemId))?.units ?? [];
                },

                onIngredientChange(ing) {
                    const units = this.unitsFor(ing.inventory_item_id);
                    ing.unit_id = units[0] ? String(units[0].id) : '';
                },

                selectedUnit(ing) {
                    return this.unitsFor(ing.inventory_item_id).find(u => String(u.id) === String(ing.unit_id)) || null;
                },

                isContainerUnit(ing) {
                    const u = this.selectedUnit(ing);
                    return !!u && (Number(u.factor || 1) > 1 || bulkAbbrs.includes(u.abbr));
                },

                deductionText(ing) {
                    const u = this.selectedUnit(ing);
                    const qty = Number(ing.quantity_required || 0);
                    if (!u || qty <= 0) return '';
                    const baseQty = +(qty * Number(u.factor || 1)).toFixed(4);
                    if (Number(u.factor || 1) > 1) {
                        return `⚠ Deducts ${baseQty} ${u.base_abbr} per serving (${qty} full ${u.abbr})`;
                    }
                    if (bulkAbbrs.includes(u.abbr)) {
                        return `⚠ Deducts ${baseQty} ${u.base_abbr} per serving (container unit)`;
                    }
                    return `= Deducts ${baseQty} ${u.base_abbr} per serving`;
                },

                openQuickIngredient(variant, ing = null) {
                    this.quickTarget = { variant, ing };
                    this.quickError = '';
                    this.quickForm = {
                        item_name: '',
                        category_id: '',
                        base_unit_id: '',
                        reorder_level: '0',
                        has_conversion: false,
                        buying_unit_id: '',
                        conversion_factor: '',
                    };
                    this.quickOpen = true;
                },

                async saveQuickIngredient() {
                    this.quickSaving = true;
                    this.quickError = '';
                    try {
                        const res = await fetch(@json(route('inventory.items.quick-store')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify(this.quickForm),
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            this.quickError = Object.values(data.errors ?? {}).flat()[0] || data.message || 'Could not create inventory item.';
                            return;
                        }

                        this.inventoryOptions = [...this.inventoryOptions, data].sort((a, b) => a.name.localeCompare(b.name));

                        if (this.quickTarget?.ing) {
                            this.quickTarget.ing.inventory_item_id = String(data.id);
                            this.onIngredientChange(this.quickTarget.ing);
                        } else if (this.quickTarget?.variant) {
                            const emptyRow = this.quickTarget.variant.ingredients.find(r => !r.inventory_item_id);
                            if (emptyRow) {
                                emptyRow.inventory_item_id = String(data.id);
                                this.onIngredientChange(emptyRow);
                            } else {
                                this.quickTarget.variant.ingredients.push({
                                    key: this.nextKey++,
                                    inventory_item_id: String(data.id),
                                    quantity_required: '',
                                    unit_id: String(data.units[0]?.id ?? ''),
                                });
                            }
                        }

                        this.quickOpen = false;
                    } catch (e) {
                        this.quickError = 'Connection error while creating inventory item.';
                    } finally {
                        this.quickSaving = false;
                    }
                },
            };
        };
    </script>

</x-app-layout>
