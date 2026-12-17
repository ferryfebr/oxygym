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

window.Alpine = Alpine;

Alpine.start();
