@extends('layouts.app')

@section('title', $showCashier ? 'Riwayat Shift Kasir' : 'Riwayat Shift Saya')
@section('page-title', $showCashier ? 'Riwayat Shift Kasir' : 'Riwayat Shift Saya')

@section('page-actions')
    @if ($activeShift && $activeShift->cashier_id !== auth()->id())
        <x-button variant="secondary" :href="route('dashboard')">Kembali ke Dasbor</x-button>
    @else
        <x-button variant="secondary" :href="route('pos.index')">Kembali ke POS</x-button>
    @endif
@endsection

@section('content')
    @php
        $presets = [
            ['label' => 'Hari ini', 'from' => today()->toDateString(), 'to' => today()->toDateString()],
            ['label' => 'Minggu ini', 'from' => today()->startOfWeek()->toDateString(), 'to' => today()->toDateString()],
            ['label' => 'Bulan ini', 'from' => today()->startOfMonth()->toDateString(), 'to' => today()->toDateString()],
        ];
    @endphp

    <div class="stack">
        @if (! $activeShift)
            <section class="card pos-onboarding" aria-labelledby="shift-open-title">
                <div class="pos-onboarding__intro">
                    <span class="pos-icon-tile pos-icon-tile--lg" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="6" width="18" height="14" rx="2" />
                            <path d="M3 10h18M16 15h2M7 6V4h10v2" />
                        </svg>
                    </span>
                    <div>
                        <p class="stat-label">Langkah pertama</p>
                        <h2 class="h1" id="shift-open-title">Buka shift kasir</h2>
                        <p class="body-lg text-secondary" style="margin-top: var(--space-1);">
                            Halaman POS hanya bisa diakses setelah shift dibuka. Masukkan kas awal di laci untuk mulai melayani.
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('pos.shifts.open') }}" class="pos-open-form">
                    @csrf
                    <x-input-rupiah name="opening_cash" label="Kas awal (Rupiah)" :value="old('opening_cash')" required />
                    <x-input name="note" label="Catatan (opsional)" />
                    <x-button variant="primary" size="pos" type="submit" class="pos-open-form__submit">Buka shift</x-button>
                </form>
            </section>
        @elseif ($activeShift->cashier_id === auth()->id())
            <x-card>
                <div class="page-toolbar" style="margin-bottom: 0;">
                    <div>
                        <p class="stat-label">Shift Anda sedang terbuka</p>
                        <p class="h2 num">{{ tanggal_indonesia($activeShift->opened_at, 'j M Y H:i') }}</p>
                        <p class="caption text-muted">Kas awal {{ rupiah($activeShift->opening_cash) }}</p>
                    </div>
                    <x-button variant="secondary" :href="route('pos.index')">Lanjut ke POS</x-button>
                </div>
            </x-card>
        @else
            <x-card>
                <p class="stat-label">Shift sedang terbuka</p>
                <h2 class="h1">Shift ini milik {{ $activeShift->cashier?->name ?? 'kasir lain' }}</h2>
                <p class="body-lg text-secondary" style="margin-top: var(--space-2);">
                    Halaman POS sedang digunakan oleh shift milik {{ $activeShift->cashier?->name ?? 'kasir lain' }}.
                    Hanya pemilik shift yang dapat mengakses POS.
                </p>
                <p class="caption text-muted" style="margin-top: var(--space-2);">
                    Dibuka {{ tanggal_indonesia($activeShift->opened_at, 'j M Y H:i') }} · Kas awal
                    {{ rupiah($activeShift->opening_cash) }}
                </p>

                @if (auth()->user()->isOwner())
                    <form method="POST" action="{{ route('pos.shifts.close') }}" class="stack"
                        style="gap: var(--space-4); margin-top: var(--space-5); max-width: 420px;">
                        @csrf
                        <input type="hidden" name="shift_id" value="{{ $activeShift->id }}">
                        <x-input-rupiah name="closing_cash" label="Kas akhir (Rupiah)" :value="old('closing_cash')" required />
                        <x-input name="note" label="Catatan (opsional)" />
                        <x-button variant="danger" type="submit">
                            Tutup Shift {{ $activeShift->cashier?->name ?? 'Kasir' }}
                        </x-button>
                    </form>
                @else
                    <p class="caption text-muted" style="margin-top: var(--space-4);">
                        Hubungi owner untuk menutup shift ini.
                    </p>
                @endif
            </x-card>
        @endif

        <x-card>
            <form method="GET" action="{{ route('pos.shifts.index') }}" class="page-toolbar"
                style="margin-bottom: var(--space-3);">
                <div class="cluster" style="align-items: flex-end;">
                    <div class="field">
                        <label class="field__label" for="from">Dari tanggal</label>
                        <input id="from" name="from" type="date" class="input" value="{{ $from->toDateString() }}">
                    </div>
                    <div class="field">
                        <label class="field__label" for="to">Sampai tanggal</label>
                        <input id="to" name="to" type="date" class="input" value="{{ $to->toDateString() }}">
                    </div>
                    <x-button variant="secondary" type="submit">Terapkan Filter</x-button>
                    @if ($hasFilter)
                        <x-button variant="ghost" :href="route('pos.shifts.index')">Reset</x-button>
                    @endif
                </div>
                <p class="caption text-muted">
                    Periode aktif<br>
                    <span class="text-secondary">{{ tanggal_indonesia($from) }} – {{ tanggal_indonesia($to) }}</span>
                </p>
            </form>

            <div class="cluster" style="gap: var(--space-2);">
                <span class="caption text-muted">Pintasan:</span>
                @foreach ($presets as $preset)
                    @php
                        $isActive = $from->toDateString() === $preset['from'] && $to->toDateString() === $preset['to'];
                    @endphp
                    <x-button :variant="$isActive ? 'secondary' : 'ghost'"
                        :href="route('pos.shifts.index', ['from' => $preset['from'], 'to' => $preset['to']])">
                        {{ $preset['label'] }}
                    </x-button>
                @endforeach
            </div>
        </x-card>

        <div class="grid-2">
            <x-card>
                <p class="stat-label">Akumulasi selisih kas</p>
                <p class="stat-value num">{{ rupiah($summary['difference']) }}</p>
                <p class="caption text-muted">Dari {{ $summary['closed_count'] }} shift yang sudah ditutup</p>
            </x-card>

            <x-card>
                <p class="stat-label">Total shift</p>
                <p class="stat-value num">{{ number_format($summary['shift_count'], 0, ',', '.') }}</p>
                <p class="caption text-muted">{{ $showCashier ? 'Seluruh kasir' : 'Milik Anda' }} pada periode aktif</p>
            </x-card>

            <x-card>
                <p class="stat-label">Kas diharapkan</p>
                <p class="stat-value num">{{ rupiah($summary['expected_total']) }}</p>
                <p class="caption text-muted">Total kas sistem dari shift selesai</p>
            </x-card>

            <x-card>
                <p class="stat-label">Kas akhir</p>
                <p class="stat-value num">{{ rupiah($summary['closing_total']) }}</p>
                <p class="caption text-muted">Total kas fisik yang diinput</p>
            </x-card>
        </div>

        <x-card :title="$showCashier ? 'Semua riwayat buka tutup shift kasir' : 'Riwayat buka tutup shift saya'">
            <p class="caption text-muted" style="margin-bottom: var(--space-4);">
                {{ $showCashier
                    ? 'Menampilkan seluruh shift yang dibuka dan ditutup oleh semua kasir. Owner dapat mengubah data shift jika ada kesalahan input.'
                    : 'Hanya menampilkan shift milik akun Anda sendiri.' }}
            </p>

            @include('partials.shifts-table', ['shifts' => $shifts, 'showCashier' => $showCashier])
            @include('layouts.partials.pagination', ['paginator' => $shifts])
        </x-card>
    </div>
@endsection
