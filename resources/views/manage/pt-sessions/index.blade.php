@extends('layouts.app')

@section('title', 'Sesi PT')
@section('page-title', 'Sesi PT')

@section('content')
    @php
        $monthStart = \Illuminate\Support\Carbon::parse($month . '-01');
        $prev = $monthStart->copy()->subMonth()->format('Y-m');
        $next = $monthStart->copy()->addMonth()->format('Y-m');
    @endphp

    <div class="page-toolbar">
        <div class="cluster">
            <x-button variant="ghost" :href="route('manage.pt-sessions.index', ['month' => $prev])">Sebelumnya</x-button>
            <span class="h2">{{ tanggal_indonesia($monthStart, 'F Y') }}</span>
            <x-button variant="ghost" :href="route('manage.pt-sessions.index', ['month' => $next])">Berikutnya</x-button>
        </div>
    </div>

    @include('partials.pt-calendar')

    <x-card title="Buat sesi" style="margin-top: var(--space-5);">
        <form method="POST" action="{{ route('manage.pt-sessions.store') }}" class="stack" style="gap: var(--space-4);">
            @csrf
            <div class="grid-2">
                <div class="field">
                    <label class="field__label" for="trainer_id">PT</label>
                    <select id="trainer_id" name="trainer_id" class="input" required>
                        @foreach ($trainers as $trainer)
                            <option value="{{ $trainer->id }}">{{ $trainer->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label class="field__label" for="member_id">Member</label>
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
    </x-card>

    <x-card title="Daftar sesi" style="margin-top: var(--space-5);">
        @include('partials.pt-sessions-table', ['routePrefix' => $routePrefix, 'showTrainer' => true])
    </x-card>
@endsection
