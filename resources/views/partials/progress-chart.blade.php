@php
    $items = collect($measurements)->sortBy(fn ($item) => $item->measured_at)->values();
    $weights = $items->filter(fn ($item) => $item->weight_kg !== null)->values();
    $fats = $items->filter(fn ($item) => $item->body_fat_pct !== null)->values();

    $width = 640;
    $height = 220;
    $pad = 28;

    $scale = function ($series, string $metric) use ($width, $height, $pad, $items) {
        if ($series->isEmpty()) {
            return ['points' => '', 'dots' => collect()];
        }

        $numbers = $series->map(fn ($item) => (float) $item->{$metric})->values();
        $min = $numbers->min();
        $max = $numbers->max();

        if ($min === $max) {
            $min -= 1;
            $max += 1;
        }

        $dots = $series->map(function ($item) use ($items, $min, $max, $width, $height, $pad, $metric) {
            $index = $items->search(fn ($row) => $row->is($item));
            $count = max($items->count() - 1, 1);
            $x = $pad + ($index / $count) * ($width - $pad * 2);
            $value = (float) $item->{$metric};
            $y = $height - $pad - (($value - $min) / ($max - $min)) * ($height - $pad * 2);

            return ['x' => round($x, 1), 'y' => round($y, 1), 'value' => $value];
        });

        return ['points' => $dots->map(fn ($dot) => $dot['x'] . ',' . $dot['y'])->implode(' '), 'dots' => $dots];
    };

    $weightSeries = $scale($weights, 'weight_kg');
    $fatSeries = $scale($fats, 'body_fat_pct');
@endphp

<x-card title="Grafik progres">
    @if ($items->isEmpty())
        <div class="empty-state">Belum ada data tubuh untuk digrafikkan.</div>
    @else
        <svg class="chart" viewBox="0 0 {{ $width }} {{ $height }}" role="img"
            aria-label="Grafik berat dan lemak tubuh">
            @for ($i = 0; $i <= 4; $i++)
                <line class="chart__grid" x1="{{ $pad }}" x2="{{ $width - $pad }}"
                    y1="{{ $pad + ($i * ($height - $pad * 2) / 4) }}"
                    y2="{{ $pad + ($i * ($height - $pad * 2) / 4) }}" />
            @endfor

            @if ($weightSeries['points'])
                <polyline class="chart__line-weight" points="{{ $weightSeries['points'] }}" />
            @endif

            @if ($fatSeries['points'])
                <polyline class="chart__line-fat" points="{{ $fatSeries['points'] }}" />
            @endif

            @foreach ($weightSeries['dots'] as $dot)
                <circle class="chart__dot" cx="{{ $dot['x'] }}" cy="{{ $dot['y'] }}" r="3" />
            @endforeach

            <text class="chart__axis" x="{{ $pad }}" y="{{ $height - 8 }}">
                {{ tanggal_indonesia($items->first()->measured_at, 'j M') }}
            </text>
            <text class="chart__axis" x="{{ $width - $pad }}" y="{{ $height - 8 }}" text-anchor="end">
                {{ tanggal_indonesia($items->last()->measured_at, 'j M Y') }}
            </text>
        </svg>

        <div class="cluster" style="margin-top: var(--space-3);">
            <span class="caption text-secondary">— Berat (kg)</span>
            <span class="caption text-muted">--- Lemak tubuh (%)</span>
        </div>
    @endif
</x-card>
