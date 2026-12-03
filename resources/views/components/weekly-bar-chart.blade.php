@props(['series'])
@php
    $maxKm = max(1, ceil(collect($series)->max('distance_meters') / 1000));
@endphp
<div class="min-w-0" aria-label="Jarak aktivitas tercatat per hari">
    <div class="flex gap-2">
        <div class="flex h-32 shrink-0 flex-col justify-between text-[10px] tabular-nums text-telemetry-slate" aria-hidden="true">
            <span>{{ $maxKm }} km</span><span>{{ $maxKm / 2 }}</span><span>0</span>
        </div>
        <div class="relative grid min-w-0 flex-1 gap-2" style="grid-template-columns: repeat({{ max(1,count($series)) }},minmax(0,1fr))">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-32 border-y border-telemetry-line" aria-hidden="true"><div class="absolute inset-x-0 top-1/2 border-t border-dashed border-telemetry-line"></div></div>
            @foreach ($series as $day)
                @php
                    $km = $day['distance_meters'] / 1000;
                    $height = max(0,min(100,$km/$maxKm*100));
                @endphp
                <div class="group relative min-w-0 text-center" tabindex="0" aria-label="{{ $day['label'] }}: {{ $day['count'] ? number_format($km,1).' km' : 'tidak ada aktivitas tercatat' }}">
                    <div class="flex h-32 items-end justify-center">
                        @if ($day['count'] > 0)
                            <div class="w-full max-w-9 rounded-t-lg bg-gradient-to-t from-[#23704b] to-[#b7e52d] motion-safe:transition-all" style="height:{{ $height }}%"></div>
                        @endif
                    </div>
                    <span class="mt-2 block truncate text-xs text-telemetry-slate">{{ $day['label'] }}</span>
                    <span class="block text-[10px] font-semibold tabular-nums text-telemetry-ink">{{ $day['count'] ? number_format($km,1) : '—' }}</span>
                </div>
            @endforeach
        </div>
    </div>
    <p class="mt-3 text-xs text-telemetry-slate">— tidak ada aktivitas tercatat; bukan konfirmasi hari istirahat.</p>
</div>
