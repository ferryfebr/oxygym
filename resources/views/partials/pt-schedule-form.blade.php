@php
    $firstQueue = $schedulableMembers->first();
    $defaultMemberId = $firstQueue['member']->id ?? '';
    $defaultCount = max(1, (int) ($firstQueue['available'] ?? 1));
@endphp

@if ($schedulableMembers->isEmpty())
    <div class="empty-state">
        Belum ada paket sesi PT aktif yang perlu dijadwalkan. Paket sesi PT yang dibeli member akan muncul di sini.
    </div>
@else
    <form method="POST" action="{{ $action }}" class="stack" style="gap: var(--space-4);"
        x-data="{
            selected: '{{ old('member_id', $defaultMemberId) }}',
            info: @js($memberSchedule),
            count: {{ (int) old('count', $defaultCount) }},
            get current() {
                return this.info[this.selected] ?? { remaining: 0, scheduled: 0, available: 0 };
            },
            init() {
                this.$watch('selected', () => {
                    this.count = Math.max(1, this.current.available);
                });
            }
        }">
        @csrf
        <div class="grid-2">
            @isset($trainers)
                <div class="field">
                    <label class="field__label" for="schedule_trainer_id">Personal Trainer</label>
                    <select id="schedule_trainer_id" name="trainer_id" class="input" required>
                        @foreach ($trainers as $trainer)
                            <option value="{{ $trainer->id }}" @selected((int) old('trainer_id', $trainers->first()?->id) === $trainer->id)>
                                {{ $trainer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endisset

            <div class="field">
                <label class="field__label" for="schedule_member_id">Member dengan paket PT</label>
                <select id="schedule_member_id" name="member_id" class="input" x-model="selected" required>
                    @foreach ($schedulableMembers as $row)
                        <option value="{{ $row['member']->id }}" @selected((int) old('member_id', $defaultMemberId) === $row['member']->id)>
                            {{ $row['member']->name }} — sisa {{ $row['remaining'] }} sesi ({{ $row['available'] }} belum dijadwalkan)
                        </option>
                    @endforeach
                </select>
                <p class="field__hint">
                    Sisa kuota <span class="num" x-text="current.remaining"></span> ·
                    terjadwal <span class="num" x-text="current.scheduled"></span> ·
                    belum dijadwalkan <span class="num" x-text="current.available"></span>
                </p>
            </div>
        </div>

        <div class="grid-2">
            <x-input name="starts_at" id="schedule_starts_at" label="Jadwal sesi pertama" type="datetime-local"
                :value="old('starts_at', now()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i'))" required />
            <x-input name="notes" id="schedule_notes" label="Catatan (opsional)" :value="old('notes')" />
        </div>

        <div class="grid-3">
            <div class="field">
                <label class="field__label" for="schedule_duration_minutes">Durasi (menit)</label>
                <input id="schedule_duration_minutes" name="duration_minutes" type="number" class="input" min="15"
                    max="480" step="5" value="{{ old('duration_minutes', 60) }}" required>
            </div>
            <div class="field">
                <label class="field__label" for="schedule_interval_days">Ulangi setiap (hari)</label>
                <input id="schedule_interval_days" name="interval_days" type="number" class="input" min="1"
                    max="30" value="{{ old('interval_days', 7) }}" required>
            </div>
            <div class="field">
                <label class="field__label" for="schedule_count">Jumlah sesi</label>
                <input id="schedule_count" name="count" type="number" class="input" min="1"
                    :max="Math.max(1, current.available)" x-model.number="count"
                    value="{{ (int) old('count', $defaultCount) }}" required>
                <p class="field__hint">Maks. <span class="num" x-text="current.available"></span> sesi sesuai kuota paket.</p>
            </div>
        </div>

        <div class="pt-schedule-submit">
            <p class="caption text-muted" style="max-width: 56ch;">
                Sistem membuat jadwal sekaligus sesuai jumlah sesi. Jadwal yang sudah dibuat bisa di-reschedule kapan saja.
            </p>
            <x-button variant="primary" type="submit" x-text="`Buat ${Math.max(1, Number(count) || 0)} jadwal`">
                Buat jadwal
            </x-button>
        </div>
    </form>
@endif
