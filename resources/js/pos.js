import Alpine from 'alpinejs';

Alpine.data('posCart', (initial) => ({
    packages: initial.packages,
    products: initial.products,
    items: [],
    member: null,
    query: '',
    results: [],
    searching: false,
    discount: 0,
    discountInput: '',
    paymentMethod: 'cash',
    guestName: '',
    guestPhone: '',
    note: '',

    init() {
        this.discountInput = this.formatRupiah(this.discount);
    },

    formatRupiah(value) {
        const digits = String(value ?? '')
            .replace(/\D+/g, '')
            .replace(/^0+(?=\d)/, '');

        return digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
    },

    updateDiscount(value) {
        const digits = String(value ?? '')
            .replace(/\D+/g, '')
            .replace(/^0+(?=\d)/, '');

        this.discount = Number(digits) || 0;
        this.discountInput = this.formatRupiah(digits);
    },

    get subtotal() {
        return this.items.reduce((total, item) => total + item.price * item.qty, 0);
    },

    get discountValue() {
        return Math.min(Math.max(Number(this.discount) || 0, 0), this.subtotal);
    },

    get total() {
        return this.subtotal - this.discountValue;
    },

    get hasGuestPackage() {
        return this.items.some((item) => item.type === 'package' && ! item.requires_member);
    },

    addItem(type, entity) {
        const existing = this.items.find((item) => item.type === type && item.id === entity.id);

        if (existing) {
            if (existing.max_stock !== null && existing.qty >= existing.max_stock) {
                return;
            }

            existing.qty += 1;
            return;
        }

        if (type === 'product' && entity.stock !== undefined && entity.stock < 1) {
            return;
        }

        this.items.push({
            type,
            id: entity.id,
            name: entity.name,
            price: entity.price,
            qty: 1,
            max_stock: entity.stock ?? null,
            requires_member: entity.requires_member ?? false,
        });
    },

    decrement(item) {
        if (item.qty <= 1) {
            this.remove(item);
            return;
        }

        item.qty -= 1;
    },

    remove(item) {
        this.items = this.items.filter((line) => line !== item);
    },

    async search() {
        if (this.query.trim().length < 2) {
            this.results = [];
            return;
        }

        this.searching = true;

        try {
            const response = await fetch(`/pos/members/search?q=${encodeURIComponent(this.query)}`, {
                headers: { Accept: 'application/json' },
            });
            const payload = await response.json();
            this.results = payload.data ?? [];
        } finally {
            this.searching = false;
        }
    },

    selectMember(member) {
        this.member = member;
        this.results = [];
        this.query = '';
    },

    clearMember() {
        this.member = null;
    },

    statusLabel(status) {
        return {
            active: 'AKTIF',
            expiring: 'HAMPIR HABIS',
            expired: 'KEDALUWARSA',
            inactive: 'NONAKTIF',
        }[status] ?? 'NONAKTIF';
    },

    statusClass(status) {
        return {
            active: 'badge--success',
            expiring: 'badge--warning',
            expired: 'badge--danger',
        }[status] ?? 'badge--void';
    },
}));
