@extends('layouts.app')

@section('title', 'POS')
@section('page-title', 'POS')

@section('content')
    @php
        $packageData = $packages->map(fn ($package) => [
            'id' => $package->id,
            'name' => $package->name,
            'price' => $package->price,
            'type' => $package->type->value,
            'type_label' => $package->type->label(),
            'detail' => match ($package->type->value) {
                'duration' => $package->duration_days . ' hari',
                'pt_session' => $package->visit_quota . ' sesi',
                'single_visit' => '1 kunjungan',
                default => $package->visit_quota . ' kunjungan',
            },
            'requires_member' => $package->type->requiresMember(),
        ]);

        $productData = $products->map(fn ($product) => [
            'id' => $product->id,
            'name' => $product->name,
            'price' => $product->price,
            'stock' => $product->stock,
            'type' => 'product',
        ]);
    @endphp

    <div class="stack" x-data="posCart(@js(['packages' => $packageData, 'products' => $productData]))">
        @if (! $shift)
            <x-card title="Buka shift kasir">
                <p class="caption text-secondary" style="margin-bottom: var(--space-4);">
                    POS menolak transaksi sebelum shift dibuka. Masukkan kas awal di laci.
                </p>

                <form method="POST" action="{{ route('pos.shifts.open') }}" class="cluster"
                    style="align-items: flex-end;">
                    @csrf
                    <x-input-rupiah name="opening_cash" label="Kas awal (Rupiah)" :value="old('opening_cash')" required />
                    <x-input name="note" label="Catatan (opsional)" />
                    <x-button variant="primary" type="submit" class="btn--pos">Buka shift</x-button>
                </form>
                <div style="margin-top: var(--space-6);">
                    <x-button variant="ghost" :href="route('pos.shifts.index')">Riwayat shift saya</x-button>
                </div>
            </x-card>
        @else
            <x-card>
                <div class="page-toolbar" style="margin-bottom: 0;">
                    <div>
                        <p class="stat-label">Shift terbuka</p>
                        <p class="h2 num">{{ tanggal_indonesia($shift->opened_at, 'j M Y H:i') }}</p>
                        <p class="caption text-muted">
                            Kas awal {{ rupiah($shift->opening_cash) }} · Omzet tunai shift ini
                            {{ rupiah($todayTotal) }}
                        </p>
                    </div>

                    <div class="cluster">
                        <x-button variant="ghost" :href="route('pos.shifts.index')">Riwayat shift</x-button>
                        <x-button variant="secondary" @click="$store.modals.open('close-shift')">Tutup shift</x-button>
                    </div>
                </div>
            </x-card>
        @endif

        <form method="POST" action="{{ route('pos.checkout') }}" id="pos-checkout" class="pos-layout"
            @submit="if (($event.submitter?.dataset.action ?? 'checkout') === 'checkout' && items.length === 0) event.preventDefault()">
            @csrf
            <input type="hidden" name="member_id" :value="member?.id ?? ''">
            <input type="hidden" name="payment_method" :value="paymentMethod">
            <input type="hidden" name="discount" :value="discountValue">
            <input type="hidden" name="note" :value="note">

            <div class="pos-hidden-inputs" style="display: none;">
                <template x-for="(item, index) in items" :key="`${item.type}-${item.id}`">
                    <span>
                        <input type="hidden" :name="`items[${index}][item_type]`" :value="item.type">
                        <input type="hidden" :name="`items[${index}][item_id]`" :value="item.id">
                        <input type="hidden" :name="`items[${index}][qty]`" :value="item.qty">
                    </span>
                </template>
            </div>

            <div class="stack">
                <x-card title="Cari member">
                    <div class="cluster" style="align-items: flex-end;">
                        <div class="field" style="flex: 1;">
                            <label class="field__label" for="member-search">Nama, HP, atau kode member</label>
                            <input id="member-search" class="input" x-model="query" @input.debounce.300ms="search()"
                                placeholder="Ketik minimal 2 karakter">
                        </div>
                        <span class="caption text-muted" x-show="searching" x-cloak>Mencari…</span>
                    </div>

                    <template x-if="results.length">
                        <div class="pos-results">
                            <template x-for="result in results" :key="result.id">
                                <button type="button" class="pos-result" @click="selectMember(result)">
                                    <span>
                                        <span class="h2" x-text="result.name"></span>
                                        <span class="caption text-muted" x-text="`${result.member_code} · ${result.phone}`"></span>
                                    </span>
                                    <span class="badge" :class="statusClass(result.status)"
                                        x-text="statusLabel(result.status)"></span>
                                </button>
                            </template>
                        </div>
                    </template>

                    <template x-if="member">
                        <div class="member-summary">
                            <div>
                                <p class="h2" x-text="member.name"></p>
                                <p class="caption text-muted" x-text="`${member.member_code} · ${member.phone}`"></p>
                                <p class="caption text-secondary" x-text="member.package_name
                                    ? `${member.package_name} · ${member.visits_remaining === null ? 'sisa sampai ' + member.end_date : 'sisa ' + member.visits_remaining + ' kunjungan'}`
                                    : 'Tidak ada paket aktif'"></p>
                            </div>

                            <div class="cluster">
                                <button type="button" class="btn btn--ghost" @click="clearMember()">Ganti member</button>
                                <button type="submit" class="btn btn--secondary" data-action="check-in"
                                    :formaction="`/pos/members/${member.id}/check-in`">Check-in</button>
                            </div>
                        </div>
                    </template>

                    <div x-show="!member" x-cloak class="grid-2" style="margin-top: var(--space-4);">
                        <x-input name="guest_name" label="Nama tamu (drop-in)" x-model="guestName" />
                        <x-input name="guest_phone" label="HP tamu (drop-in)" x-model="guestPhone" />
                    </div>
                </x-card>

                <x-card title="Paket">
                    <div class="pos-items">
                        @foreach ($packages as $package)
                            <button type="button" class="pos-item"
                                @click="addItem('package', {{ Js::from($packageData->firstWhere('id', $package->id)) }})">
                                <span>
                                    <span class="h2">{{ $package->name }}</span>
                                    <span class="caption text-muted">
                                        @if ($package->type->label() !== $package->name)
                                            {{ $package->type->label() }} ·
                                        @endif
                                        {{ $package->type->value === 'duration'
                                            ? $package->duration_days . ' hari'
                                            : ($package->type->value === 'pt_session'
                                                ? $package->visit_quota . ' sesi'
                                                : ($package->type->value === 'single_visit'
                                                    ? '1 kunjungan'
                                                    : $package->visit_quota . ' kunjungan')) }}
                                    </span>
                                </span>
                                <span class="num">{{ rupiah($package->price) }}</span>
                            </button>
                        @endforeach
                    </div>
                </x-card>

                <x-card title="Produk">
                    <div class="pos-items">
                        @foreach ($products as $product)
                            <button type="button" class="pos-item" @disabled($product->stock < 1)
                                @click="addItem('product', {{ Js::from($productData->firstWhere('id', $product->id)) }})">
                                <span>
                                    <span class="h2">{{ $product->name }}</span>
                                    <span class="caption text-muted">Stok {{ $product->stock }}</span>
                                </span>
                                <span class="num">{{ rupiah($product->price) }}</span>
                            </button>
                        @endforeach
                    </div>
                </x-card>
            </div>

            <aside class="pos-cart">
                <x-card title="Keranjang">
                    <div class="stack" style="gap: var(--space-3);">
                        <template x-if="items.length === 0">
                            <div class="empty-state">Keranjang masih kosong.</div>
                        </template>

                        <template x-for="item in items" :key="`${item.type}-${item.id}`">
                            <div class="cart-line">
                                <div>
                                    <p class="h2" x-text="item.name"></p>
                                    <p class="caption text-muted" x-text="`${item.type === 'package' ? 'Paket' : 'Produk'} · ${item.price.toLocaleString('id-ID')}`"></p>
                                </div>
                                <div class="cluster">
                                    <button type="button" class="qty-btn" @click="decrement(item)">−</button>
                                    <span class="num" x-text="item.qty"></span>
                                    <button type="button" class="qty-btn" @click="item.qty++"
                                        :disabled="item.max_stock !== null && item.qty >= item.max_stock">+</button>
                                    <button type="button" class="btn btn--ghost" @click="remove(item)">Hapus</button>
                                </div>
                            </div>
                        </template>

                        <div class="field">
                            <label class="field__label" for="discount">Diskon (Rupiah)</label>
                            <input id="discount" class="input" type="text" inputmode="numeric" autocomplete="off"
                                :value="discountInput"
                                @input="updateDiscount($event.target.value); $event.target.value = discountInput">
                        </div>

                        <div class="field">
                            <label class="field__label" for="payment">Metode bayar</label>
                            <select id="payment" class="input" x-model="paymentMethod">
                                @foreach (App\Enums\PaymentMethod::cases() as $method)
                                    <option value="{{ $method->value }}">{{ $method->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label class="field__label" for="pos-note">Catatan (opsional)</label>
                            <input id="pos-note" class="input" x-model="note" maxlength="255">
                        </div>

                        <div class="cart-total">
                            <span class="stat-label">Total</span>
                            <span class="display-l num" x-text="`Rp ${total.toLocaleString('id-ID')}`"></span>
                        </div>

                        <x-button variant="primary" type="button" class="btn--pos"
                            x-bind:disabled="items.length === 0 || {{ $shift ? 'false' : 'true' }}"
                            @click="$store.modals.open('confirm-checkout')">
                            Bayar
                        </x-button>
                    </div>
                </x-card>
            </aside>
        </form>

        <x-modal name="confirm-checkout" title="Konfirmasi Pembayaran"
            description="Pastikan pembayaran sudah selesai diterima dari customer sebelum transaksi disimpan.">
            <p class="caption text-secondary">
                Transaksi yang sudah disimpan tidak dapat diedit. Koreksi hanya dapat dilakukan dengan membatalkan transaksi.
            </p>
            <x-slot:footer>
                <x-button variant="secondary" @click="$store.modals.close('confirm-checkout')">Batal</x-button>
                <x-button variant="primary" type="submit" form="pos-checkout" data-action="checkout">
                    Ya, Pembayaran Selesai
                </x-button>
            </x-slot:footer>
        </x-modal>

        @if (session('checkout_success'))
            <div x-data x-init="$store.modals.open('checkout-success')"></div>
            <x-modal name="checkout-success" title="Pembayaran Berhasil">
                <div class="stack" style="gap: var(--space-2);">
                    <p class="body-lg">
                        Transaksi <strong>{{ session('checkout_success')['code'] }}</strong> berhasil disimpan.
                    </p>
                    <p class="caption text-secondary">
                        Total {{ rupiah(session('checkout_success')['total']) }} ·
                        {{ session('checkout_success')['payment_method'] }}
                    </p>
                </div>
                <x-slot:footer>
                    <x-button variant="primary" @click="$store.modals.close('checkout-success')">Selesai</x-button>
                </x-slot:footer>
            </x-modal>
        @endif
    </div>

    @if ($shift)
        <x-modal name="close-shift" title="Tutup shift"
            description="Hitung uang fisik di laci sebelum menutup shift.">
            <form id="close-shift-form" method="POST" action="{{ route('pos.shifts.close') }}" class="stack"
                style="gap: var(--space-4);">
                @csrf
                <x-input-rupiah name="closing_cash" label="Kas akhir (Rupiah)" :value="old('closing_cash')" required />
                <x-input name="note" label="Catatan (opsional)" />
                <p class="caption text-muted">Kas awal {{ rupiah($shift->opening_cash) }}.</p>
            </form>

            <x-slot:footer>
                <x-button variant="secondary" @click="$store.modals.close('close-shift')">Batal</x-button>
                <x-button variant="primary" type="submit" form="close-shift-form">Tutup shift</x-button>
            </x-slot:footer>
        </x-modal>
    @endif
@endsection
