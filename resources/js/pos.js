const PAGE_SIZE = 10;

// Money is calculated in centavos to avoid rounding errors.
const toCents = (value) => Math.round(Number(value || 0) * 100);

const newToken = () => `${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 12)}`;

export default function posPage({ products, discounts, storeUrl, icons }) {
    return {
        products,
        discounts,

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
        customerName: '',
        pickup: '',
        instructions: '',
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
            const rank = (name) => {
                if (/laundry/i.test(name)) return 2;
                return /add[\s-]*ons?/i.test(name) ? 1 : 0;
            };
            const names = [...new Set(this.products.map((p) => p.category))]
                .sort((a, b) => rank(a) - rank(b) || a.localeCompare(b));

            return ['All', ...names];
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
                (this.category === 'All' || product.category === this.category)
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

            if (product.variants.length === 1 && only.groups.length === 0) {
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
                    laundry: product.laundry,
                    modifiers: ids,
                    note,
                    unitCents: options.reduce((sum, o) => sum + toCents(o.price), toCents(variant.price)),
                    quantity: 1,
                });
            }

            this.notify('success', 'Added to cart', product.name, 2000);
        },

        changeQuantity(line, step) {
            if (this.saving) return;

            line.quantity = Math.min(999, line.quantity + step);

            if (line.quantity < 1) {
                this.cart = this.cart.filter((other) => other.key !== line.key);
            }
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
            if (this.hasLaundry && !this.customerName.trim()) return 'Enter the customer name for the laundry order.';
            if (this.paymentMethod === 'cash') {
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
            this.customerName = '';
            this.pickup = '';
            this.instructions = '';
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

            try {
                const { data } = await window.axios.post(storeUrl, {
                    token: this.token,
                    order_type: this.hasCafe ? this.orderType : null,
                    discount_id: this.discountId,
                    payment_method: this.paymentMethod,
                    amount_received: isCash ? (toCents(this.amountReceived) / 100).toFixed(2) : null,
                    gcash_reference: isCash ? null : this.gcashReference,
                    gcash_confirmed: !isCash && this.gcashConfirmed,
                    expected_total: (this.totalCents / 100).toFixed(2),
                    customer_name: this.hasLaundry ? this.customerName.trim() : null,
                    pickup_datetime: this.hasLaundry && this.pickup ? this.pickup : null,
                    laundry_instructions: this.hasLaundry ? this.instructions.trim() || null : null,
                    items: this.cart.map((line) => ({
                        item_id: line.itemId,
                        quantity: line.quantity,
                        modifiers: line.modifiers,
                        note: line.note || null,
                    })),
                });

                this.resetCart();
                this.cartOpen = false;
                this.notify(
                    'success',
                    `Order #${data.order_number} placed`,
                    `Total ${this.peso(toCents(data.total))}`
                        + (isCash ? ` · Change ${this.peso(toCents(data.change))}` : ' · Paid via GCash'),
                    0,
                );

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