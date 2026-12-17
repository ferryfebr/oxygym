@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('page-title', 'Log Aktivitas')

@section('content')
    <form method="GET" action="{{ route('manage.logs.index') }}" class="page-toolbar">
        <div class="cluster">
            <div class="field">
                <label class="field__label" for="category">Kategori</label>
                <select id="category" name="category" class="input">
                    <option value="">Semua</option>
                    <option value="activity" @selected(request('category') === 'activity')>Aktivitas</option>
                    <option value="auth" @selected(request('category') === 'auth')>Autentikasi</option>
                </select>
            </div>

            <div class="field">
                <label class="field__label" for="search">Cari aksi</label>
                <input id="search" name="search" class="input" value="{{ request('search') }}"
                    placeholder="member.created">
            </div>
        </div>

        <x-button variant="secondary" type="submit">Terapkan Filter</x-button>
    </form>

    <x-table :headers="['Waktu', 'Aktor', 'Kategori', 'Aksi', 'Subjek', 'IP']">
        @forelse ($logs as $log)
            <tr>
                <td data-label="Waktu">{{ tanggal_indonesia($log->created_at, 'j M Y H:i') }}</td>
                <td data-label="Aktor">{{ $log->user?->name ?? 'Guest' }} ({{ $log->actor_role }})</td>
                <td data-label="Kategori">{{ $log->category === 'auth' ? 'Autentikasi' : 'Aktivitas' }}</td>
                <td data-label="Aksi">{{ $log->action }}</td>
                <td data-label="Subjek">{{ $log->subject_type ?? '—' }}{{ $log->subject_id ? ' #' . $log->subject_id : '' }}</td>
                <td data-label="IP">{{ $log->ip ?? '—' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <div class="empty-state">Belum ada log aktivitas.</div>
                </td>
            </tr>
        @endforelse
    </x-table>

    @include('layouts.partials.pagination', ['paginator' => $logs])
@endsection
