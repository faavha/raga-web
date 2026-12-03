@props(['score', 'label'])
@php
    $value = is_numeric($score) && $score >= 0 && $score <= 100 ? (int) $score : null;
    $gradient = 'raga-gauge-'.\Illuminate\Support\Str::uuid();
@endphp
<div {{ $attributes->class('raga-gauge') }} aria-label="{{ $label }}: {{ $value === null ? 'data belum cukup' : $value.' dari 100' }}">
    <svg viewBox="0 0 120 120" aria-hidden="true">
        <defs><linearGradient id="{{ $gradient }}" x2="1" y2="1"><stop stop-color="#20804b"/><stop offset="1" stop-color="#a5d924"/></linearGradient></defs>
        <circle cx="60" cy="60" r="51" fill="none" stroke="currentColor" stroke-opacity=".15" stroke-width="10"/>
        @if ($value > 0)
            <circle cx="60" cy="60" r="51" fill="none" stroke="url(#{{ $gradient }})" stroke-width="10" stroke-linecap="round" pathLength="100" stroke-dasharray="{{ $value }} 100" transform="rotate(-90 60 60)"/>
        @endif
    </svg>
    <div aria-hidden="true"><span>{{ $label }}</span><strong>{{ $value ?? '—' }}</strong><small>/100</small></div>
</div>
