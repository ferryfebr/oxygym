@php
    $monthStart = \Illuminate\Support\Carbon::parse($month . '-01')->startOfMonth();
    $gridStart = $monthStart->copy()->startOfWeek(\Illuminate\Support\Carbon::MONDAY);
    $gridEnd = $monthStart->copy()->endOfMonth()->startOfWeek(\Illuminate\Support\Carbon::MONDAY)->addDays(6);
    $daysInGrid = (int) $gridStart->diffInDays($gridEnd->copy()->startOfDay()) + 1;
    $byDate = $sessions->groupBy(fn ($session) => $session->starts_at->toDateString());
@endphp

<section class="calendar-panel" aria-label="Kalender latihan PT {{ tanggal_indonesia($monthStart, 'F Y') }}">
    <div class="calendar-panel__head">
        <div class="cluster" style="gap: var(--space-2);">
            @if ($sessions->isEmpty())
                <span class="caption text-muted">Belum ada catatan latihan pada bulan ini.</span>
            @else
                <span class="pos-count-pill">{{ $sessions->count() }} catatan latihan</span>
            @endif
        </div>
        <span class="caption text-muted">Kalender latihan PT</span>
    </div>

    <div class="calendar">
        @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $weekday)
            <div class="calendar__weekday">{{ $weekday }}</div>
        @endforeach

        @for ($i = 0; $i < $daysInGrid; $i++)
            @php
                $day = $gridStart->copy()->addDays($i);
                $isToday = $day->isSameDay(today());
            @endphp
            <div class="calendar__day
                @if ($day->month !== $monthStart->month) is-outside @endif
                @if ($isToday) is-today @endif
                @if ($day->isWeekend()) is-weekend @endif">
                <div class="calendar__day-head">
                    <span class="calendar__date">{{ $day->day }}</span>
                    @if ($isToday)
                        <span class="calendar__today">Hari ini</span>
                    @endif
                </div>

                <div class="calendar__events">
                    @foreach ($byDate->get($day->toDateString(), collect()) as $session)
                        <div class="calendar__event calendar__event--done">
                            <span class="calendar__event-time">
                                {{ $session->starts_at->format('H:i') }}–{{ $session->ends_at->format('H:i') }}
                            </span>
                            <span class="calendar__event-name">{{ $session->member->name }}</span>
                            @if ($showTrainer ?? false)
                                <span class="calendar__event-meta">{{ $session->trainer->name }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endfor
    </div>

    <div class="calendar-agenda">
        @forelse ($sessions as $session)
            <article class="agenda-card agenda-card--done">
                <div class="agenda-card__date">
                    <span class="agenda-card__day">{{ $session->starts_at->format('d') }}</span>
                    <span class="agenda-card__month">{{ tanggal_indonesia($session->starts_at, 'M') }}</span>
                </div>
                <div class="agenda-card__body">
                    <p class="h2">{{ $session->member->name }}</p>
                    <p class="caption text-secondary">
                        {{ $session->starts_at->format('H:i') }}–{{ $session->ends_at->format('H:i') }}
                        @if ($showTrainer ?? false)
                            · {{ $session->trainer->name }}
                        @endif
                    </p>
                </div>
            </article>
        @empty
            <div class="empty-state">Tidak ada catatan latihan pada bulan ini.</div>
        @endforelse
    </div>
</section>
