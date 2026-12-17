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
                    <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                </select>
            </div>

            <x-button variant="secondary" type="submit">Terapkan Filter</x-button>

            @if (request()->filled('search') || request()->filled('status'))
                <x-button variant="ghost" :href="route('manage.members.index')">Reset Filter</x-button>
            @endif
        </form>

        @can('create', App\Models\Member::class)
            <x-button variant="primary" :href="route('manage.members.create')">Tambah member</x-button>
        @endcan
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
        <a class="badge-link" href="{{ route('manage.members.index', ['status' => 'inactive']) }}"
            aria-label="Tampilkan member nonaktif">
            <x-badge status="void" label="Nonaktif {{ $statusCounts['inactive'] }}" />
        </a>
    </div>

    <x-table :headers="['Kode', 'Nama', 'HP', 'Status', 'Bergabung', ['label' => 'Aksi', 'numeric' => true]]">
        @forelse ($members as $member)
            <tr>
                <td data-label="Kode">{{ $member->member_code }}</td>
                <td data-label="Nama">
                    <a href="{{ route('manage.members.show', $member) }}">{{ $member->name }}</a>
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
                <td data-label="Bergabung">{{ tanggal_indonesia($member->joined_at) }}</td>
                <td data-label="Aksi" class="is-numeric">
                    <div class="table-actions">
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
                <td colspan="6">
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
