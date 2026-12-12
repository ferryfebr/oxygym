@extends('layouts.app')

@section('title', 'Jadwal Sesi')
@section('page-title', 'Jadwal Sesi')

@section('content')
    @php
        $monthStart = \Illuminate\Support\Carbon::parse($month . '-01');
        $prev = $monthStart->copy()->subMonth()->format('Y-m');
        $next = $monthStart->copy()->addMonth()->format('Y-m');
    @endphp

    <div class="page-toolbar">
        <div class="cluster">
            <x-button variant="ghost" :href="route('trainer.sessions.index', ['month' => $prev])">Sebelumnya</x-button>
            <span class="h2">{{ tanggal_indonesia($monthStart, 'F Y') }}</span>
            <x-button variant="ghost" :href="route('trainer.sessions.index', ['month' => $next])">Berikutnya</x-button>
        </div>
    </div>

    @include('partials.pt-calendar')

    <x-card title="Buat sesi" style="margin-top: var(--space-5);">
        @if ($members->isEmpty())
            <div class="empty-state">Belum ada member binaan aktif.</div>
        @else
            <form method="POST" action="{{ route('trainer.sessions.store') }}" class="stack" style="gap: var(--space-4);">
                @csrf
                <div class="grid-2">
                    <div class="field">
                        <label class="field__label" for="member_id">Member binaan</label>
                        <select id="member_id" name="member_id" class="input" required>
                            @foreach ($members as $member)
                                <option value="{{ $member->id }}">{{ $member->name }} — {{ $member->member_code }}</option>
                            @endforeach
                        </select>
                    </div>

                    <x-input name="starts_at" label="Mulai" type="datetime-local"
                        :value="old('starts_at', now()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i'))" required />
                    <x-input name="ends_at" label="Selesai" type="datetime-local"
                        :value="old('ends_at', now()->addDay()->setTime(10, 0)->format('Y-m-d\TH:i'))" required />
                </div>

                <x-input name="notes" label="Catatan (opsional)" :value="old('notes')" />

                <div class="form-actions">
                    <x-button variant="primary" type="submit">Simpan sesi</x-button>
                </div>
            </form>
        @endif
    </x-card>

    <x-card title="Daftar sesi" style="margin-top: var(--space-5);">
        @include('partials.pt-sessions-table', ['routePrefix' => $routePrefix, 'showTrainer' => false])
    </x-card>
@endsection
