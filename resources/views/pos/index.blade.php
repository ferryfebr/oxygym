@extends('layouts.app')

@section('title', 'POS')
@section('page-title')
    <span class="text-silver">POS</span>
@endsection

@section('content')
    @php
        $allPackages = $gymPackages->concat($ptPackages)->values();

        $packageData = $allPackages->map(fn ($package) => [
            'id' => $package->id,
            'name' => $package->name,
            'price' => $package->price,
            'type' => $package->type->value,
            'type_package' => $package->type->value,
            'type_label' => $package->type->label(),
            'detail' => match ($package->type->value) {
                'duration' => $package->duration_days . ' hari',
                'pt_session' => $package->visit_quota . ' sesi',
                'single_visit' => '1 kunjungan',
                default => $package->visit_quota . ' kunjungan',
            },
            'requires_member' => $package->type->requiresMember(),
            'auto_register_member' => $package->autoRegistersMember(),
            'qualifies_membership' => $package->qualifiesForMembership(),
            'locked_without_member' => $package->type->value !== 'pt_session'
                && $package->type->requiresMember()
                && ! $package->autoRegistersMember(),
            'trainer_id' => $package->trainer_id,
            'trainer_name' => $package->trainer?->name,
        ])->keyBy('id');

        $productData = $products->map(fn ($product) => [
            'id' => $product->id,
            'name' => $product->name,
            'price' => $product->price,
            'stock' => $product->stock,
            'type' => 'product',
        ]);
    @endphp

    <div class="stack pos-page"
        x-data="posCart(@js(['packages' => $packageData, 'products' => $productData, 'today' => $todayDate]))">
        <section class="pos-shift-bar" aria-label="Informasi shift aktif">
            <div class="pos-shift-bar__lead">
                <span class="pos-icon-tile" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="6" width="18" height="14" rx="2" />
                        <path d="M3 10h18M16 15h2M7 6V4h10v2" />
                    </svg>
                </span>
                <div>
                    <p class="pos-shift-bar__status">
                        <span class="pos-live-dot" aria-hidden="true"></span>
                        Shift terbuka
                    </p>
                    <p class="h2 num">{{ tanggal_indonesia($shift->opened_at, 'j M Y H:i') }}</p>
                    <p class="caption text-muted">Kas awal {{ rupiah($shift->opening_cash) }}</p>
                </div>
            </div>

            <div class="pos-shift-bar__metric">
                <span class="stat-label">Omzet tunai shift ini</span>
                <span class="pos-shift-bar__value num">{{ rupiah($todayTotal) }}</span>
            </div>

            <div class="pos-shift-bar__actions cluster">
                <x-button variant="ghost" :href="route('pos.shifts.index')">Riwayat shift</x-button>
                <x-button variant="secondary" @click="$store.modals.open('close-shift')">Tutup shift</x-button>
            </div>
        </section>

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

            <div class="stack pos-main">
                <section class="card pos-panel" aria-labelledby="pos-member-title">
                    <div class="pos-panel__head">
                        <div class="pos-panel__title">
                            <span class="pos-icon-tile pos-icon-tile--sm" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="10" cy="8" r="3.5" />
                                    <path d="M3 20c0-3.3 3.1-5.5 7-5.5 1.6 0 3 .4 4.1 1" />
                                    <circle cx="17.5" cy="16.5" r="2.5" />
                                    <path d="m19.5 18.5 2 2" />
                                </svg>
                            </span>
                            <div>
                                <h2 class="h2" id="pos-member-title">Cari member</h2>
                                <p class="caption text-muted">Nama, nomor HP, atau kode member.</p>
                            </div>
                        </div>
                        <span class="caption text-muted pos-panel__meta" x-show="searching" x-cloak>Mencari…</span>
                    </div>

                    <div class="field pos-search-field">
                        <label class="field__label" for="member-search">Nama, HP, atau kode member</label>
                        <div class="pos-search">
                            <span class="pos-search__icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="11" cy="11" r="6.5" />
                                    <path d="m16 16 4.5 4.5" />
                                </svg>
                            </span>
                            <input id="member-search" class="input pos-search__input" type="search" x-model="query"
                                @input.debounce.300ms="search()" placeholder="Ketik minimal 2 karakter"
                                autocomplete="off" aria-controls="member-results">
                            <button type="button" class="pos-search__clear" x-show="query.length > 0" x-cloak
                                @click="clearSearch()" aria-label="Bersihkan pencarian">
                                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                    <path d="M4 4l8 8M12 4l-8 8" stroke="currentColor" stroke-width="1.5"
                                        stroke-linecap="round" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <template x-if="results.length">
                        <div class="pos-results" id="member-results" aria-label="Hasil pencarian member">
                            <template x-for="result in results" :key="result.id">
                                <button type="button" class="pos-result" @click="selectMember(result)">
                                    <span class="pos-avatar pos-avatar--sm" aria-hidden="true"
                                        x-text="initials(result.name)"></span>
                                    <span class="pos-result__body">
                                        <span class="pos-result__name" x-text="result.name"></span>
                                        <span class="caption text-muted"
                                            x-text="`${result.member_code} · ${result.phone || "-"}`"></span>
                                        <span class="caption text-secondary" x-show="result.package_name"
                                            x-text="result.package_name"></span>
                                    </span>
                                    <span class="badge" :class="statusClass(result.status)"
                                        x-text="statusLabel(result.status)"></span>
                                </button>
                            </template>
                        </div>
                    </template>

                    <p class="pos-search-empty caption text-muted" x-show="searched && !searching && results.length === 0" x-cloak>
                        Member tidak ditemukan. Periksa ejaan, atau gunakan formulir tamu drop-in di bawah.
                    </p>

                    <template x-if="member">
                        <div class="pos-member">
                            <div class="pos-member__main">
                                <span class="pos-avatar" aria-hidden="true" x-text="initials(member.name)"></span>
                                <div class="pos-member__info">
                                    <div class="cluster" style="gap: var(--space-2);">
                                        <p class="h2" x-text="member.name"></p>
                                        <span class="badge" :class="statusClass(member.status)"
                                            x-text="statusLabel(member.status)"></span>
                                    </div>
                                    <p class="caption text-muted" x-text="`${member.member_code} · ${member.phone || "-"}`"></p>
                                    <div class="pos-member__meta">
                                        <span class="pos-chip"
                                            :class="{ 'pos-chip--muted': ! member.package_name }"
                                            x-text="member.package_name ?? 'Tidak ada paket aktif'"></span>
                                        <span class="pos-chip pos-chip--muted" x-show="member.package_name"
                                            x-text="member.visits_remaining === null
                                                ? 'Sampai ' + member.end_date
                                                : 'Sisa ' + member.visits_remaining + ' kunjungan'"></span>
                                    </div>
                                </div>
                            </div>

                            <div class="pos-member__actions cluster">
                                <button type="button" class="btn btn--ghost" @click="clearMember()">Ganti member</button>
                            </div>
                        </div>
                    </template>

                    <div x-show="!member" x-cloak class="pos-guest">
                        <div class="pos-divider">
                            <span x-text="isNewMemberMode ? 'member baru' : 'atau tamu drop-in'">atau tamu drop-in</span>
                        </div>
                        <div class="grid-2">
                            <div class="field">
                                <label class="field__label" for="guest_name"
                                    x-text="isNewMemberMode ? 'Nama calon member' : 'Nama tamu (drop-in)'">Nama tamu (drop-in)</label>
                                <input id="guest_name" name="guest_name" class="input" x-model="guestName"
                                    autocomplete="off">
                            </div>
                            <div class="field">
                                <label class="field__label" for="guest_phone"
                                    x-text="isNewMemberMode ? 'Nomor HP calon member (opsional)' : 'HP tamu (opsional)'">HP tamu (opsional)</label>
                                <input id="guest_phone" name="guest_phone" class="input" x-model="guestPhone"
                                    placeholder="Opsional" autocomplete="off">
                            </div>
                        </div>
                        <p class="caption text-muted" x-show="isNewMemberMode">
                            Member dibuat otomatis setelah pembayaran dan langsung aktif dengan paket gym minimal 1 bulan.
                            Nomor HP opsional dan bisa ditambahkan nanti. Username dan password login diisi setelah
                            pembayaran berhasil.
                        </p>
                    </div>
                </section>

                <section class="card pos-panel" aria-labelledby="pos-catalog-title">
                    <div class="pos-panel__head">
                        <div class="pos-panel__title">
                            <span class="pos-icon-tile pos-icon-tile--sm" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 3 4 7.5v9L12 21l8-4.5v-9L12 3Z" />
                                    <path d="M4 7.5 12 12l8-4.5M12 12v9" />
                                </svg>
                            </span>
                            <div>
                                <h2 class="h2" id="pos-catalog-title">Katalog</h2>
                                <p class="caption text-muted">Pilih kategori lalu klik item untuk menambah.</p>
                            </div>
                        </div>
                    </div>

                    <div class="catalog-tabs" role="tablist" aria-label="Kategori katalog POS">
                        <button type="button" class="catalog-tab" :class="{ 'is-active': catalogTab === 'gym' }"
                            :aria-selected="(catalogTab === 'gym').toString()" @click="catalogTab = 'gym'">
                            Paket Gym
                            <span class="pos-count-pill">{{ $gymPackages->count() }}</span>
                        </button>
                        <button type="button" class="catalog-tab" :class="{ 'is-active': catalogTab === 'pt' }"
                            :aria-selected="(catalogTab === 'pt').toString()" @click="catalogTab = 'pt'">
                            Paket PT
                            <span class="pos-count-pill">{{ $ptPackages->count() }}</span>
                        </button>
                        <button type="button" class="catalog-tab" :class="{ 'is-active': catalogTab === 'products' }"
                            :aria-selected="(catalogTab === 'products').toString()" @click="catalogTab = 'products'">
                            Produk
                            <span class="pos-count-pill">{{ $products->count() }}</span>
                        </button>
                    </div>

                    <div x-show="catalogTab === 'gym'">
                        @if ($gymPackages->isEmpty())
                            <div class="empty-state pos-empty">Belum ada paket gym aktif.</div>
                        @else
                            <div class="pos-items pos-items--grid">
                                @foreach ($gymPackages as $package)
                                    @php
                                        $data = $packageData->get($package->id);
                                        $type = $package->type->value;
                                    @endphp
                                    <button type="button" class="pos-item pos-item--tile"
                                        :class="{
                                            'is-added': qtyInCart('package', {{ $package->id }}) > 0,
                                            'is-locked': isPackageLocked({{ Js::from($data) }})
                                        }"
                                        :disabled="isPackageLocked({{ Js::from($data) }})"
                                        @click="addItem('package', {{ Js::from($data) }})">
                                        <span class="pos-item__added" x-show="qtyInCart('package', {{ $package->id }}) > 0"
                                            x-cloak x-text="`${qtyInCart('package', {{ $package->id }})}×`"
                                            aria-hidden="true"></span>
                                        <span class="pos-item__top">
                                            <span class="pos-item__icon" aria-hidden="true">
                                                @switch($type)
                                                    @case('duration')
                                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                                                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                                            stroke-linejoin="round">
                                                            <rect x="3" y="5" width="18" height="16" rx="2" />
                                                            <path d="M3 10h18M8 3v4M16 3v4" />
                                                        </svg>
                                                    @break

                                                    @case('visit_pack')
                                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                                                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                                            stroke-linejoin="round">
                                                            <path d="M4 7h16v4a2 2 0 0 0 0 4v2H4v-2a2 2 0 0 0 0-4V7Z" />
                                                            <path d="M12 7v2M12 13v4" />
                                                        </svg>
                                                    @break

                                                    @default
                                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                                                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                                            stroke-linejoin="round">
                                                            <path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z" />
                                                        </svg>
                                                @endswitch
                                            </span>
                                            <span class="pos-item__text">
                                                <span class="pos-item__name">{{ $package->name }}</span>
                                                <span class="caption text-muted">
                                                    @if ($package->type->label() !== $package->name)
                                                        {{ $package->type->label() }} ·
                                                    @endif
                                                    {{ $data['detail'] }}
                                                </span>
                                            </span>
                                        </span>
                                        <span class="pos-item__bottom">
                                            <span class="pos-item__price">{{ rupiah($package->price) }}</span>
                                            <span class="pos-item__add" aria-hidden="true">
                                                @if ($data['locked_without_member'])
                                                    <span x-show="isPackageLocked({{ Js::from($data) }})"
                                                        class="pos-item__lock">Perlu member</span>
                                                    <span x-show="! isPackageLocked({{ Js::from($data) }})">+ Tambah</span>
                                                @else
                                                    + Tambah
                                                @endif
                                            </span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div x-show="catalogTab === 'pt'" x-cloak>
                        @if ($ptPackages->isEmpty())
                            <div class="empty-state pos-empty">
                                Belum ada paket PT aktif. Owner dapat menambahkan paket & harga PT di detail PT.
                            </div>
                        @else
                            <div class="pos-items pos-items--grid">
                                @foreach ($ptPackages as $package)
                                    @php($data = $packageData->get($package->id))
                                    <button type="button" class="pos-item pos-item--tile"
                                        :class="{
                                            'is-added': qtyInCart('package', {{ $package->id }}) > 0,
                                            'is-locked': ! canBuyPt || ! canAddPtPackage({{ $package->trainer_id }})
                                        }"
                                        :disabled="! canBuyPt || ! canAddPtPackage({{ $package->trainer_id }})"
                                        @click="addItem('package', {{ Js::from($data) }})">
                                        <span class="pos-item__added" x-show="qtyInCart('package', {{ $package->id }}) > 0"
                                            x-cloak x-text="`${qtyInCart('package', {{ $package->id }})}×`"
                                            aria-hidden="true"></span>
                                        <span class="pos-item__top">
                                            <span class="pos-item__icon" aria-hidden="true">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                                    stroke-linejoin="round">
                                                    <path d="M6 8v8M3 10v4M18 8v8M21 10v4M6 12h12" />
                                                </svg>
                                            </span>
                                            <span class="pos-item__text">
                                                <span class="pos-item__name">{{ $package->name }}</span>
                                                <span class="caption text-muted">
                                                    {{ $package->trainer?->name }} · {{ $data['detail'] }}
                                                </span>
                                            </span>
                                        </span>
                                        <span class="pos-item__bottom">
                                            <span class="pos-item__price">{{ rupiah($package->price) }}</span>
                                            <span class="pos-item__add" aria-hidden="true">
                                                <span x-show="!canBuyPt" class="pos-item__lock">Perlu paket gym</span>
                                                <span x-show="canBuyPt && !canAddPtPackage({{ $package->trainer_id }})"
                                                    class="pos-item__lock">1 PT / transaksi</span>
                                                <span x-show="canBuyPt && canAddPtPackage({{ $package->trainer_id }})">+ Tambah</span>
                                            </span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div x-show="catalogTab === 'products'" x-cloak>
                        @if ($products->isEmpty())
                            <div class="empty-state pos-empty">Belum ada produk aktif.</div>
                        @else
                            <div class="pos-items pos-items--grid">
                                @foreach ($products as $product)
                                    <button type="button" class="pos-item pos-item--tile"
                                        :class="{ 'is-added': qtyInCart('product', {{ $product->id }}) > 0 }"
                                        @disabled($product->stock < 1)
                                        @click="addItem('product', {{ Js::from($productData->firstWhere('id', $product->id)) }})">
                                        <span class="pos-item__added" x-show="qtyInCart('product', {{ $product->id }}) > 0"
                                            x-cloak x-text="`${qtyInCart('product', {{ $product->id }})}×`"
                                            aria-hidden="true"></span>
                                        <span class="pos-item__top">
                                            <span class="pos-item__icon" aria-hidden="true">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                                    stroke-linejoin="round">
                                                    <path d="M9 3h6M10 3v3l-2 3v9a2 2 0 0 0 2 2h4a2 2 0 0 0 2-2v-9l-2-3V3" />
                                                    <path d="M8 12h8" />
                                                </svg>
                                            </span>
                                            <span class="pos-item__text">
                                                <span class="pos-item__name">{{ $product->name }}</span>
                                                @if ($product->stock < 1)
                                                    <span class="badge badge--void" style="align-self: flex-start;">Habis</span>
                                                @else
                                                    <span class="caption text-muted">Stok {{ $product->stock }}</span>
                                                @endif
                                            </span>
                                        </span>
                                        <span class="pos-item__bottom">
                                            <span class="pos-item__price">{{ rupiah($product->price) }}</span>
                                            <span class="pos-item__add" aria-hidden="true">+ Tambah</span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            </div>

            <aside class="pos-cart" aria-label="Keranjang dan pembayaran">
                <section class="card pos-cart__card">
                    <header class="pos-cart__head">
                        <div class="pos-panel__title">
                            <span class="pos-icon-tile pos-icon-tile--sm" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="9" cy="20" r="1.5" />
                                    <circle cx="18" cy="20" r="1.5" />
                                    <path d="M2 3h3l2.4 11.2a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 2-1.6L21 7H6" />
                                </svg>
                            </span>
                            <div>
                                <h2 class="h2">Keranjang</h2>
                                <p class="caption text-muted"
                                    x-text="items.length === 0 ? 'Belum ada item' : `${itemCount} item · ${totalQty} pcs`">
                                    Belum ada item
                                </p>
                            </div>
                        </div>

                        <button type="button" class="btn btn--ghost pos-cart__clear" x-show="items.length > 0" x-cloak
                            @click="clearCart()">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 7h16M9 7V4h6v3M7 7l1 13h8l1-13M10 11v6M14 11v6" />
                            </svg>
                            Kosongkan
                        </button>
                    </header>

                    <div class="pos-cart__scroll">
                        <template x-if="items.length === 0">
                            <div class="empty-state pos-cart__empty">
                                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="9" cy="20" r="1.5" />
                                    <circle cx="18" cy="20" r="1.5" />
                                    <path d="M2 3h3l2.4 11.2a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 2-1.6L21 7H6" />
                                </svg>
                                <p class="body-lg text-secondary">Keranjang masih kosong.</p>
                                <p class="caption text-muted">Pilih paket atau produk untuk mulai transaksi.</p>
                            </div>
                        </template>

                        <template x-for="item in items" :key="`${item.type}-${item.id}`">
                            <div class="cart-line pos-cart-line">
                                <div class="pos-cart-line__info">
                                    <span class="pos-cart-line__type"
                                        x-text="item.type_package === 'pt_session'
                                            ? 'Paket PT' + (item.trainer_name ? ' · ' + item.trainer_name : '')
                                            : (item.type === 'package' ? 'Paket' : 'Produk')"></span>
                                    <p class="pos-cart-line__name" x-text="item.name"></p>
                                    <p class="caption text-muted num"
                                        x-text="`Rp ${item.price.toLocaleString('id-ID')} × ${item.qty}`"></p>
                                </div>
                                <div class="pos-cart-line__side">
                                    <span class="pos-cart-line__total num"
                                        x-text="`Rp ${(item.price * item.qty).toLocaleString('id-ID')}`"></span>
                                    <div class="pos-qty" role="group" :aria-label="`Jumlah ${item.name}`">
                                        <button type="button" class="qty-btn" @click="decrement(item)"
                                            :aria-label="`Kurangi ${item.name}`">
                                            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                                <path d="M3 8h10" stroke="currentColor" stroke-width="1.5"
                                                    stroke-linecap="round" />
                                            </svg>
                                        </button>
                                        <span class="pos-qty__value num" x-text="item.qty"></span>
                                        <button type="button" class="qty-btn" @click="item.qty++"
                                            :disabled="item.max_stock !== null && item.qty >= item.max_stock"
                                            :aria-label="`Tambah ${item.name}`">
                                            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                                <path d="M8 3v10M3 8h10" stroke="currentColor" stroke-width="1.5"
                                                    stroke-linecap="round" />
                                            </svg>
                                        </button>
                                        <button type="button" class="pos-cart-line__remove" @click="remove(item)"
                                            :aria-label="`Hapus ${item.name}`">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                                stroke-linejoin="round" aria-hidden="true">
                                                <path d="M4 7h16M9 7V4h6v3M7 7l1 13h8l1-13M10 11v6M14 11v6" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="pos-cart__summary">
                        <div class="pos-summary-fields">
                            <div class="field">
                                <label class="field__label" for="discount">Diskon (Rupiah)</label>
                                <div class="pos-money-input">
                                    <span class="pos-money-input__prefix" aria-hidden="true">Rp</span>
                                    <input id="discount" class="input pos-money-input__field" type="text"
                                        inputmode="numeric" autocomplete="off" placeholder="0" :value="discountInput"
                                        @input="updateDiscount($event.target.value); $event.target.value = discountInput">
                                </div>
                            </div>

                            <div class="field">
                                <label class="field__label" for="pos-note">Catatan (opsional)</label>
                                <input id="pos-note" class="input" x-model="note" maxlength="255"
                                    placeholder="Mis. titip barang">
                            </div>
                        </div>

                        @if ($backdateEnabled)
                            <div class="field">
                                <label class="field__label" for="transaction_date">Tanggal transaksi (fitur sementara)</label>
                                <input id="transaction_date" name="transaction_date" type="date" class="input"
                                    x-model="transactionDate" max="{{ $todayDate }}" required>
                                <p class="field__hint">
                                    Digunakan owner untuk input data lama. Biarkan hari ini untuk transaksi waktu rill.
                                </p>
                            </div>
                        @endif

                        <div class="field">
                            <span class="field__label" id="payment-label">Metode bayar</span>
                            <div class="pos-payment" role="group" aria-labelledby="payment-label">
                                @foreach (App\Enums\PaymentMethod::cases() as $method)
                                    <button type="button" class="pos-payment__option"
                                        :class="{ 'is-active': paymentMethod === '{{ $method->value }}' }"
                                        :aria-pressed="(paymentMethod === '{{ $method->value }}').toString()"
                                        @click="paymentMethod = '{{ $method->value }}'">
                                        @switch($method->value)
                                            @case('cash')
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                                    stroke-linejoin="round" aria-hidden="true">
                                                    <rect x="2.5" y="6" width="19" height="12" rx="2" />
                                                    <circle cx="12" cy="12" r="2.5" />
                                                    <path d="M6 9.5v.01M18 14.5v.01" />
                                                </svg>
                                            @break

                                            @case('qris')
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                                    stroke-linejoin="round" aria-hidden="true">
                                                    <rect x="3" y="3" width="7" height="7" />
                                                    <rect x="14" y="3" width="7" height="7" />
                                                    <rect x="3" y="14" width="7" height="7" />
                                                    <path d="M14 14h3v3h-3zM20 14v.01M20 20v.01M14 20v.01M17 20v.01" />
                                                </svg>
                                            @break

                                            @default
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                                    stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M4 8h14M14 4l4 4-4 4M20 16H6M10 12l-4 4 4 4" />
                                                </svg>
                                        @endswitch
                                        <span>{{ $method->label() }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="pos-totals">
                            <div class="pos-totals__row">
                                <span>Subtotal</span>
                                <span class="num" x-text="`Rp ${subtotal.toLocaleString('id-ID')}`">Rp 0</span>
                            </div>
                            <div class="pos-totals__row" x-show="discountValue > 0" x-cloak>
                                <span>Diskon</span>
                                <span class="num pos-totals__discount"
                                    x-text="`− Rp ${discountValue.toLocaleString('id-ID')}`"></span>
                            </div>
                        </div>

                        <div class="pos-total">
                            <span class="stat-label">Total bayar</span>
                            <span class="display-l num" x-text="`Rp ${total.toLocaleString('id-ID')}`">Rp 0</span>
                        </div>

                        <template x-if="blockingMessage">
                            <div class="pos-notice pos-notice--warning" role="status">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 4 3 20h18L12 4Z" />
                                    <path d="M12 10v4M12 17v.01" />
                                </svg>
                                <span x-text="blockingMessage"></span>
                            </div>
                        </template>

                        <x-button variant="primary" size="pos" type="button" class="pos-pay-btn"
                            x-bind:disabled="items.length === 0 || blockingMessage !== ''"
                            @click="$store.modals.open('confirm-checkout')">
                            <span>Bayar</span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14M13 6l6 6-6 6" />
                            </svg>
                        </x-button>
                    </div>
                </section>
            </aside>
        </form>

        <x-modal name="confirm-checkout" title="Konfirmasi Pembayaran"
            description="Pastikan pembayaran sudah selesai diterima dari customer sebelum transaksi disimpan.">
            <p class="caption text-secondary">
                Item dan total transaksi yang sudah disimpan tidak dapat diedit. Koreksi hanya dapat dilakukan dengan membatalkan transaksi.
            </p>
            <x-slot:footer>
                <x-button variant="secondary" @click="$store.modals.close('confirm-checkout')">Batal</x-button>
                <x-button variant="primary" type="submit" form="pos-checkout" data-action="checkout">
                    Ya, Pembayaran Selesai
                </x-button>
            </x-slot:footer>
        </x-modal>

        <?php
            $checkoutSuccess = session('checkout_success');
            $pendingAccount = session('member_account_pending');
            $hasNewMember = ! empty($checkoutSuccess['new_member_id']) && ! empty($checkoutSuccess['new_member_name']);
            $accountFromError = old('account_transaction_id') !== null;
            $accountTransactionId = $checkoutSuccess['transaction_id'] ?? old('account_transaction_id') ?? ($pendingAccount['transaction_id'] ?? null);
            $accountMemberName = $checkoutSuccess['new_member_name'] ?? old('account_member_name') ?? ($pendingAccount['member_name'] ?? null);
            $showAccountModal = ($hasNewMember && $accountTransactionId && $accountMemberName)
                || ($accountFromError && $accountTransactionId && $accountMemberName)
                || (! empty($pendingAccount) && ! $checkoutSuccess && $accountTransactionId && $accountMemberName);
            $autoOpenAccountModal = $accountFromError || (! $checkoutSuccess && ! empty($pendingAccount));
        ?>

        @if ($checkoutSuccess)
            <div x-data x-init="$store.modals.open('checkout-success')"></div>
            <x-modal name="checkout-success" title="Pembayaran Berhasil" :dismissible="! $hasNewMember">
                <div class="stack" style="gap: var(--space-2);">
                    <p class="body-lg">
                        Transaksi <strong>{{ $checkoutSuccess['code'] }}</strong> berhasil disimpan.
                    </p>
                    <p class="caption text-secondary">
                        Total {{ rupiah($checkoutSuccess['total']) }} ·
                        {{ $checkoutSuccess['payment_method'] }}
                    </p>
                    @if ($hasNewMember)
                        <p class="caption text-secondary">
                            Member baru <strong>{{ $checkoutSuccess['new_member_name'] }}</strong> sudah terdaftar.
                            Lanjutkan untuk mengisi username dan password login member.
                        </p>
                    @endif
                </div>
                <x-slot:footer>
                    @if ($hasNewMember)
                        <x-button variant="primary" type="button"
                            @click="$store.modals.close('checkout-success'); $store.modals.open('member-account')">
                            Lanjut Isi Username & Password
                        </x-button>
                    @else
                        <x-button variant="primary" @click="$store.modals.close('checkout-success')">Selesai</x-button>
                    @endif
                </x-slot:footer>
            </x-modal>
        @endif

        @if ($showAccountModal)
            @if ($autoOpenAccountModal)
                <div x-data x-init="$store.modals.open('member-account')"></div>
            @endif
            <x-modal name="member-account" title="Buat Username & Password Member"
                description="Akun login untuk member baru yang akan digunakan membuka portal member."
                :dismissible="false">
                <form method="POST" id="member-account-form"
                    action="{{ route('pos.transactions.member-account', $accountTransactionId) }}" class="stack"
                    style="gap: var(--space-4);">
                    @csrf
                    <input type="hidden" name="account_transaction_id" value="{{ $accountTransactionId }}">
                    <input type="hidden" name="account_member_name" value="{{ $accountMemberName }}">

                    <p class="caption text-secondary">
                        Member <strong>{{ $accountMemberName }}</strong> sudah terdaftar dan pembayaran berhasil.
                        Buat username dan password untuk login member.
                    </p>

                    <x-input name="username" label="Username" :value="old('username')"
                        :error="$errors->first('username')" required autocomplete="off"
                        hint="Username tidak boleh sama dengan akun lain." />
                    <x-input name="password" label="Password" type="password"
                        :error="$errors->first('password')" required autocomplete="off"
                        hint="Minimal 8 karakter, huruf dan angka." />
                </form>
                <x-slot:footer>
                    <x-button variant="primary" type="submit" form="member-account-form">Simpan Akun</x-button>
                </x-slot:footer>
            </x-modal>
        @endif
    </div>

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
@endsection
