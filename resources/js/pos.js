const PAGE_SIZE = 10;

// Money is calculated in centavos to avoid rounding errors.
const toCents = (value) => Math.round(Number(value || 0) * 100);

const newToken = () => `${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 12)}`;

// The category buttons are fixed, as in the Figma design:
// [button, label, saved product categories it covers]
const CATEGORIES = [
    ['Coffee', 'Coffee', /^coffee$/i],
    ['Iced Matcha', 'Ice Matcha', /^ice[d]? matcha$/i],
    ['Milk Latte', 'Milk Latte', /^milk latte$/i],
    ['Frappe', 'Freppe', /^fr[ae]ppe?$/i],
    ['Soda Pop', 'Soda Pop', /^soda ?pop$/i],
    ['Food B1T1', 'Food B1B', /^food( b1[tb]1?)?$/i],
    ['Milktea', 'Milktea', /^milk ?tea$/i],
    ['Add Ons', 'Add Ons', /^add[ -]?ons?$/i],
];

// Which button a saved category belongs to. Others are listed under All only.
const chipFor = (category) => CATEGORIES.find(([, , pattern]) => pattern.test(category.trim()))?.[0] ?? null;

const blankLoad = () => ({
    mode: 'drop_off',
    customer: '',
    tag: '',
    weight: '',
    service: '', // item id, or two ids such as "4,5" for wash and dry
    extras: {}, // item id => quantity
    notes: '',
});

