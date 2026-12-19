import './bootstrap';
import Alpine from 'alpinejs';
import './pos';
import './rupiah';

Alpine.store('modals', {
    opened: [],

    isOpen(name) {
        return this.opened.includes(name);
    },

    open(name) {
        if (!this.opened.includes(name)) {
            this.opened.push(name);
        }
    },

    close(name) {
        this.opened = this.opened.filter((item) => item !== name);
    },
});

let toastId = 0;

Alpine.store('toasts', {
    items: [],

    push({ type = 'info', message, duration = 4000 }) {
        const id = ++toastId;

        this.items.push({ id, type, message, visible: true });

        if (duration > 0) {
            setTimeout(() => this.dismiss(id), duration);
        }
    },

    dismiss(id) {
        const toast = this.items.find((item) => item.id === id);

        if (!toast) {
            return;
        }

        toast.visible = false;

        setTimeout(() => {
            this.items = this.items.filter((item) => item.id !== id);
        }, 200);
    },
});

Alpine.data('activityCalendar', (config) => ({
    endpoint: config.endpoint,
    month: config.month,
    currentMonth: config.currentMonth,
    loading: false,

    get monthLabel() {
        const [year, month] = this.month.split('-').map(Number);
        const names = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        return `${names[month - 1]} ${year}`;
    },

    get prevMonth() {
        return this.shiftMonth(this.month, -1);
    },

    get nextMonth() {
        return this.shiftMonth(this.month, 1);
    },

    shiftMonth(month, delta) {
        const [year, monthNumber] = month.split('-').map(Number);
        const date = new Date(year, monthNumber - 1 + delta, 1);

        return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
    },

    async go(month) {
        if (this.loading) {
            return;
        }

        const pageUrl = new URL(this.endpoint, window.location.origin);
        pageUrl.searchParams.set('month', month);
        const fragmentUrl = new URL(pageUrl.toString());
        fragmentUrl.searchParams.set('fragment', '1');

        this.loading = true;

        try {
            const response = await fetch(fragmentUrl.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
            });

            if (! response.ok) {
                throw new Error('Gagal memuat kalender.');
            }

            this.$refs.calendar.innerHTML = await response.text();
            this.month = month;
            window.history.replaceState({}, '', pageUrl.toString());
        } catch {
            window.location.href = pageUrl.toString();
        } finally {
            this.loading = false;
        }
    },
}));

Alpine.data('timePicker24', (config) => ({
    open: false,
    hour: String(config.initial).slice(0, 2) || '00',
    minute: String(config.initial).slice(3, 5) || '00',

    get value() {
        return `${this.hour}:${this.minute}`;
    },

    toggle() {
        this.open = ! this.open;

        if (this.open) {
            this.scrollToSelected();
        }
    },

    commit() {
        this.scrollToSelected();
    },

    scrollToSelected() {
        this.$nextTick(() => {
            ['hourList', 'minuteList'].forEach((ref) => {
                const list = this.$refs[ref];
                const selected = list?.querySelector('.is-selected');

                if (list && selected) {
                    list.scrollTop = selected.offsetTop - (list.clientHeight / 2) + (selected.clientHeight / 2);
                }
            });
        });
    },
}));

window.Alpine = Alpine;

Alpine.start();
