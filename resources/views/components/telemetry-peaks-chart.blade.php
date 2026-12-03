@props(['series' => [], 'caption' => null, 'reference' => null])
@php
    $series = array_values($series);
    $values = array_map(static fn ($p) => is_numeric($p['value'] ?? null) && is_finite((float)$p['value']) && $p['value'] >= 0 ? (float)$p['value'] : null, $series);
    $known = array_filter($values, static fn ($v) => $v !== null);
    $max = max(1, ceil(max($known ?: [0])));
    $segments = []; $segment = []; $dots = [];
    foreach ($values as $i => $v) {
        if ($v === null) { if ($segment) $segments[] = $segment; $segment = []; continue; }
        $x = 5 + 90 * (count($values) > 1 ? $i / (count($values)-1) : .5);
        $y = 32 - 27 * $v / $max;
        $segment[] = [$x,$y]; $dots[] = [$x,$y,$i];
    }
    if ($segment) $segments[] = $segment;
    $gradientId = 'raga-area-'.\Illuminate\Support\Str::uuid();
@endphp
<div {{ $attributes->merge(['class' => 'min-w-0']) }}>
    @if (count($known))
        <div class="flex gap-2">
            <div class="flex h-32 flex-col justify-between text-[10px] tabular-nums text-telemetry-slate" aria-hidden="true"><span>{{ $max }}</span><span>{{ $max/2 }}</span><span>0</span></div>
            <svg viewBox="0 0 100 36" preserveAspectRatio="none" class="h-32 min-w-0 flex-1" role="img" aria-label="Grafik tren nilai tercatat">
                <defs><linearGradient id="{{ $gradientId }}" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#65a85b" stop-opacity=".35"/><stop offset="1" stop-color="#65a85b" stop-opacity="0"/></linearGradient></defs>
                @foreach ([5,18.5,32] as $y)
                    <line x1="5" x2="95" y1="{{ $y }}" y2="{{ $y }}" stroke="#dde5d9" stroke-width="1" vector-effect="non-scaling-stroke"/>
                @endforeach
                @if (is_numeric($reference) && $reference >= 0 && $reference <= 1)
                    <line x1="5" x2="95" y1="{{32-27*$reference}}" y2="{{32-27*$reference}}" stroke="#526359" stroke-dasharray="3 3" vector-effect="non-scaling-stroke"/>
                @endif
                @foreach ($segments as $s)
                    @php $points = implode(' ', array_map(fn($p)=>implode(',',$p),$s)); @endphp
                    @if(count($s)>1)
                        <polygon points="{{ $s[0][0] }},32 {{ $points }} {{ $s[count($s)-1][0] }},32" fill="url(#{{ $gradientId }})"/>
                        <polyline points="{{ $points }}" fill="none" stroke="#23704b" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
                    @endif
                @endforeach
                @foreach ($dots as [$x,$y,$i])
                    <circle cx="{{ $x }}" cy="{{ $y }}" r=".8" fill="#23704b"><title>{{ $series[$i]['label'] }}: {{ $values[$i] }}</title></circle>
                @endforeach
            </svg>
        </div>
        <div class="mt-2 grid gap-1 text-center" style="grid-template-columns:repeat({{ count($series) }},minmax(0,1fr))">
            @foreach ($series as $i=>$p)
                <div class="min-w-0"><span class="block truncate text-[10px] text-telemetry-slate">{{ $p['label'] }}</span><span class="block text-xs font-semibold tabular-nums">{{ $values[$i] ?? '—' }}</span></div>
            @endforeach
        </div>
    @else
        <p class="py-8 text-center text-sm text-telemetry-slate">Belum ada data untuk digambarkan.</p>
    @endif
    @if ($caption)<p class="mt-3 text-xs text-telemetry-slate">{{ $caption }}</p>@endif
</div>
