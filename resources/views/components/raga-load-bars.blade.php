@props(['series'])
@php $max = max(1, ceil(collect($series)->max('value') ?? 0)); @endphp
<div class="raga-load-chart" aria-label="Beban latihan tercatat per hari">
    @if (collect($series)->every(fn ($day) => $day['value'] === null))
        <p class="py-8 text-center text-sm text-telemetry-slate">Belum ada beban latihan tercatat.</p>
    @else
        <div class="raga-columns">
            @foreach ($series as $day)
                <div>
                    <div class="raga-column-track">
                        @if ($day['value'] !== null)
                            <span style="height: {{ max(0, $day['value']) / $max * 100 }}%"></span>
                        @endif
                    </div>
                    <small>{{ $day['label'] }}</small><strong>{{ $day['value'] ?? '—' }}</strong>
                </div>
            @endforeach
        </div>
        <p class="mt-2 text-xs text-telemetry-slate">— berarti tidak ada beban tercatat.</p>
    @endif
</div>
