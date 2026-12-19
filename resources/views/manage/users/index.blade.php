@extends('layouts.app')

@section('title', 'Pengguna')
@section('page-title', 'Pengguna')

@section('content')
    <div class="page-toolbar">
        <p class="caption text-muted">
            Kelola akun kasir dan owner. Akun PT dikelola di halaman PT, akun member di halaman Member.
        </p>
        @can('create', App\Models\User::class)
            <x-button variant="primary" :href="route('manage.users.create')">Tambah akun</x-button>
        @endcan
    </div>

    <x-table :headers="['Nama', 'Username', 'Email', 'Peran', 'Status', ['label' => 'Aksi', 'numeric' => true]]">
        @forelse ($users as $user)
            <tr>
                <td data-label="Nama">{{ $user->name }}</td>
                <td data-label="Username">{{ $user->username ?? '—' }}</td>
                <td data-label="Email">{{ $user->email }}</td>
                <td data-label="Peran"><span class="badge badge--void">{{ $user->role->label() }}</span></td>
                <td data-label="Status">
                    @if ($user->is_active)
                        <x-badge status="active" />
                    @else
                        <x-badge status="expired" label="NONAKTIF" />
                    @endif
                </td>
                <td data-label="Aksi" class="is-numeric">
                    <div class="table-actions">
                        @if ($user->id === auth()->id())
                            <x-button variant="ghost" :href="route('manage.account.edit')">Ubah akun</x-button>
                        @endif

                        @can('update', $user)
                            <x-button variant="ghost" :href="route('manage.users.edit', $user)">Ubah</x-button>

                            <form method="POST" action="{{ route('manage.users.toggle', $user) }}">
                                @csrf
                                <x-button variant="ghost" type="submit">
                                    {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </x-button>
                            </form>

                            <x-button variant="danger" @click="$store.modals.open('delete-user-{{ $user->id }}')">
                                Hapus
                            </x-button>
                        @endcan
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <div class="empty-state">Belum ada akun kasir atau owner.</div>
                </td>
            </tr>
        @endforelse
    </x-table>

    @include('layouts.partials.pagination', ['paginator' => $users])

    @foreach ($users as $user)
        @can('delete', $user)
            <x-confirm-delete name="delete-user-{{ $user->id }}" title="Hapus akun {{ $user->name }}?"
                :action="route('manage.users.destroy', $user)" label="Hapus akun">
                <p class="caption text-secondary">
                    Akun akan dihapus dari daftar aktif. Riwayat transaksi tetap disimpan.
                </p>
            </x-confirm-delete>
        @endcan
    @endforeach
@endsection
