@props([
    'headers' => [],
    'caption' => null,
])

<div class="table-wrap">
    <table class="table">
        @if ($caption)
            <caption class="sr-only">{{ $caption }}</caption>
        @endif

        @if ($headers)
            <thead>
                <tr>
                    @foreach ($headers as $header)
                        @php
                            $numeric = is_array($header) && ($header['numeric'] ?? false);
                            $label = is_array($header) ? ($header['label'] ?? '') : $header;
                        @endphp
                        <th scope="col" @class(['is-numeric' => $numeric])>{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
        @endif

        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>
