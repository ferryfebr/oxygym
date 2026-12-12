<div x-data class="toast-stack" aria-live="polite" aria-atomic="false">
    <template x-for="toast in $store.toasts.items" :key="toast.id">
        <div class="toast" :class="`toast--${toast.type}`" x-show="toast.visible"
            x-transition.opacity.duration.200ms>
            <p class="toast__message" x-text="toast.message"></p>

            <button type="button" class="toast__close" aria-label="Tutup notifikasi"
                @click="$store.toasts.dismiss(toast.id)">
                <svg width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                    <path d="M3 3l6 6M9 3l-6 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                </svg>
            </button>
        </div>
    </template>
</div>
