<x-card>
    <div class="mb-4 flex items-center justify-between">
        <a href="{{ route('training.calendar', ['month' => $calendar['prev_month']]) }}" class="telemetry-label inline-flex items-center min-h-11 sm:min-h-0 transition-colors hover:text-telemetry-ink">← Prev</a>
        <p class="telemetry-value text-sm">{{ $calendar['month_label'] }}</p>
        <a href="{{ route('training.calendar', ['month' => $calendar['next_month']]) }}" class="telemetry-label inline-flex items-center min-h-11 sm:min-h-0 transition-colors hover:text-telemetry-ink">Next →</a>
    </div>

    <div class="mb-1 grid grid-cols-7 gap-1 text-center">
        @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $d)
            <div class="telemetry-label">{{ $d }}</div>
        @endforeach
    </div>

    <div class="grid grid-cols-7 gap-1">
        @foreach ($calendar['days'] as $day)
            @php
                $hasActual = count($day['workouts']) > 0;
                $hasPlanned = count($day['planned_workouts']) > 0;
                $href = $hasActual
                    ? route('activities', ['from' => $day['date'], 'to' => $day['date']])
                    : ($hasPlanned ? (($linkPlannedDays ?? true) ? '' : route('training.calendar')).'#plan-'.$day['date'] : null);
            @endphp
            <a
                @if ($href) href="{{ $href }}" @endif
                @if ($day['is_today']) aria-current="date" @endif
                class="relative min-h-10 sm:min-h-12 rounded border border-transparent flex flex-col items-center justify-center gap-0.5 text-xs transition hover:border-telemetry-line-strong hover:bg-telemetry-well
                    {{ $day['is_today'] ? 'border-emerald-700 ring-1 ring-emerald-700' : '' }}
                    {{ $day['in_month'] && $hasActual ? 'bg-[rgba(0,184,101,0.08)]' : ($day['in_month'] && $day['is_rest_day'] ? 'bg-telemetry-well' : '') }}"
            >
                <span class="telemetry-value {{ $day['in_month'] ? 'text-telemetry-ink' : 'text-telemetry-slate/40' }}">{{ $day['day'] }}</span>
                @if ($hasActual)
                    <span class="text-[10px] leading-none">{{ $day['workouts'][0]['icon'] }}</span>
                @elseif ($hasPlanned)
                    <span class="text-[10px] leading-none opacity-50">{{ $day['planned_workouts'][0]['icon'] }}</span>
                @endif
                @if ($hasPlanned)
                    <span class="absolute top-1 right-1 h-1.5 w-1.5 rounded-full bg-telemetry-emerald" title="Ada rencana latihan"></span>
                @endif
            </a>
        @endforeach
    </div>
</x-card>
