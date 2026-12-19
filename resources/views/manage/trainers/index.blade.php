@extends('layouts.app')

@section('title', 'Personal Trainer')
@section('page-title', 'Personal Trainer')

@section('content')
    <div class="stack">
        <div class="page-toolbar">
            <p class="caption text-muted" style="max-width: 70ch;">
                Kelola akun PT, paket & harga, dan lihat aktivitas latihan tiap PT di halaman ini.
            </p>
            @can('create', App\Models\Trainer::class)
                <x-button variant="primary" @click="$store.modals.open('create-trainer')">Tambah PT</x-button>
            @endcan
        </div>

        @forelse ($trainers as $trainer)
            <?php $trainerPackages = $trainer->ptPackages; ?>

            <div class="stack" id="trainer-{{ $trainer->id }}" x-data="{ packagesOpen: false }">
                <x-card>
                    <div class="page-toolbar" style="margin-bottom: var(--space-3); align-items: flex-start;">
                        <div>
                            <p class="label text-muted">
                                {{ $trainer->user?->username ? $trainer->user->username.' · ' : '' }}{{ $trainer->user?->email ?? '—' }}
                            </p>
                            <p class="h2">{{ $trainer->name }}</p>
                            <p class="caption text-secondary">
                                HP:
                                @if ($trainer->phone)
                                    <a href="{{ whatsapp_url($trainer->phone) }}" target="_blank"
                                        rel="noopener noreferrer">{{ $trainer->phone }}</a>
                                @else
                                    —
                                @endif
                            </p>
                            @if ($trainer->bio)
                                <p class="body-lg text-secondary" style="margin-top: var(--space-2);">
                                    {{ $trainer->bio }}
                                </p>
                            @endif
                        </div>

                        <div class="cluster" style="justify-content: flex-end;">
                            @if ($trainer->is_active)
                                <x-badge status="active" />
                            @else
                                <x-badge status="expired" label="NONAKTIF" />
                            @endif

                            <x-button variant="secondary" type="button"
                                x-on:click="packagesOpen = !packagesOpen"
                                x-bind:aria-expanded="packagesOpen.toString()"
                                aria-controls="packages-{{ $trainer->id }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 3 4 7.5v9L12 21l8-4.5v-9L12 3Z" />
                                    <path d="M4 7.5 12 12l8-4.5M12 12v9" />
                                </svg>
                                Paket PT ({{ $trainerPackages->count() }})
                            </x-button>

                            <x-button variant="secondary"
                                :href="route('manage.trainers.index', ['activity' => $trainer->id])">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="5" width="18" height="16" rx="2" />
                                    <path d="M3 10h18M8 3v4M16 3v4" />
                                </svg>
                                Aktivitas
                            </x-button>

                            @can('update', $trainer)
                                <x-button variant="secondary"
                                    @click="$store.modals.open('edit-trainer-{{ $trainer->id }}')">
                                    Ubah
                                </x-button>
                            @endcan

                            @can('delete', $trainer)
                                <x-button variant="danger"
                                    @click="$store.modals.open('delete-trainer-{{ $trainer->id }}')">
                                    Nonaktifkan
                                </x-button>
                            @endcan
                        </div>
                    </div>

                    <div class="cluster" style="justify-content: space-between;">
                        <span class="badge badge--info">Member aktif: {{ $trainer->active_members_count }}</span>
                    </div>
                </x-card>

                <div id="packages-{{ $trainer->id }}" x-show="packagesOpen" x-cloak
                    x-transition.opacity.duration.200ms>
                    <x-card :title="'Paket & harga PT '.$trainer->name">
                        <div class="page-toolbar" style="margin-bottom: var(--space-4);">
                            <p class="caption text-muted">
                                Paket aktif langsung tampil di POS pada kategori Paket PT.
                            </p>
                            @can('create', App\Models\Package::class)
                                <x-button variant="secondary"
                                    @click="$store.modals.open('create-pt-package-{{ $trainer->id }}')">
                                    Tambah paket PT
                                </x-button>
                            @endcan
                        </div>

                        <x-table :headers="['Nama paket', ['label' => 'Sesi', 'numeric' => true], ['label' => 'Masa berlaku', 'numeric' => true], ['label' => 'Harga', 'numeric' => true], 'Status', ['label' => 'Aksi', 'numeric' => true]]">
                            @forelse ($trainerPackages as $package)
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
                                                <x-button variant="ghost"
                                                    @click="$store.modals.open('edit-pt-package-{{ $package->id }}')">
                                                    Ubah
                                                </x-button>
                                            @endcan
                                            @can('delete', $package)
                                                <x-button variant="danger"
                                                    @click="$store.modals.open('delete-pt-package-{{ $package->id }}')">
                                                    Nonaktifkan
                                                </x-button>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-state">Belum ada paket PT untuk {{ $trainer->name }}.</div>
                                    </td>
                                </tr>
                            @endforelse
                        </x-table>
                    </x-card>
                </div>
            </div>
        @empty
            <x-card>
                <div class="empty-state">Belum ada PT.</div>
            </x-card>
        @endforelse

        @include('layouts.partials.pagination', ['paginator' => $trainers])

        @can('create', App\Models\Trainer::class)
            <x-modal name="create-trainer" title="Tambah PT">
                <form id="create-trainer-form" method="POST" action="{{ route('manage.trainers.store') }}" class="stack"
                    style="gap: var(--space-4);">
                    @csrf

                    <div class="grid-2">
                        <x-input name="name" id="create-trainer-name" label="Nama tampilan"
                            :value="old('name')" :error="$errors->first('name')" required />
                        <x-input name="phone" id="create-trainer-phone" label="Nomor HP" :value="old('phone')"
                            :error="$errors->first('phone')" required />
                        <x-input name="bio" id="create-trainer-bio" label="Bio (opsional)" :value="old('bio')"
                            :error="$errors->first('bio')" />
                    </div>

                    <p class="stat-label">Akun login PT</p>

                    <div class="grid-2">
                        <x-input name="username" id="create-trainer-username" label="Username"
                            :value="old('username')" :error="$errors->first('username')"
                            hint="Username tidak boleh sama dengan akun lain." required autocomplete="off" />
                        <x-input name="email" id="create-trainer-email" label="Email" type="email"
                            :value="old('email')" :error="$errors->first('email')" required />
                        <x-input name="password" id="create-trainer-password" label="Password" type="password"
                            :error="$errors->first('password')" hint="Minimal 8 karakter, huruf dan angka."
                            required autocomplete="off" />
                        <x-input name="password_confirmation" id="create-trainer-password-confirmation"
                            label="Ulangi password" type="password" required autocomplete="off" />
                    </div>

                    <label class="cluster caption text-secondary">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))>
                        PT aktif
                    </label>
                </form>
                <x-slot:footer>
                    <x-button variant="secondary" @click="$store.modals.close('create-trainer')">Batal</x-button>
                    <x-button variant="primary" type="submit" form="create-trainer-form">Simpan</x-button>
                </x-slot:footer>
            </x-modal>
        @endcan

        @foreach ($trainers as $trainer)
            @can('update', $trainer)
                <x-modal name="edit-trainer-{{ $trainer->id }}" title="Ubah PT {{ $trainer->name }}">
                    <form id="edit-trainer-form-{{ $trainer->id }}" method="POST"
                        action="{{ route('manage.trainers.update', $trainer) }}" class="stack"
                        style="gap: var(--space-4);">
                        @csrf
                        @method('PUT')

                        <div class="grid-2">
                            <x-input name="name" :id="'edit-trainer-name-'.$trainer->id" label="Nama tampilan"
                                :value="$trainer->name" required />
                            <x-input name="phone" :id="'edit-trainer-phone-'.$trainer->id" label="Nomor HP"
                                :value="$trainer->phone" required />
                            <x-input name="bio" :id="'edit-trainer-bio-'.$trainer->id" label="Bio (opsional)"
                                :value="$trainer->bio" />
                        </div>

                        <p class="stat-label">Akun login PT</p>

                        <div class="grid-2">
                            <x-input name="username" :id="'edit-trainer-username-'.$trainer->id" label="Username"
                                :value="$trainer->user?->username" hint="Username dipakai PT untuk login."
                                required autocomplete="off" />
                            <x-input name="email" :id="'edit-trainer-email-'.$trainer->id" label="Email" type="email"
                                :value="$trainer->user?->email" required />
                            <x-input name="password" :id="'edit-trainer-password-'.$trainer->id"
                                label="Password baru" type="password"
                                hint="Biarkan kosong jika tidak ingin mengubah password."
                                :required="! $trainer->user" autocomplete="off" />
                            <x-input name="password_confirmation" :id="'edit-trainer-password-confirmation-'.$trainer->id"
                                label="Ulangi password baru" type="password" autocomplete="off" />
                        </div>

                        <label class="cluster caption text-secondary">
                            <input type="checkbox" name="is_active" value="1" @checked($trainer->is_active)>
                            PT aktif
                        </label>
                    </form>
                    <x-slot:footer>
                        <x-button variant="secondary"
                            @click="$store.modals.close('edit-trainer-{{ $trainer->id }}')">Batal</x-button>
                        <x-button variant="primary" type="submit" form="edit-trainer-form-{{ $trainer->id }}">
                            Simpan
                        </x-button>
                    </x-slot:footer>
                </x-modal>
            @endcan

            @can('create', App\Models\Package::class)
                <x-modal name="create-pt-package-{{ $trainer->id }}" title="Tambah paket PT {{ $trainer->name }}">
                    <form id="create-pt-package-form-{{ $trainer->id }}" method="POST"
                        action="{{ route('manage.trainers.pt-packages.store', $trainer) }}" class="stack"
                        style="gap: var(--space-4);">
                        @csrf
                        <div class="grid-2">
                            <x-input name="name" :id="'create-pt-package-name-'.$trainer->id" label="Nama paket"
                                placeholder="Mis. Paket 10 Sesi" required />
                            <x-input-rupiah name="price" :id="'create-pt-package-price-'.$trainer->id"
                                label="Harga (Rupiah)" required />
                            <x-input name="visit_quota" :id="'create-pt-package-quota-'.$trainer->id"
                                label="Jumlah sesi" type="number" min="1" value="1" required />
                            <x-input name="valid_days" :id="'create-pt-package-valid-'.$trainer->id"
                                label="Masa berlaku (hari)" type="number" min="1" value="60" required />
                        </div>
                        <label class="cluster caption text-secondary">
                            <input type="checkbox" name="is_active" value="1" checked>
                            Paket aktif dan tampil di POS
                        </label>
                    </form>
                    <x-slot:footer>
                        <x-button variant="secondary"
                            @click="$store.modals.close('create-pt-package-{{ $trainer->id }}')">Batal</x-button>
                        <x-button variant="primary" type="submit"
                            form="create-pt-package-form-{{ $trainer->id }}">Simpan</x-button>
                    </x-slot:footer>
                </x-modal>
            @endcan

            @foreach ($trainerPackages as $package)
                @can('update', $package)
                    <x-modal name="edit-pt-package-{{ $package->id }}" title="Ubah paket PT">
                        <form id="edit-pt-package-form-{{ $package->id }}" method="POST"
                            action="{{ route('manage.pt-packages.update', $package) }}" class="stack"
                            style="gap: var(--space-4);">
                            @csrf
                            @method('PUT')
                            <x-input name="name" :id="'pt-package-name-'.$package->id" label="Nama paket"
                                :value="$package->name" required />
                            <x-input-rupiah name="price" :id="'pt-package-price-'.$package->id" label="Harga (Rupiah)"
                                :value="$package->price" required />
                            <div class="grid-2">
                                <x-input name="visit_quota" :id="'pt-package-quota-'.$package->id" label="Jumlah sesi"
                                    type="number" min="1" :value="$package->visit_quota" required />
                                <x-input name="valid_days" :id="'pt-package-valid-'.$package->id"
                                    label="Masa berlaku (hari)" type="number" min="1"
                                    :value="$package->valid_days" required />
                            </div>
                            <label class="cluster caption text-secondary">
                                <input type="checkbox" name="is_active" value="1" @checked($package->is_active)>
                                Paket aktif dan tampil di POS
                            </label>
                        </form>
                        <x-slot:footer>
                            <x-button variant="secondary"
                                @click="$store.modals.close('edit-pt-package-{{ $package->id }}')">Batal</x-button>
                            <x-button variant="primary" type="submit"
                                form="edit-pt-package-form-{{ $package->id }}">Simpan</x-button>
                        </x-slot:footer>
                    </x-modal>
                @endcan

                @can('delete', $package)
                    <x-confirm-delete name="delete-pt-package-{{ $package->id }}"
                        title="Nonaktifkan {{ $package->name }}?"
                        :action="route('manage.pt-packages.destroy', $package)" label="Nonaktifkan paket">
                        <p class="caption text-secondary">Paket tidak akan muncul lagi di POS.</p>
                    </x-confirm-delete>
                @endcan
            @endforeach

            @can('delete', $trainer)
                <x-confirm-delete name="delete-trainer-{{ $trainer->id }}"
                    title="Nonaktifkan {{ $trainer->name }}?"
                    :action="route('manage.trainers.destroy', $trainer)" label="Nonaktifkan" />
            @endcan
        @endforeach

        @if ($activityTrainer && $activityMonthStart)
            <div x-data x-init="$store.modals.open('trainer-activity-{{ $activityTrainer->id }}')"></div>
            <x-modal name="trainer-activity-{{ $activityTrainer->id }}" size="wide"
                title="Aktivitas {{ $activityTrainer->name }}"
                description="Kalender member yang dilatih {{ $activityTrainer->name }}.">
                <div class="stack" style="gap: var(--space-4);"
                    x-data="activityCalendar({
                        endpoint: @js(route('manage.trainers.index', ['activity' => $activityTrainer->id])),
                        month: @js($activityMonth),
                        currentMonth: @js(now()->format('Y-m')),
                    })">
                    <div class="calendar-toolbar">
                        <div>
                            <p class="stat-label">Kalender latihan PT</p>
                            <p class="h2" x-text="monthLabel">{{ tanggal_indonesia($activityMonthStart, 'F Y') }}</p>
                        </div>
                        <div class="cluster">
                            <x-button variant="ghost" type="button" x-on:click="go(prevMonth)"
                                x-bind:disabled="loading" aria-label="Bulan sebelumnya">← Sebelumnya</x-button>
                            <x-button variant="secondary" type="button" x-on:click="go(currentMonth)"
                                x-bind:disabled="loading">Bulan ini</x-button>
                            <x-button variant="ghost" type="button" x-on:click="go(nextMonth)"
                                x-bind:disabled="loading" aria-label="Bulan berikutnya">Berikutnya →</x-button>
                        </div>
                    </div>

                    <div x-ref="calendar" x-bind:class="{ 'calendar-loading': loading }"
                        x-bind:aria-busy="loading.toString()" aria-live="polite">
                        @include('partials.pt-calendar', [
                            'sessions' => $activitySessions,
                            'month' => $activityMonth,
                            'showTrainer' => false,
                        ])
                    </div>
                </div>
                <x-slot:footer>
                    <x-button variant="secondary" :href="route('manage.trainers.index')">Tutup</x-button>
                </x-slot:footer>
            </x-modal>
        @endif
    </div>
@endsection
