@extends('layouts.app')

@section('title', $trainer->name)
@section('page-title', 'Detail PT')

@section('page-actions')
    <div class="cluster">
        <x-button variant="secondary" :href="route('manage.trainers.index')">Kembali</x-button>
        @can('update', $trainer)
            <x-button variant="secondary" :href="route('manage.trainers.edit', $trainer)">Ubah PT</x-button>
        @endcan
    </div>
@endsection

@section('content')
    @php
        $monthStart = \Illuminate\Support\Carbon::parse($month . '-01');
        $prev = $monthStart->copy()->subMonth()->format('Y-m');
        $next = $monthStart->copy()->addMonth()->format('Y-m');
    @endphp

    <div class="stack">
        <div class="grid-2">
            <x-card title="Profil PT">
                <div class="cluster" style="justify-content: space-between;">
                    <div>
                        <p class="label text-muted">{{ $trainer->user?->email ?? '—' }}</p>
                        <p class="h2">{{ $trainer->name }}</p>
                        <p class="caption text-secondary">{{ $trainer->phone }}</p>
                    </div>
                    @if ($trainer->is_active)
                        <x-badge status="active" />
                    @else
                        <x-badge status="expired" label="NONAKTIF" />
                    @endif
                </div>
                @if ($trainer->bio)
                    <p class="body-lg text-secondary" style="margin-top: var(--space-3);">{{ $trainer->bio }}</p>
                @endif
                <div class="cluster" style="margin-top: var(--space-4);">
                    @if ($trainer->phone)
                        <a class="btn btn--secondary btn--wa" href="{{ whatsapp_url($trainer->phone) }}" target="_blank"
                            rel="noopener noreferrer" aria-label="Hubungi {{ $trainer->name }} via WhatsApp">WhatsApp</a>
                    @endif
                    @can('delete', $trainer)
                        <x-button variant="danger" @click="$store.modals.open('delete-trainer-{{ $trainer->id }}')">
                            Nonaktifkan PT
                        </x-button>
                    @endcan
                </div>
            </x-card>

            <x-card title="Latihan hari ini">
                <div class="cluster" style="margin-bottom: var(--space-3);">
                    <span class="stat-value num">{{ $todaySessions->count() }}</span>
                    <div>
                        <p class="caption text-secondary">sesi tercatat hari ini</p>
                        <p class="caption text-muted">{{ $activeMembersCount }} member binaan aktif</p>
                    </div>
                </div>
                @forelse ($todaySessions as $session)
                    <div class="cluster" style="justify-content: space-between; padding: var(--space-2) 0; border-top: 1px solid var(--border-subtle);">
                        <span>{{ $session->member->name }}</span>
                        <span class="caption text-secondary num">
                            {{ $session->starts_at->format('H:i') }}–{{ $session->ends_at->format('H:i') }}
                        </span>
                    </div>
                @empty
                    <div class="empty-state">Belum ada latihan tercatat hari ini.</div>
                @endforelse
            </x-card>
        </div>

        <x-card title="Paket & harga PT">
            <p class="caption text-muted" style="margin-bottom: var(--space-4);">
                Atur paket sesi dan harga khusus untuk PT ini. Paket aktif langsung tampil di POS pada kategori Paket PT.
            </p>

            @can('create', App\Models\Package::class)
                <form method="POST" action="{{ route('manage.trainers.pt-packages.store', $trainer) }}" class="stack"
                    style="gap: var(--space-4); margin-bottom: var(--space-5);">
                    @csrf
                    <div class="grid-2">
                        <x-input name="name" label="Nama paket" placeholder="Mis. Paket 10 Sesi" required />
                        <x-input-rupiah name="price" label="Harga (Rupiah)" required />
                        <x-input name="visit_quota" label="Jumlah sesi" type="number" min="1" value="1" required />
                        <x-input name="valid_days" label="Masa berlaku (hari)" type="number" min="1" value="60" required />
                    </div>
                    <div class="cluster" style="justify-content: space-between;">
                        <label class="cluster caption text-secondary">
                            <input type="checkbox" name="is_active" value="1" checked>
                            Paket aktif dan tampil di POS
                        </label>
                        <x-button variant="primary" type="submit">Tambah paket PT</x-button>
                    </div>
                </form>
            @endcan

            <x-table :headers="['Nama paket', ['label' => 'Sesi', 'numeric' => true], ['label' => 'Masa berlaku', 'numeric' => true], ['label' => 'Harga', 'numeric' => true], 'Status', ['label' => 'Aksi', 'numeric' => true]]">
                @forelse ($ptPackages as $package)
                    <tr>
                        <td data-label="Nama paket">{{ $package->name }}</td>
                        <td data-label="Sesi" class="is-numeric">{{ $package->visit_quota }} sesi</td>
                        <td data-label="Masa berlaku" class="is-numeric">{{ $package->valid_days }} hari</td>
                        <td data-label="Harga" class="is-numeric">{{ rupiah($package->price) }}</td>
                        <td data-label="Status">
                            @if ($package->is_active)
                                <x-badge status="active" />
                            @else
                                <x-badge status="expired" label="NONAKTIF" />
                            @endif
                        </td>
                        <td data-label="Aksi" class="is-numeric">
                            <div class="table-actions">
                                @can('update', $package)
                                    <x-button variant="ghost" @click="$store.modals.open('edit-pt-package-{{ $package->id }}')">
                                        Ubah
                                    </x-button>
                                @endcan
                                @can('delete', $package)
                                    <x-button variant="danger" @click="$store.modals.open('delete-pt-package-{{ $package->id }}')">
                                        Nonaktifkan
                                    </x-button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">Belum ada paket PT. Tambahkan paket pertama di atas.</div>
                        </td>
                    </tr>
                @endforelse
            </x-table>
        </x-card>

        <div class="calendar-toolbar">
            <div>
                <p class="stat-label">Kalender latihan PT</p>
                <p class="h2">{{ tanggal_indonesia($monthStart, 'F Y') }}</p>
            </div>
            <div class="cluster">
                <x-button variant="ghost" :href="route('manage.trainers.show', ['trainer' => $trainer, 'month' => $prev])"
                    aria-label="Bulan sebelumnya">← Sebelumnya</x-button>
                <x-button variant="secondary" :href="route('manage.trainers.show', ['trainer' => $trainer, 'month' => now()->format('Y-m')])">
                    Bulan ini
                </x-button>
                <x-button variant="ghost" :href="route('manage.trainers.show', ['trainer' => $trainer, 'month' => $next])"
                    aria-label="Bulan berikutnya">Berikutnya →</x-button>
            </div>
        </div>

        @include('partials.pt-calendar', ['showTrainer' => false])
    </div>

    @foreach ($ptPackages as $package)
        @can('update', $package)
            <x-modal name="edit-pt-package-{{ $package->id }}" title="Ubah paket PT">
                <form id="edit-pt-package-form-{{ $package->id }}" method="POST"
                    action="{{ route('manage.pt-packages.update', $package) }}" class="stack" style="gap: var(--space-4);">
                    @csrf
                    @method('PUT')
                    <x-input name="name" :id="'pt-package-name-'.$package->id" label="Nama paket" :value="$package->name" required />
                    <x-input-rupiah name="price" :id="'pt-package-price-'.$package->id" label="Harga (Rupiah)"
                        :value="$package->price" required />
                    <div class="grid-2">
                        <x-input name="visit_quota" :id="'pt-package-quota-'.$package->id" label="Jumlah sesi" type="number"
                            min="1" :value="$package->visit_quota" required />
                        <x-input name="valid_days" :id="'pt-package-valid-'.$package->id" label="Masa berlaku (hari)"
                            type="number" min="1" :value="$package->valid_days" required />
                    </div>
                    <label class="cluster caption text-secondary">
                        <input type="checkbox" name="is_active" value="1" @checked($package->is_active)>
                        Paket aktif dan tampil di POS
                    </label>
                </form>
                <x-slot:footer>
                    <x-button variant="secondary" @click="$store.modals.close('edit-pt-package-{{ $package->id }}')">Batal</x-button>
                    <x-button variant="primary" type="submit" form="edit-pt-package-form-{{ $package->id }}">Simpan</x-button>
                </x-slot:footer>
            </x-modal>
        @endcan

        @can('delete', $package)
            <x-confirm-delete name="delete-pt-package-{{ $package->id }}" title="Nonaktifkan {{ $package->name }}?"
                :action="route('manage.pt-packages.destroy', $package)" label="Nonaktifkan paket">
                <p class="caption text-secondary">Paket tidak akan muncul lagi di POS.</p>
            </x-confirm-delete>
        @endcan
    @endforeach
@endsection
