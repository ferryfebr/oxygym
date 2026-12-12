@php
    $monthStart = \Illuminate\Support\Carbon::parse($month . '-01')->startOfMonth();
    $gridStart = $monthStart->copy()->startOfWeek(\Illuminate\Support\Carbon::MONDAY);
    $byDate = $sessions->groupBy(fn ($session) => $session->starts_at->toDateString());
@endphp

<div class="calendar">
    @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $weekday)
        <div class="calendar__weekday">{{ $weekday }}</div>
    @endforeach

    @for ($i = 0; $i < 42; $i++)
        @php($day = $gridStart->copy()->addDays($i))
        <div class="calendar__day @if ($day->month !== $monthStart->month) is-outside @endif">
            <span class="calendar__date">{{ $day->day }}</span>

            @foreach ($byDate->get($day->toDateString(), collect()) as $session)
                <div class="calendar__event
                    @if ($session->status === App\Enums\PtSessionStatus::CANCELLED) is-cancelled @endif
                    @if ($session->status === App\Enums\PtSessionStatus::DONE) is-done @endif">
                    <span>{{ $session->starts_at->format('H:i') }}</span>
                    <span>{{ $session->member->name }}</span>
                </div>
            @endforeach
        </div>
    @endfor
</div>

<div class="calendar-agenda">
    @forelse ($sessions as $session)
        <div class="calendar-agenda__item">
            <div>
                <p class="h2">{{ $session->member->name }}</p>
                <p class="caption text-muted">
                    {{ tanggal_indonesia($session->starts_at, 'j M Y H:i') }}–{{ $session->ends_at->format('H:i') }}
                </p>
            </div>
            <span class="badge
                @if ($session->status === App\Enums\PtSessionStatus::DONE) badge--success @endif
                @if ($session->status === App\Enums\PtSessionStatus::CANCELLED) badge--void @endif
                @if ($session->status === App\Enums\PtSessionStatus::SCHEDULED) badge--info @endif">
                {{ strtoupper($session->status->value) }}
            </span>
        </div>
    @empty
        <div class="empty-state">Tidak ada sesi pada bulan ini.</div>
    @endforelse
</div>
