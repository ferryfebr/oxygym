import Alpine from 'alpinejs';

Alpine.data('posCart', (initial) => ({
    packages: initial.packages,
    products: initial.products,
    items: [],
    member: null,
    query: '',
    results: [],
    searching: false,
    searched: false,
    searchToken: 0,
    discount: 0,
    discountInput: '',
    paymentMethod: 'cash',
    catalogTab: 'gym',
    transactionDate: initial.today ?? '',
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

    get itemCount() {
        return this.items.length;
    },

    get totalQty() {
        return this.items.reduce((total, item) => total + item.qty, 0);
    },

    get hasGuestPackage() {
        return this.items.some((item) => item.type === 'package' && ! item.requires_member);
    },

    get hasAutoRegisterPackage() {
        return this.items.some((item) => item.type === 'package' && item.auto_register_member);
    },

    get hasQualifyingGymPackage() {
        return this.items.some((item) => item.type === 'package' && item.qualifies_membership);
    },

    get hasPtPackage() {
        return this.items.some((item) => item.type === 'package' && item.type_package === 'pt_session');
    },

    get isNewMemberMode() {
        return ! this.member && this.hasAutoRegisterPackage;
    },

    get canBuyPt() {
        return this.hasQualifyingGymPackage || Boolean(this.member?.has_qualifying_membership);
    },

    get needsMember() {
        return ! this.member
            && ! this.hasAutoRegisterPackage
            && this.items.some((item) => item.type === 'package' && item.requires_member);
    },

    get needsNewMemberIdentity() {
        return this.isNewMemberMode && this.guestName.trim() === '';
    },

    get needsGuestIdentity() {
        if (this.member || this.hasAutoRegisterPackage || ! this.hasGuestPackage) {
            return false;
        }

        return this.guestName.trim() === '';
    },

    get blockingMessage() {
        if (this.needsMember) {
            return 'Paket yang dipilih membutuhkan member. Cari dan pilih member terlebih dahulu.';
        }

        if (this.needsNewMemberIdentity) {
            return 'Isi nama calon member untuk paket gym minimal 1 bulan. Nomor HP opsional dan bisa ditambahkan nanti.';
        }

        if (this.needsGuestIdentity) {
            return 'Isi nama tamu untuk kunjungan drop-in. Nomor HP opsional.';
        }

        if (this.hasPtPackage && ! this.canBuyPt) {
            return 'Paket sesi PT memerlukan paket gym minimal 1 bulan. Tambahkan paket gym minimal 1 bulan ke keranjang.';
        }

        return '';
    },

    get cartPtTrainerId() {
        const ptItem = this.items.find((item) => item.type_package === 'pt_session' && item.trainer_id);

        return ptItem ? ptItem.trainer_id : null;
    },

    canAddPtPackage(trainerId) {
        return ! this.cartPtTrainerId || String(this.cartPtTrainerId) === String(trainerId);
    },

    isPackageLocked(entity) {
        return Boolean(entity.locked_without_member) && ! this.member;
    },

    qtyInCart(type, id) {
        return this.items.find((item) => item.type === type && item.id === id)?.qty ?? 0;
    },

    initials(name) {
        return String(name ?? '')
            .trim()
            .split(/\s+/)
            .slice(0, 2)
            .map((part) => part.charAt(0).toUpperCase())
            .join('') || '?';
    },

    addItem(type, entity) {
        if (type === 'package' && this.isPackageLocked(entity)) {
            return;
        }

        if (type === 'package' && entity.type_package === 'pt_session') {
            if (! this.canBuyPt) {
                return;
            }

            if (entity.trainer_id && ! this.canAddPtPackage(entity.trainer_id)) {
                return;
            }
        }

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
            auto_register_member: entity.auto_register_member ?? false,
            qualifies_membership: entity.qualifies_membership ?? false,
            type_package: entity.type_package ?? (type === 'package' ? entity.type : null),
            trainer_id: entity.trainer_id ?? null,
            trainer_name: entity.trainer_name ?? null,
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

    clearCart() {
        this.items = [];
        this.updateDiscount(0);
    },

    async search() {
        const token = ++this.searchToken;

        if (this.query.trim().length < 2) {
            this.results = [];
            this.searching = false;
            this.searched = false;
            return;
        }

        this.searching = true;

        try {
            const response = await fetch(`/pos/members/search?q=${encodeURIComponent(this.query)}`, {
                headers: { Accept: 'application/json' },
            });
            const payload = await response.json();

            if (token === this.searchToken) {
                this.results = payload.data ?? [];
                this.searched = true;
            }
        } catch {
            if (token === this.searchToken) {
                this.results = [];
                this.searched = true;
            }
        } finally {
            if (token === this.searchToken) {
                this.searching = false;
            }
        }
    },

    clearSearch() {
        this.searchToken++;
        this.query = '';
        this.results = [];
        this.searching = false;
        this.searched = false;
    },

    selectMember(member) {
        this.member = member;
        this.results = [];
        this.query = '';
        this.searched = false;
    },

    clearMember() {
        this.member = null;
    },

    statusLabel(status) {
        return {
            active: 'AKTIF',
            expiring: 'HAMPIR HABIS',
            expired: 'KEDALUWARSA',
            not_member: 'BELUM MEMBER',
        }[status] ?? 'KEDALUWARSA';
    },

    statusClass(status) {
        return {
            active: 'badge--success',
            expiring: 'badge--warning',
            expired: 'badge--danger',
            not_member: 'badge--info',
        }[status] ?? 'badge--danger';
    },
}));
