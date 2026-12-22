const PAGE_SIZE = 12;

// Money is calculated in centavos to avoid rounding errors.
const toCents = (value) => Math.round(Number(value || 0) * 100);

const newToken = () => `${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 12)}`;

const blankLoad = () => ({
    mode: 'drop_off',
    customer: '',
    tag: '',
    services: {}, // item id => quantity (loads or pieces)
    serviceWeights: {}, // item id => weight string (kg) for per-load services
    extras: {}, // item id => quantity
    notes: '',
});

export default function posPage({ products, discounts, usedTags, maxLoadKg = 8, storeUrl, icons }) {
    const loadLimitKg = Number(maxLoadKg) > 0 ? Number(maxLoadKg) : 8;

    return {
        products,
        discounts,
        usedTags: [...usedTags],
        maxLoadKg: loadLimitKg,
        minLoadKg: Math.min(4, loadLimitKg),

        // Catalog
        search: '',
        category: 'All',
        page: 1,

        // Choice popup
        picking: null,
        variantId: null,
        chosen: [],
        note: '',
        modalQty: 1,

        // Cart
        cart: [],
        cartOpen: false,
        orderType: 'dine_in',
        discountId: null,
        paymentMethod: 'cash',
        amountReceived: '',
        gcashReference: '',
        gcashConfirmed: false,

        // New Laundry
        load: blankLoad(),
        savedLoad: null,
        autoTag: '', // the tag filled in by the system, so it can be removed for self service
        lastCategory: 'All',

        token: newToken(),
        saving: false,

        alerts: [],
        alertId: 0,

        init() {
            if (new URLSearchParams(window.location.search).get('tab') === 'laundry') {
                this.openLaundry();
            }

            // Warn before leaving with an unfinished order.
            window.addEventListener('beforeunload', (event) => {
                if (this.cart.length && !window.jlcIdleSignOut) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });
        },

        // ---------- Catalog ----------
        get categories() {
            const seen = new Set();
            const dynamic = [];

            this.products
                .filter((p) => !p.laundry)
                .forEach((p) => {
                    const cat = String(p.category || '').trim();
                    if (cat && !seen.has(cat.toLowerCase())) {
                        seen.add(cat.toLowerCase());
                        dynamic.push(cat);
                    }
                });

            dynamic.sort((a, b) => a.localeCompare(b));

            const hasLaundry = this.products.some((p) => p.laundry);
            return hasLaundry ? ['All', ...dynamic, 'Laundry'] : ['All', ...dynamic];
        },

        categoryLabel(name) {
            return name;
        },

        get hasFilters() {
            return !this.isLaundry && (this.search !== '' || this.category !== 'All');
        },

        resetFilters() {
            this.search = '';
            this.selectCategory('All');
        },

        icon(category) {
            const rules = [
                [/^all$/i, 'icons_border-all'],
                [/laundry/i, 'icons_laundry'],
                [/add[\s-]*on/i, 'icons_add'],
                [/matcha/i, 'icons_ice_matcha'],
                [/milk\s*tea/i, 'icons_milktea'],
                [/latte/i, 'icons_milk_latte'],
                [/coffee/i, 'icons_coffee'],
                [/fr[a]?pp?[e]?|freppe/i, 'icons_freppe'],
                [/soda|pop/i, 'icons_soda_pop'],
                [/food|snack|meal|b1[bt]|burger/i, 'icons_food_b1b'],
            ];
            const match = rules.find(([pattern]) => pattern.test(category));

            return `${icons}/${match ? match[1] : 'icons_shopping_bag'}.png`;
        },

        get filtered() {
            const term = this.search.trim().toLowerCase();
            const activeCat = this.category.toLowerCase();

            return this.products.filter((product) =>
                !product.laundry
                && (this.category === 'All' || String(product.category || '').trim().toLowerCase() === activeCat)
                && (!term || [product.name, product.description, product.category, ...product.variants.map((v) => v.label)]
                    .join(' ').toLowerCase().includes(term)));
        },

        get totalPages() {
            return Math.max(1, Math.ceil(this.filtered.length / PAGE_SIZE));
        },

        get visible() {
            const start = (this.page - 1) * PAGE_SIZE;

            return this.filtered.slice(start, start + PAGE_SIZE);
        },

        // 1 2 3 ... 67 68
        get pageList() {
            const last = this.totalPages;
            const wanted = [...new Set([1, 2, this.page - 1, this.page, this.page + 1, last - 1, last])]
                .filter((n) => n >= 1 && n <= last)
                .sort((a, b) => a - b);
            const list = [];

            wanted.forEach((n, index) => {
                if (index && n - wanted[index - 1] > 1) list.push({ key: `gap-${n}`, number: null });
                list.push({ key: `page-${n}`, number: n });
            });

            return list;
        },

        goTo(number) {
            this.page = Math.min(Math.max(number, 1), this.totalPages);
            if (this.$refs.grid) this.$refs.grid.scrollTop = 0;
        },

        // ---------- Choice popup ----------
        select(product) {
            const [only] = product.variants;

            // Only bypass the popup when there is 1 variant and zero modifier groups.
            if (product.variants.length === 1 && !only.groups.length) {
                this.addToCart(product, only, [], '', 1);
                return;
            }

            this.picking = product;
            this.variantId = product.variants.length === 1 ? only.id : product.variants[0]?.id ?? null;
            this.chosen = [];
            this.note = '';
            this.modalQty = 1;
        },

        get variant() {
            return this.picking?.variants.find((v) => v.id === this.variantId) ?? null;
        },

        get requiredGroups() {
            return this.variant?.groups.filter((group) => group.required) ?? [];
        },

        get optionalGroups() {
            return this.variant?.groups.filter((group) => !group.required) ?? [];
        },

        get modalUnitCents() {
            if (!this.variant) return 0;
            const options = this.variant.groups
                .flatMap((group) => group.options)
                .filter((option) => this.chosen.includes(option.id));
            return options.reduce((sum, o) => sum + toCents(o.price), toCents(this.variant.price));
        },

        chooseVariant(id) {
            this.variantId = id;
            this.chosen = [];
        },

        toggleOption(group, optionId) {
            const wasChosen = this.chosen.includes(optionId);

            if (group.required) {
                const siblings = group.options.map((o) => o.id);
                this.chosen = [...this.chosen.filter((id) => !siblings.includes(id)), optionId];
            } else {
                this.chosen = wasChosen
                    ? this.chosen.filter((id) => id !== optionId)
                    : [...this.chosen, optionId];
            }
        },

        get canAdd() {
            return !!this.variant && this.variant.groups
                .filter((group) => group.required)
                .every((group) => group.options.some((o) => this.chosen.includes(o.id)));
        },

        confirmChoice() {
            if (!this.canAdd) return;

            const options = this.variant.groups
                .flatMap((group) => group.options)
                .filter((option) => this.chosen.includes(option.id));

            this.addToCart(this.picking, this.variant, options, this.note.trim(), this.modalQty);
            this.picking = null;
        },

        // ---------- Cart ----------
        addToCart(product, variant, options, note, qty = 1) {
            if (this.saving) return;

            const ids = options.map((o) => o.id).sort((a, b) => a - b);
            const key = `${variant.id}|${ids.join(',')}|${note}`;
            const existing = this.cart.find((line) => line.key === key);

            if (existing) {
                this.changeQuantity(existing, qty);
            } else {
                const choices = [
                    product.variants.length > 1 ? variant.label : null,
                    ...options.map((o) => o.name),
                ].filter(Boolean);

                this.cart.push({
                    key,
                    itemId: variant.id,
                    name: product.name,
                    detail: choices.join(', '),
                    laundry: false,
                    modifiers: ids,
                    note,
                    unitCents: options.reduce((sum, o) => sum + toCents(o.price), toCents(variant.price)),
                    quantity: Math.min(999, Math.max(1, qty)),
                });
            }

            this.fixPayment();
            this.notify('success', 'Added to cart', `${qty > 1 ? qty + '× ' : ''}${product.name}`, 1800);
        },

        changeQuantity(line, step) {
            if (this.saving) return;

            line.quantity = Math.min(999, line.quantity + step);

            if (line.quantity < 1) {
                this.cart = this.cart.filter((other) => other.key !== line.key);
            }

            // If the last main laundry service was removed, clear the laundry load and any add-ons.
            if (line.laundry && !this.cart.some((other) => other.laundry && other.main)) {
                this.removeLoad();
                this.notify('info', 'Laundry removed', 'The laundry load and its add-ons were removed.');
                return;
            }

            this.fixPayment();
        },

        // Pay Later is available whenever the cart includes a laundry load.
        get canPayLater() {
            return this.hasLaundry;
        },

        /** Goes back to Cash when the cart no longer allows Pay Later. */
        fixPayment() {
            if (this.paymentMethod === 'pay_later' && !this.canPayLater) {
                this.paymentMethod = 'cash';
            }
        },

        choosePayLater() {
            this.paymentMethod = 'pay_later';
            this.amountReceived = '';
            this.gcashReference = '';
            this.gcashConfirmed = false;
        },

        // ---------- New Laundry ----------
        get isLaundry() {
            return this.category === 'Laundry';
        },

        selectCategory(name) {
            if (name === 'Laundry') {
                this.openLaundry();
                return;
            }

            this.category = name;
            this.page = 1;
        },

        openLaundry() {
            // A load already in the cart is opened again for changes.
            if (this.savedLoad) {
                this.load = {
                    ...this.savedLoad,
                    services: {},
                    serviceWeights: { ...(this.savedLoad.serviceWeights || {}) },
                    extras: {},
                };
                this.cart.filter((line) => line.laundry && line.main)
                    .forEach((line) => { this.load.services[line.itemId] = line.quantity; });
                this.cart.filter((line) => line.laundry && !line.main)
                    .forEach((line) => { this.load.extras[line.itemId] = line.quantity; });
            } else if (!this.load.tag && this.load.mode === 'drop_off') {
                // A new drop off load starts with the next free basket tag. Staff can still type another.
                this.load.tag = this.nextFreeTag();
                this.autoTag = this.load.tag;
            }

            this.lastCategory = this.isLaundry ? this.lastCategory : this.category;
            this.category = 'Laundry';
            this.$nextTick(() => { this.$refs.laundryForm.scrollTop = 0; });
        },

        leaveLaundry() {
            this.category = this.lastCategory;
        },

        setMode(mode) {
            if (this.load.mode === mode) return;

            this.load.mode = mode;
            this.load.services = {};
            this.load.serviceWeights = {};

            // Self service customers stay with their laundry, so no basket tag is needed.
            // Drop off gets the next free tag unless one was typed.
            if (mode === 'self_service') {
                if (this.load.tag === this.autoTag) this.load.tag = '';
            } else if (!this.load.tag) {
                this.load.tag = this.nextFreeTag();
            }

            this.autoTag = mode === 'drop_off' ? this.load.tag : '';
        },

        laundryItems(group) {
            return this.products
                .filter((product) => product.laundry && product.group === group)
                .map((product) => ({
                    id: product.variants[0].id,
                    name: product.name,
                    label: product.label,
                    group,
                    countsAsLoad: !!product.counts_as_load,
                    countsAsPiece: !!product.counts_as_piece,
                    usesWeight: !!product.counts_as_load || group === 'self_service',
                    cents: toCents(product.variants[0].price),
                }));
        },

        get serviceOptions() {
            return this.laundryItems(this.load.mode);
        },

        loadsForWeight(weight) {
            const kg = Number(weight);
            if (!(kg > 0)) return 0;
            return Math.max(1, Math.ceil(kg / this.maxLoadKg));
        },

        onServiceWeightInput(id) {
            const raw = this.load.serviceWeights[id];
            const kg = Number(raw);

            if (kg > 0) {
                this.load.services[id] = this.loadsForWeight(kg);
            } else {
                this.load.services[id] = 1;
            }
        },

        isUnderMinWeight(id) {
            const kg = Number(this.load.serviceWeights[id]);
            return kg > 0 && kg < this.minLoadKg;
        },

        get totalLaundryWeight() {
            if (this.load.mode === 'self_service') {
                let regularMax = 0;
                let bedsheetMax = 0;

                this.serviceOptions.forEach((option) => {
                    if (option.usesWeight && (this.load.services[option.id] || 0) > 0) {
                        const kg = Number(this.load.serviceWeights[option.id] || 0);
                        if (kg > 0) {
                            if (/bedsheet/i.test(option.label)) {
                                bedsheetMax = Math.max(bedsheetMax, kg);
                            } else {
                                regularMax = Math.max(regularMax, kg);
                            }
                        }
                    }
                });

                return Math.round((regularMax + bedsheetMax) * 100) / 100;
            }

            let sum = 0;
            this.serviceOptions.forEach((option) => {
                if (option.usesWeight && (this.load.services[option.id] || 0) > 0) {
                    const kg = Number(this.load.serviceWeights[option.id] || 0);
                    if (kg > 0) sum += kg;
                }
            });
            return Math.round(sum * 100) / 100;
        },

        get selectedServiceCount() {
            return this.serviceOptions.filter((s) => (this.load.services[s.id] || 0) > 0).length;
        },

        stepService(id, amount) {
            const quantity = (Number(this.load.services[id]) || 0) + amount;
            const next = Math.min(999, Math.max(0, quantity));
            this.load.services[id] = next;
            if (next === 0) {
                delete this.load.serviceWeights[id];
            }
        },

        setServiceLoads(id, value) {
            const parsed = parseInt(value, 10);
            if (Number.isNaN(parsed) || parsed < 1) {
                this.load.services[id] = 1;
                return;
            }
            this.load.services[id] = Math.min(999, parsed);
        },

        toggleService(id) {
            if ((this.load.services[id] || 0) > 0) {
                this.load.services[id] = 0;
                delete this.load.serviceWeights[id];
                return;
            }

            const option = this.serviceOptions.find((s) => s.id === id);
            if (option?.usesWeight) {
                // In Self Service, copy matching Wash/Dry weight automatically if already entered.
                if (this.load.mode === 'self_service' && !this.load.serviceWeights[id]) {
                    const isBedsheet = /bedsheet/i.test(option.label);
                    const sibling = this.serviceOptions.find((s) =>
                        s.id !== id
                        && /bedsheet/i.test(s.label) === isBedsheet
                        && Number(this.load.serviceWeights[s.id] || 0) > 0
                    );
                    if (sibling) {
                        this.load.serviceWeights[id] = this.load.serviceWeights[sibling.id];
                    }
                }
                const kg = Number(this.load.serviceWeights[id] || 0);
                this.load.services[id] = kg > 0 ? this.loadsForWeight(kg) : 1;
            } else {
                this.load.services[id] = 1;
            }
        },

        selectSelfPair(kind) {
            const isBedsheet = kind === 'bedsheet';
            const pair = this.serviceOptions.filter((s) => /bedsheet/i.test(s.label) === isBedsheet);
            if (!pair.length) return;

            const existingWeight = pair
                .map((s) => this.load.serviceWeights[s.id])
                .find((w) => Number(w || 0) > 0);

            pair.forEach((s) => {
                if (existingWeight && !this.load.serviceWeights[s.id]) {
                    this.load.serviceWeights[s.id] = existingWeight;
                }
                const kg = Number(this.load.serviceWeights[s.id] || 0);
                this.load.services[s.id] = kg > 0 ? this.loadsForWeight(kg) : 1;
            });
        },

        get extraSections() {
            const sections = [{ title: 'Add Ons', items: this.laundryItems('add_on') }];

            if (this.load.mode === 'self_service') {
                sections.push({ title: 'Self Service', items: this.laundryItems('self_extra') });
            }

            return sections;
        },

        get loadTotalCents() {
            const serviceCents = this.serviceOptions
                .reduce((sum, item) => sum + item.cents * (this.load.services[item.id] || 0), 0);
            const extrasCents = this.extraSections
                .flatMap((section) => section.items)
                .reduce((sum, item) => sum + item.cents * (this.load.extras[item.id] || 0), 0);

            return serviceCents + extrasCents;
        },

        step(id, amount) {
            const quantity = (this.load.extras[id] || 0) + amount;

            this.load.extras[id] = Math.min(999, Math.max(0, quantity));
        },

        /**
         * Assign keeps the number the cashier typed (formatted as #0005) when it
         * is free. It only picks the lowest free tag when the field is empty.
         */
        assignTag() {
            const used = new Set(this.usedTags);
            const typed = this.formatTag(this.load.tag);

            if (typed === null) {
                this.notify('warning', 'Check the basket tag', 'The basket tag must be a number, such as #0001.');
                return;
            }

            if (typed) {
                if (used.has(typed)) {
                    this.notify('warning', 'Basket tag in use', `Basket tag ${typed} is still in use. Choose another number, or clear the field and press Assign for a free one.`);
                    return;
                }

                this.load.tag = typed;
                return;
            }

            this.load.tag = this.nextFreeTag();
        },

        /** The lowest basket tag that is not in use, such as "#0003". */
        nextFreeTag() {
            const used = new Set(this.usedTags);
            let number = 1;
            let tag = '#0001';

            while (used.has(tag)) {
                number += 1;
                tag = '#' + String(number).padStart(4, '0');
            }

            return tag;
        },

        /** "#0001" from "1" or "#1"; empty when no tag; null when invalid. */
        formatTag(value) {
            const text = String(value).trim();

            if (!text) return '';
            if (!/^#?\d{1,6}$/.test(text) || !Number(text.replace('#', ''))) return null;

            return '#' + String(Number(text.replace('#', ''))).padStart(4, '0');
        },

        get loadProblem() {
            const tag = this.formatTag(this.load.tag);

            if (tag === null) return 'The basket tag must be a number, such as #0001.';
            if (tag && this.usedTags.includes(tag)) return `Basket tag ${tag} is still in use. Choose another number, or clear the field and press Assign for a free one.`;

            const selected = this.serviceOptions.filter((o) => (this.load.services[o.id] || 0) > 0);
            if (!selected.length) return 'Select at least one service type.';

            for (const option of selected) {
                if (!option.usesWeight) continue;

                const rawWeight = this.load.serviceWeights[option.id];
                const trimmed = String(rawWeight ?? '').trim();
                if (trimmed === '') continue;

                const weight = Number(rawWeight);

                if (!(weight > 0) || weight > 999.99) {
                    return `Enter a valid weight (kg) for ${option.label}.`;
                }
                if (!/^\d+(\.\d{1,2})?$/.test(trimmed)) {
                    return `Use up to 2 decimal places for ${option.label} weight.`;
                }
                if (this.load.mode === 'self_service' && weight > (this.load.services[option.id] * this.maxLoadKg)) {
                    return `${option.label} is limited to ${this.maxLoadKg} kg per load.`;
                }
            }

            if (this.totalLaundryWeight > 999.99) {
                return 'Total load weight cannot exceed 999.99 kg.';
            }

            return null;
        },

        saveLoad(preferredMethod = null) {
            if (this.saving) return;

            if (this.loadProblem) {
                this.notify('warning', 'Check the laundry details', this.loadProblem);
                return;
            }

            const isUpdate = !!this.savedLoad;
            const mainLines = this.serviceOptions
                .filter((item) => (this.load.services[item.id] || 0) > 0)
                .map((item) => {
                    const weight = item.usesWeight ? this.load.serviceWeights[item.id] : null;
                    const line = this.laundryLine(item, this.load.services[item.id], true);
                    if (weight) {
                        line.detail = `${line.detail} · ${weight} kg`;
                    }
                    return line;
                });
            const extraLines = this.extraSections
                .flatMap((section) => section.items)
                .filter((item) => this.load.extras[item.id] > 0)
                .map((item) => this.laundryLine(item, this.load.extras[item.id], false));

            this.cart = [...this.cart.filter((line) => !line.laundry), ...mainLines, ...extraLines];
            this.load.tag = this.formatTag(this.load.tag);
            const totalKg = this.totalLaundryWeight;
            this.savedLoad = {
                ...this.load,
                weight: totalKg > 0 ? totalKg.toFixed(2).replace(/\.?0+$/, '') : null,
                services: {},
                serviceWeights: { ...this.load.serviceWeights },
                extras: {},
            };
            if (preferredMethod === 'pay_later' && this.canPayLater) {
                this.choosePayLater();
            } else if (preferredMethod === 'cash' && this.paymentMethod === 'pay_later') {
                this.paymentMethod = 'cash';
            } else {
                this.fixPayment();
            }
            this.leaveLaundry();
            if (window.innerWidth <= 1080) {
                this.cartOpen = true;
            }
            this.notify(
                'success',
                isUpdate ? 'Laundry updated' : 'Laundry added',
                this.paymentMethod === 'pay_later'
                    ? 'Ready to save as Unpaid (Pay Later) in Current Order.'
                    : 'Review the order summary and complete payment.',
                3000,
            );
        },

        laundryLine(item, quantity, main) {
            const groups = { drop_off: 'Drop Off', self_service: 'Self Service', self_extra: 'Self Service', add_on: 'Add On' };

            return {
                key: `laundry-${item.id}`,
                itemId: item.id,
                name: item.label,
                detail: groups[item.group],
                laundry: true,
                main,
                modifiers: [],
                note: '',
                unitCents: item.cents,
                quantity,
            };
        },

        removeLoad() {
            this.cart = this.cart.filter((line) => !line.laundry);
            this.savedLoad = null;
            this.load = blankLoad();
            this.fixPayment();
            this.refreshLoadForm();
        },

        get itemCount() {
            return this.cart.reduce((sum, line) => sum + line.quantity, 0);
        },

        get hasCafe() {
            return this.cart.some((line) => !line.laundry);
        },

        get hasLaundry() {
            return this.cart.some((line) => line.laundry);
        },

        get subtotalCents() {
            return this.cart.reduce((sum, line) => sum + line.unitCents * line.quantity, 0);
        },

        get discountCents() {
            const discount = this.discounts.find((d) => d.id === this.discountId);

            // percentage x 100, so the math stays in whole numbers
            return discount
                ? Math.round((this.subtotalCents * toCents(discount.percentage)) / 10000)
                : 0;
        },

        get totalCents() {
            return this.subtotalCents - this.discountCents;
        },

        get changeCents() {
            if (this.paymentMethod !== 'cash') return 0;

            return Math.max(0, toCents(this.amountReceived) - this.totalCents);
        },

        get cashShortCents() {
            if (this.paymentMethod !== 'cash' || this.amountReceived === '' || this.amountReceived === null) return 0;

            return Math.max(0, this.totalCents - toCents(this.amountReceived));
        },

        exactTender() {
            this.amountReceived = (this.totalCents / 100).toFixed(2);
        },

        quickTender(pesos) {
            this.amountReceived = String(pesos);
        },

        peso(cents) {
            return '₱ ' + (cents / 100).toLocaleString('en-PH', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        },

        /** First thing that still needs to be filled in, or null. */
        get problem() {
            if (!this.cart.length) return 'The cart is empty.';
            if (this.paymentMethod === 'pay_later') {
                if (!this.canPayLater) return 'Pay Later is only available when the order includes laundry.';
            } else if (this.paymentMethod === 'cash') {
                if (this.amountReceived === '' || this.amountReceived === null) return 'Enter the amount received.';
                if (toCents(this.amountReceived) < this.totalCents) return 'The amount received is less than the total.';
            } else if (!/^\d{4}$/.test(this.gcashReference)) {
                return 'Enter the GCash 4-digit reference number.';
            } else if (!this.gcashConfirmed) {
                return 'Confirm that the GCash payment was received.';
            }

            return null;
        },

        resetCart() {
            this.cart = [];
            this.orderType = 'dine_in';
            this.discountId = null;
            this.paymentMethod = 'cash';
            this.amountReceived = '';
            this.gcashReference = '';
            this.gcashConfirmed = false;
            this.load = blankLoad();
            this.savedLoad = null;
            this.token = newToken();
            this.refreshLoadForm();
        },

        /** The laundry form stays open beside the order, so a cleared load needs a new tag. */
        refreshLoadForm() {
            if (this.isLaundry) this.openLaundry();
        },

        async placeOrder() {
            if (this.saving) return;

            // The laundry form and the order are on one screen, so an unfinished load is easy to miss.
            if (this.isLaundry && this.selectedServiceCount > 0) {
                this.notify(
                    'warning',
                    'Laundry load not added yet',
                    'Add or update the laundry load first, or press Cancel, then place the order.',
                    4000,
                );
                return;
            }

            if (this.problem) {
                this.notify('warning', 'Check the order', this.problem);
                return;
            }

            this.saving = true;
            const isCash = this.paymentMethod === 'cash';
            const isGcash = this.paymentMethod === 'gcash';
            const payLater = this.paymentMethod === 'pay_later';
            const laundry = this.hasLaundry ? this.savedLoad : null;

            try {
                const { data } = await window.axios.post(storeUrl, {
                    token: this.token,
                    order_type: this.hasCafe ? this.orderType : null,
                    discount_id: this.discountId,
                    payment_method: this.paymentMethod,
                    amount_received: isCash ? (toCents(this.amountReceived) / 100).toFixed(2) : null,
                    gcash_reference: isGcash ? this.gcashReference : null,
                    gcash_confirmed: isGcash && this.gcashConfirmed,
                    expected_total: (this.totalCents / 100).toFixed(2),
                    customer_name: laundry?.customer.trim() || null,
                    laundry_instructions: laundry?.notes.trim() || null,
                    laundry: laundry ? {
                        service_mode: laundry.mode,
                        basket_tag: laundry.tag || null,
                        load_weight: laundry.weight ? String(laundry.weight) : null,
                    } : null,
                    items: this.cart.map((line) => ({
                        item_id: line.itemId,
                        quantity: line.quantity,
                        modifiers: line.modifiers,
                        note: line.note || null,
                    })),
                });

                if (laundry?.tag) this.usedTags.push(laundry.tag);

                this.resetCart();
                this.cartOpen = false;

                // Only the newest order's change may stay on screen.
                this.alerts = this.alerts.filter((alert) => !alert.pinned);

                if (payLater) {
                    this.notify(
                        'success',
                        `Order #${data.order_number} saved`,
                        `Unpaid · Collect ${this.peso(toCents(data.total))} on the Laundry page.`,
                        3000,
                    );
                } else {
                    const givesChange = isCash && toCents(data.change) > 0;

                    this.notify(
                        'success',
                        `Order #${data.order_number} placed`,
                        `Total ${this.peso(toCents(data.total))}`
                            + (isCash ? ` · Change ${this.peso(toCents(data.change))}` : ' · Paid via GCash'),
                        // Change stays for 30 seconds, so there is time to count it out.
                        givesChange ? 30000 : 3000,
                        givesChange,
                    );
                }

                if (data.untracked.length) {
                    this.notify(
                        'warning',
                        'Stock not deducted',
                        `No active recipe or consumables set for: ${data.untracked.join(', ')}.`,
                        3000,
                    );
                }
            } catch (error) {
                this.notify('error', 'Order not placed', this.errorMessage(error), 3000);
            } finally {
                this.saving = false;
            }
        },

        errorMessage(error) {
            const { response } = error;

            if (!response) {
                return 'No response from the server. Check the connection, then press Place Order again. It will not be saved twice.';
            }
            if (response.status === 419 || response.status === 401) {
                return 'Your session expired. Refresh the page and sign in again.';
            }
            if (response.status === 422) {
                return Object.values(response.data.errors ?? {}).flat().join(' ') || response.data.message;
            }
            if (response.status === 403 || response.status === 409) {
                return response.data.message;
            }

            return 'Something went wrong while saving. Ask the Owner to check the Sales Log in the Finance Report before trying again.';
        },

        // ---------- Alerts ----------
        notify(type, title, message, timeout = 3000, pinned = false) {
            const id = ++this.alertId;

            // At most three alerts. A pinned one is not pushed out by newer ones.
            const kept = this.alerts.filter((alert) => alert.pinned);
            const others = this.alerts.filter((alert) => !alert.pinned).slice(kept.length ? -1 : -2);
            this.alerts = [...kept, ...others, { id, type, title, message, pinned }];

            const duration = timeout > 0 ? timeout : 3000;
            setTimeout(() => this.dismiss(id), duration);
        },

        dismiss(id) {
            this.alerts = this.alerts.filter((alert) => alert.id !== id);
        },
    };
}
