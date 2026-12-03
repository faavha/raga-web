@props(['name'])
@php
    $path = match ($name) {
        'pulse' => 'M2 12h5l3-7 4 14 3-7h5',
        'heart' => 'M12 20 4.7 12.8a4.6 4.6 0 0 1 6.5-6.5l.8.8.8-.8a4.6 4.6 0 0 1 6.5 6.5Z',
        'sleep' => 'M3 18V6m0 8h18v4m-18-2h18m0-2v-3a2 2 0 0 0-2-2H9v5M6 9h.01',
        'battery' => 'M3 7h16v10H3zM22 10v4M6 10h6v4H6z',
        'run' => 'M15 4h.01M8 21l4-5-2-4m-4 0 3-4h5l3 3h4m-7-3-2 5 4 3v4',
        default => 'M5 12h14m-7-7v14',
    };
@endphp
<svg {{ $attributes->class('raga-icon') }} aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $path }}"/></svg>
