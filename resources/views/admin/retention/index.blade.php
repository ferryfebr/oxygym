@extends('layouts.app')

@section('title', 'Pengaturan Retensi')
@section('page-title', 'Pengaturan Retensi')

@section('content')
    <div class="stack">
        <x-card title="Kuota hosting">
            <div class="hosting-usage">
                <div class="grid-2">
                    <div>
                        <p class="stat-label">Kuota hosting</p>
                        <p class="stat-value">{{ (int) $hostingUsage['quota_mb'] }} MB</p>
                    </div>
                    <div>
                        <p class="stat-label">Terpakai</p>
                        <p class="stat-value">{{ number_format($hostingUsage['used_bytes'] / 1048576, 1, ',', '.') }} MB</p>
                        <p class="caption text-muted">
                            {{ number_format($hostingUsage['percent'], 1, ',', '.') }}% dari kuota ·
                            sisa {{ $monitor->human($hostingUsage['free_bytes']) }}
                        </p>
                    </div>
                </div>

                <div class="hosting-usage__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100"
                    aria-valuenow="{{ $hostingUsage['percent'] }}" aria-label="Pemakaian kuota hosting">
                    <span style="width: {{ $hostingUsage['percent'] }}%"></span>
                </div>

                <p class="caption text-muted">
                    Database {{ $monitor->human($hostingUsage['database_bytes']) }} ·
                    Penyimpanan {{ $monitor->human($hostingUsage['storage_bytes']) }}
                </p>
            </div>
        </x-card>

        <x-card title="Kebijakan retensi">
            <p class="caption text-muted" style="margin-bottom: var(--space-4);">
                Member, PT, dan transaksi tidak pernah ditimpa. Transaksi lama diarsipkan lebih dulu sebelum dihapus.
            </p>

            <div class="stack" style="gap: var(--space-3);">
                @foreach ($settings as $setting)
                    <form method="POST" action="{{ route('admin.retention.update', $setting) }}"
                        class="calendar-agenda__item" style="align-items: flex-end; flex-wrap: wrap;">
                        @csrf
                        @method('PUT')

                        <div class="field" style="flex: 1 1 140px;">
                            <span class="field__label">Kategori</span>
                            <span class="body-lg">{{ $setting->category }}</span>
                        </div>

                        <div class="field" style="flex: 0 1 160px;">
                            <label class="field__label" for="mode-{{ $setting->id }}">Mode</label>
                            <select id="mode-{{ $setting->id }}" name="mode" class="input">
                                @if ($setting->category === 'transactions')
                                    <option value="months" @selected($setting->mode === 'months')>months</option>
                                @else
                                    <option value="rows" @selected($setting->mode === 'rows')>rows</option>
                                    <option value="days" @selected($setting->mode === 'days')>days</option>
                                @endif
                            </select>
                        </div>

                        <div class="field" style="flex: 0 1 120px;">
                            <label class="field__label" for="limit-{{ $setting->id }}">Batas</label>
                            <input id="limit-{{ $setting->id }}" name="limit_value" type="number" min="1"
                                class="input" value="{{ $setting->limit_value }}">
                        </div>

                        <label class="cluster caption text-secondary" style="min-height: 40px;">
                            <input type="checkbox" name="is_active" value="1" @checked($setting->is_active)>
                            Aktif
                        </label>

                        <x-button variant="secondary" type="submit">Simpan</x-button>
                    </form>
                @endforeach

                @if ($settings->isEmpty())
                    <div class="empty-state">Belum ada pengaturan retensi. Jalankan ProductionSeeder.</div>
                @endif
            </div>
        </x-card>

        <x-card title="Hasil terakhir">
            <x-table :headers="['Kategori', 'Terakhir dijalankan', 'Hasil']">
                @foreach ($settings as $setting)
                    <tr>
                        <td data-label="Kategori">{{ $setting->category }}</td>
                        <td data-label="Terakhir dijalankan">
                            {{ $setting->last_run_at ? tanggal_indonesia($setting->last_run_at, 'j M Y H:i') : '—' }}
                        </td>
                        <td data-label="Hasil">{{ $setting->last_result ?? '—' }}</td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>
    </div>
@endsection
