@extends('layouts.app')

@section('title', 'Monitor Penyimpanan')
@section('page-title', 'Monitor Penyimpanan')

@section('content')
    <div class="stack">
        <div class="grid-2">
            @foreach ($report['folders'] as $folder => $bytes)
                <x-card>
                    <p class="stat-label">Folder {{ $folder }}</p>
                    <p class="stat-value">{{ $monitor->human($bytes) }}</p>
                    @if ($monitor->overThreshold($folder, $bytes))
                        <x-badge status="expiring" label="MELEWATI AMBANG" />
                    @else
                        <x-badge status="active" label="NORMAL" />
                    @endif
                    <p class="caption text-muted" style="margin-top: var(--space-2);">
                        Ambang {{ $report['thresholds'][$folder . '_mb'] ?? '—' }} MB
                    </p>
                </x-card>
            @endforeach
        </div>

        <x-card title="Ukuran tabel">
            <x-table :headers="['Tabel', ['label' => 'Baris', 'numeric' => true], ['label' => 'Ukuran', 'numeric' => true]]">
                @forelse ($report['tables'] as $table)
                    <tr>
                        <td data-label="Tabel">{{ $table['name'] }}</td>
                        <td data-label="Baris" class="is-numeric">{{ number_format($table['rows'], 0, ',', '.') }}</td>
                        <td data-label="Ukuran" class="is-numeric">{{ $monitor->human($table['bytes']) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">
                            <div class="empty-state">Ukuran tabel hanya tersedia untuk MySQL.</div>
                        </td>
                    </tr>
                @endforelse
            </x-table>
        </x-card>
    </div>
@endsection
