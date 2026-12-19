@if ($members->isEmpty())
    <div class="empty-state">Belum ada member binaan aktif.</div>
@else
    <form method="POST" action="{{ route('trainer.sessions.store') }}" class="stack" style="gap: var(--space-4);">
        @csrf
        <div class="grid-3">
            <div class="field">
                <label class="field__label" for="training_member_id">Member yang dilatih</label>
                <select id="training_member_id" name="member_id" class="input" required>
                    @foreach ($members as $member)
                        @php
                            $quota = $memberQuotas[$member->id] ?? null;
                        @endphp
                        <option value="{{ $member->id }}" @selected((int) old('member_id') === $member->id)>
                            {{ $member->name }}
                            — {{ $quota !== null ? 'sisa '.$quota.' sesi' : 'tidak ada kuota PT aktif' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label class="field__label" for="start_time">Jam mulai</label>
                <input id="start_time" name="start_time" type="time" class="input"
                    value="{{ old('start_time', '08:00') }}" required>
            </div>
            <div class="field">
                <label class="field__label" for="end_time">Jam selesai</label>
                <input id="end_time" name="end_time" type="time" class="input"
                    value="{{ old('end_time', '09:00') }}" required>
            </div>
        </div>
        <div class="cluster" style="justify-content: space-between;">
            <p class="caption text-muted" style="max-width: 56ch;">
                Catat member yang selesai dilatih hari ini. Kuota sesi PT member otomatis berkurang 1.
            </p>
            <x-button variant="primary" type="submit">Simpan latihan</x-button>
        </div>
    </form>
@endif
