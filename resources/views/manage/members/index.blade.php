@extends('layouts.app')

@section('title', 'Member')
@section('page-title', 'Member')

@section('content')
    <div class="page-toolbar">
        <form method="GET" action="{{ route('manage.members.index') }}" class="cluster">
            <div class="field">
                <label class="field__label" for="search">Cari nama atau HP</label>
                <input id="search" name="search" class="input" value="{{ $search ?? request('search') }}"
                    placeholder="Budi atau 0812">
            </div>

            <div class="field">
                <label class="field__label" for="status">Status</label>
                <select id="status" name="status" class="input">
                    <option value="">Semua</option>
                    <option value="active" @selected($status === 'active')>Aktif</option>
                    <option value="expiring" @selected($status === 'expiring')>Hampir habis</option>
                    <option value="expired" @selected($status === 'expired')>Kedaluwarsa</option>
                    <option value="not_member" @selected($status === 'not_member')>Belum member</option>
                </select>
            </div>

            <x-button variant="secondary" type="submit">Terapkan Filter</x-button>

            @if (request()->filled('search') || request()->filled('status'))
                <x-button variant="ghost" :href="route('manage.members.index')">Reset Filter</x-button>
            @endif
        </form>

        <p class="caption text-muted" style="max-width: 36ch; text-align: right;">
            Member baru otomatis terdaftar dari POS saat membeli paket gym minimal 1 bulan.
        </p>
    </div>

    <div class="cluster" style="margin-bottom: var(--space-4);">
        <a class="badge-link" href="{{ route('manage.members.index', ['status' => 'active']) }}"
            aria-label="Tampilkan member aktif">
            <x-badge status="active" label="Aktif {{ $statusCounts['active'] }}" />
        </a>
        <a class="badge-link" href="{{ route('manage.members.index', ['status' => 'expiring']) }}"
            aria-label="Tampilkan member hampir habis">
            <x-badge status="expiring" label="Hampir habis {{ $statusCounts['expiring'] }}" />
        </a>
        <a class="badge-link" href="{{ route('manage.members.index', ['status' => 'expired']) }}"
            aria-label="Tampilkan member kedaluwarsa">
            <x-badge status="expired" label="Kedaluwarsa {{ $statusCounts['expired'] }}" />
        </a>
        <a class="badge-link" href="{{ route('manage.members.index', ['status' => 'not_member']) }}"
            aria-label="Tampilkan member belum member">
            <x-badge status="not_member" label="Belum member {{ $statusCounts['not_member'] }}" />
        </a>
        <span class="badge badge--info">Sedang latihan hari ini: {{ count($activeTodayIds) }}</span>
    </div>

    <x-table :headers="['Kode', 'Nama', 'HP', 'Status', 'Aktivitas Hari Ini', 'Bergabung', ['label' => 'Aksi', 'numeric' => true]]">
        @forelse ($members as $member)
            <tr>
                <td data-label="Kode">{{ $member->member_code }}</td>
                <td data-label="Nama">
                    <span class="member-name-active">
                        @if (in_array($member->id, $activeTodayIds, true))
                            <span class="training-dot" title="Sedang latihan hari ini"
                                aria-label="Sedang latihan hari ini"></span>
                        @endif
                        <a href="{{ route('manage.members.show', $member) }}">{{ $member->name }}</a>
                    </span>
                </td>
                <td data-label="HP">
                    @if ($member->phone)
                        <a href="{{ whatsapp_url($member->phone) }}" target="_blank" rel="noopener noreferrer">
                            {{ $member->phone }}
                        </a>
                    @else
                        —
                    @endif
                </td>
                <td data-label="Status"><x-badge :status="$member->membership_status" /></td>
                <td data-label="Aktivitas Hari Ini">
                    @if (in_array($member->id, $activeTodayIds, true))
                        <x-badge status="info" label="SEDANG LATIHAN" />
                    @else
                        <span class="caption text-muted">—</span>
                    @endif
                </td>
                <td data-label="Bergabung">{{ tanggal_indonesia($member->joined_at) }}</td>
                <td data-label="Aksi" class="is-numeric">
                    <div class="table-actions">
                        <x-button variant="secondary" :href="route('manage.members.show', $member)">Detail</x-button>
                        @can('update', $member)
                            <x-button variant="ghost" :href="route('manage.members.edit', $member)">Ubah</x-button>
                        @endcan
                        @can('delete', $member)
                            <x-button variant="danger" @click="$store.modals.open('delete-member-{{ $member->id }}')">
                                Hapus dari daftar
                            </x-button>
                        @endcan
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7">
                    <div class="empty-state">Tidak ada member yang cocok dengan filter.</div>
                </td>
            </tr>
        @endforelse
    </x-table>

    @include('layouts.partials.pagination', ['paginator' => $members])

    @foreach ($members as $member)
        @can('delete', $member)
            <x-confirm-delete name="delete-member-{{ $member->id }}" title="Hapus {{ $member->name }} dari daftar member?"
                :action="route('manage.members.destroy', $member)" label="Hapus dari daftar">
                <p class="caption text-secondary">
                    Member akan dihapus dari daftar aktif. Riwayat keanggotaan, pembayaran, dan kunjungan tetap
                    tersimpan dan tidak ikut terhapus.
                </p>
            </x-confirm-delete>
        @endcan
    @endforeach
@endsection