export default function posPage({ products, discounts, usedTags, storeUrl, icons }) {
    return {
        products,
        discounts,
        usedTags: [...usedTags],

        // Catalog
        search: '',
        category: 'All',
        page: 1,

        // Choice popup
        picking: null,
        variantId: null,
        chosen: [],
        note: '',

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
            // Warn before leaving with an unfinished order.
            window.addEventListener('beforeunload', (event) => {
                if (this.cart.length) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });
        },

        // ---------- Catalog ----------
        get categories() {
            return ['All', ...CATEGORIES.map(([name]) => name), 'Laundry'];
        },

        categoryLabel(name) {
            return CATEGORIES.find(([chip]) => chip === name)?.[1] ?? name;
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

            return this.products.filter((product) =>
                !product.laundry
                && (this.category === 'All' || chipFor(product.category) === this.category)
                && (!term || [product.name, product.description, ...product.variants.map((v) => v.label)]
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
        },

        // ---------- Choice popup ----------
        select(product) {
            const [only] = product.variants;

            // The popup only appears when there is something to choose.
            if (product.variants.length === 1 && !only.groups.some((group) => group.required)) {
                this.addToCart(product, only, [], '');
                return;
            }

            this.picking = product;
            this.variantId = product.variants.length === 1 ? only.id : null;
            this.chosen = [];
            this.note = '';
        },

        get variant() {
            return this.picking?.variants.find((v) => v.id === this.variantId) ?? null;
        },

        get requiredGroups() {
            return this.variant?.groups.filter((group) => group.required) ?? [];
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

            this.addToCart(this.picking, this.variant, options, this.note.trim());
            this.picking = null;
        },

        // ---------- Cart ----------
        addToCart(product, variant, options, note) {
            if (this.saving) return;

            const ids = options.map((o) => o.id).sort((a, b) => a - b);
            const key = `${variant.id}|${ids.join(',')}|${note}`;
            const existing = this.cart.find((line) => line.key === key);

            if (existing) {
                this.changeQuantity(existing, 1);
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
                    quantity: 1,
                });
            }

            this.fixPayment();
            this.notify('success', 'Added to cart', product.name, 2000);
        },

        changeQuantity(line, step) {
            if (this.saving) return;

            // A load has exactly one service, so removing it removes the load.
            if (line.main) {
                if (step < 0) {
                    this.removeLoad();
                    this.notify('info', 'Laundry removed', 'The laundry load and its add-ons were removed.');
                }
                return;
            }

            line.quantity = Math.min(999, line.quantity + step);

            if (line.quantity < 1) {
                this.cart = this.cart.filter((other) => other.key !== line.key);
            }

            this.fixPayment();
        },

        // Pay Later is only for a cart with laundry and nothing else.
        get canPayLater() {
            return this.hasLaundry && !this.hasCafe;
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
                this.load = { ...this.savedLoad, extras: {} };
                this.cart.filter((line) => line.laundry && !line.main)
                    .forEach((line) => { this.load.extras[line.itemId] = line.quantity; });
            } else if (!this.load.tag && this.load.mode === 'drop_off') {
                // A new drop off load starts with the next free basket tag. Staff can still type another.
                this.load.tag = this.nextFreeTag();
                this.autoTag = this.load.tag;
            }

            this.lastCategory = this.isLaundry ? this.lastCategory : this.category;
            this.category = 'Laundry';
        },

        leaveLaundry() {
            this.category = this.lastCategory;
        },

        setMode(mode) {
            if (this.load.mode === mode) return;

            this.load.mode = mode;
            this.load.service = '';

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
                    cents: toCents(product.variants[0].price),
                }));
        },

        get serviceOptions() {
            const services = this.laundryItems(this.load.mode);
            const options = services.map((s) => ({ value: String(s.id), label: s.label, cents: s.cents }));

            if (this.load.mode === 'self_service') {
                services.filter((wash) => wash.label.includes('Wash')).forEach((wash) => {
                    const dry = services.find((s) => s.label === wash.label.replace('Wash', 'Dry'));

                    if (dry) {
                        options.push({
                            value: `${wash.id},${dry.id}`,
                            label: `${wash.label} + Dry`,
                            cents: wash.cents + dry.cents,
                        });
                    }
                });
            }

            return options;
        },

        get extraSections() {
            const sections = [{ title: 'Add Ons', items: this.laundryItems('add_on') }];

            if (this.load.mode === 'self_service') {
                sections.push({ title: 'Self Service', items: this.laundryItems('self_extra') });
            }

            return sections;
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
            const weight = Number(this.load.weight);

            if (tag === null) return 'The basket tag must be a number, such as #0001.';
            if (tag && this.usedTags.includes(tag)) return `Basket tag ${tag} is still in use. Choose another number, or clear the field and press Assign for a free one.`;
            if (!(weight > 0) || weight > 999.99) return 'Enter the load weight in kg.';
            if (!/^\d+(\.\d{1,2})?$/.test(String(this.load.weight))) return 'Use up to 2 decimal places for the weight.';
            if (this.load.mode === 'self_service' && weight > 8) return 'Self service is limited to 8 kg per load.';
            if (!this.serviceOptions.some((o) => o.value === this.load.service)) return 'Select a service type.';

            return null;
        },

        saveLoad() {
            if (this.saving) return;

            if (this.loadProblem) {
                this.notify('warning', 'Check the laundry details', this.loadProblem);
                return;
            }

            const isUpdate = !!this.savedLoad;
            const services = this.laundryItems(this.load.mode);
            const mainLines = this.load.service.split(',')
                .map((id) => this.laundryLine(services.find((s) => s.id === Number(id)), 1, true));
            const extraLines = this.extraSections
                .flatMap((section) => section.items)
                .filter((item) => this.load.extras[item.id] > 0)
                .map((item) => this.laundryLine(item, this.load.extras[item.id], false));

            this.cart = [...this.cart.filter((line) => !line.laundry), ...mainLines, ...extraLines];
            this.load.tag = this.formatTag(this.load.tag);
            this.savedLoad = { ...this.load, extras: {} };
            this.leaveLaundry();
            this.cartOpen = true;
            this.notify('success', isUpdate ? 'Laundry updated' : 'Laundry added', 'Take the payment to save the order.', 3000);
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
                if (!this.canPayLater) return 'Pay Later is only available for laundry orders.';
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
        },

        async placeOrder() {
            if (this.saving) return;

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
                        load_weight: String(laundry.weight),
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
                if (payLater) {
                    this.notify(
                        'success',
                        `Order #${data.order_number} saved`,
                        `Unpaid · Collect ${this.peso(toCents(data.total))} on the Laundry page.`,
                        0,
                    );
                } else {
                    this.notify(
                        'success',
                        `Order #${data.order_number} placed`,
                        `Total ${this.peso(toCents(data.total))}`
                            + (isCash ? ` · Change ${this.peso(toCents(data.change))}` : ' · Paid via GCash'),
                        0,
                    );
                }

                if (data.untracked.length) {
                    this.notify(
                        'warning',
                        'Stock not deducted',
                        `No active recipe or consumables set for: ${data.untracked.join(', ')}.`,
                        0,
                    );
                }
            } catch (error) {
                this.notify('error', 'Order not placed', this.errorMessage(error), 0);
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

            return 'Something went wrong while saving. Check the Daily Sales Log before trying again.';
        },

        // ---------- Alerts ----------
        notify(type, title, message, timeout = 6000) {
            // A new result replaces older messages that stay on screen.
            if (timeout === 0 && type !== 'warning') this.alerts = [];

            const id = ++this.alertId;
            this.alerts = [...this.alerts.slice(-2), { id, type, title, message }];

            if (timeout) setTimeout(() => this.dismiss(id), timeout);
        },

        dismiss(id) {
            this.alerts = this.alerts.filter((alert) => alert.id !== id);
        },
    };
}
