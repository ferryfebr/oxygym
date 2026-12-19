@props([
    'name',
    'label' => null,
    'value' => '08:00',
    'id' => null,
    'hint' => null,
])

<?php
    $inputId = $id ?? $name;
    $initial = (string) old($name, $value);

    if (preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $initial) !== 1) {
        $initial = $value;
    }

    $hours = array_map(fn ($hour) => sprintf('%02d', $hour), range(1, 23));
    $hours = array_merge(['00'], $hours);
    $minutes = array_map(fn ($minute) => sprintf('%02d', $minute), range(0, 59));
?>

<div class="field time-picker" x-data="timePicker24({ initial: @js($initial) })"
    @click.outside="open = false" @keydown.escape.window="open = false">
    @if ($label)
        <label class="field__label" for="{{ $inputId }}-control">{{ $label }}</label>
    @endif

    <input type="hidden" name="{{ $name }}" :value="value" value="{{ $initial }}">

    <div class="time-picker__control-wrap">
        <button type="button" id="{{ $inputId }}-control" class="input time-picker__control"
            @click="toggle()" x-bind:aria-expanded="open.toString()" aria-haspopup="listbox">
            <span x-text="value">{{ $initial }}</span>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9" />
                <path d="M12 7v5l3.5 2" />
            </svg>
        </button>

        <div class="time-picker__popover" x-show="open" x-cloak x-transition.opacity.duration.100ms
            role="listbox" aria-label="{{ $label ?? 'Pilih jam' }}">
            <div class="time-picker__columns">
                <div class="time-picker__column">
                    <p class="time-picker__heading">Jam</p>
                    <div class="time-picker__list" x-ref="hourList" role="listbox" aria-label="Jam">
                        @foreach ($hours as $hour)
                            <button type="button" class="time-picker__option"
                                :class="{ 'is-selected': hour === '{{ $hour }}' }"
                                @click="hour = '{{ $hour }}'; commit()">{{ $hour }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="time-picker__column">
                    <p class="time-picker__heading">Menit</p>
                    <div class="time-picker__list" x-ref="minuteList" role="listbox" aria-label="Menit">
                        @foreach ($minutes as $minute)
                            <button type="button" class="time-picker__option"
                                :class="{ 'is-selected': minute === '{{ $minute }}' }"
                                @click="minute = '{{ $minute }}'; commit(); open = false">{{ $minute }}</button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <p class="field__hint">{{ $hint ?? 'Format 24 jam (00:00–23:59).' }}</p>
</div>
