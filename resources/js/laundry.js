// Money is compared in centavos to avoid rounding errors.
const toCents = (value) => Math.round(Number(value || 0) * 100);

// The "Collect Payment" popup on the Laundry page.
export default function laundryPage() {
    return {
        order: null, // { action, number, customer, tag, total }
        method: 'cash',
        received: '',
        reference: '',
        confirmed: false,
        submitting: false,

        openPayment(order) {
            this.order = order;
            this.setMethod('cash');
            this.submitting = false;
            this.$dispatch('open-modal', 'collect-payment');
        },

        setMethod(method) {
            this.method = method;
            this.received = '';
            this.reference = '';
            this.confirmed = false;
        },

        cleanReference() {
            this.reference = this.reference.replace(/\D/g, '').slice(0, 4);
        },

        get totalCents() {
            return toCents(this.order?.total);
        },

        get changeCents() {
            if (this.method !== 'cash') return 0;

            return Math.max(0, toCents(this.received) - this.totalCents);
        },

        get canSubmit() {
            if (!this.order || this.submitting) return false;

            if (this.method === 'cash') {
                return this.received !== '' && toCents(this.received) >= this.totalCents;
            }

            return /^\d{4}$/.test(this.reference) && this.confirmed;
        },

        peso(cents) {
            return '₱ ' + (cents / 100).toLocaleString('en-PH', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        },
    };
}
