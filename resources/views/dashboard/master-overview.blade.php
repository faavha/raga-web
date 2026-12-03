@php
    $score = $user->readinessScores()->whereDate('date', today())->first()?->interpretable_score;
    $score = is_numeric($score) && $score >= 0 && $score <= 100 ? (int) $score : null;
    $race = \App\Models\RaceTarget::where('user_id', $user->id)->first();
    $days = $race ? (int) today()->diffInDays($race->race_date, false) : null;
    $vitals = $user->vitalMeasurements()->where('source', 'garmin')->whereDate('date', today())
        ->whereIn('type', ['hrv_overnight_avg','resting_heart_rate','body_battery_charged','body_battery_drained'])->get()->groupBy('type');
    $validVital = function ($type) use ($vitals) {
        $rows = $vitals->get($type, collect());
        $value = $rows->count() === 1 ? $rows->first()->value : null;
        return is_numeric($value) && is_finite((float) $value) && $value >= 0 ? round($value) : null;
    };
    $sleepRows = $user->sleepSessions()->whereDate('wake_time', today())->get()->filter(fn ($s) => $s->totalDurationMinutes() > 0 && $s->totalDurationMinutes() <= 1440);
    $minutes = $sleepRows->count() === 1 ? (int) $sleepRows->first()->totalDurationMinutes() : null;
    $charged = $validVital('body_battery_charged');
    $drained = $validVital('body_battery_drained');
    $metrics = [
        ['HRV', $validVital('hrv_overnight_avg'), 'ms'],
        ['RHR', $validVital('resting_heart_rate'), 'bpm'],
        ['Tidur', $minutes === null ? null : intdiv($minutes,60).'j '.($minutes%60).'m', ''],
        ['Body Battery (net)', $charged !== null && $drained !== null ? $charged-$drained : null, 'pts'],
    ];
@endphp
<section aria-label="Kondisi hari ini" class="grid gap-4 lg:grid-cols-2">
    <div class="relative isolate overflow-hidden rounded-3xl bg-[#123b2b] p-5 text-white shadow-sm sm:p-6">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 bg-gradient-to-br from-[#426c59] via-[#123b2b] to-[#0b251b]"></div>
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-base font-bold">Kondisi hari ini</h2>
            <a href="{{ route('settings') }}" class="inline-flex min-h-11 items-center text-xs text-white underline">Sinkronisasi</a>
        </div>
        <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)] items-center gap-3">
            <div class="relative mx-auto aspect-square w-full max-w-[164px]">
                <svg viewBox="0 0 120 120" class="h-full w-full" aria-hidden="true">
                    <defs><linearGradient id="raga-readiness-gradient" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#25834a"/><stop offset="1" stop-color="#b7e52d"/></linearGradient></defs>
                    <circle cx="60" cy="60" r="51" fill="none" stroke="#ffffff" stroke-opacity=".2" stroke-width="10"/>
                    @if ($score !== null)
                        <circle cx="60" cy="60" r="51" fill="none" stroke="url(#raga-readiness-gradient)" stroke-width="10" stroke-linecap="round" pathLength="100" stroke-dasharray="{{ $score }} 100" transform="rotate(-90 60 60)"/>
                    @endif
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <span class="text-xs">Readiness</span>
                    <span class="text-4xl font-bold tabular-nums">{{ $score ?? '—' }}</span>
                    <span class="text-xs">/100</span>
                </div>
            </div>
            <dl class="space-y-3">
                @foreach ($metrics as [$label,$value,$unit])
                    <div class="flex flex-wrap items-baseline justify-between gap-x-2">
                        <dt class="text-xs text-emerald-100">{{ $label }}</dt>
                        <dd class="text-sm font-bold tabular-nums">{{ $value ?? '—' }} @if ($value !== null)<span class="text-[11px] font-normal">{{ $unit }}</span>@endif</dd>
                    </div>
                @endforeach
            </dl>
        </div>
        <p class="mt-3 text-xs text-emerald-100">Skor eksperimental, bukan izin medis. — berarti data belum tersedia.</p>
        <a href="{{ route('recovery') }}" class="mt-2 inline-flex min-h-11 items-center text-sm font-semibold text-[#d5f28a]">Detail pemulihan →</a>
        <p class="text-xs text-emerald-100">Sinkronisasi: {{ $garmin?->last_synced_at?->diffForHumans() ?? 'belum tercatat' }}</p>
    </div>
    <div class="flex min-w-0 flex-col gap-4">
        <article class="rounded-3xl border border-telemetry-line bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-telemetry-ink">Target Race</h2>
            @if ($race)
                <div class="relative isolate mt-3 overflow-hidden rounded-2xl bg-[#123b2b] p-4 text-white">
                    <img src="{{ asset('images/raga-mountain-dawn.webp') }}" alt="" width="960" height="540"
                        class="pointer-events-none absolute inset-0 -z-20 h-full w-full object-cover object-[center_40%] opacity-40">
                    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 bg-gradient-to-r from-[#0b251b] to-transparent"></div>
                    <p class="text-lg font-bold break-words">{{ $race->name }}</p>
                    <p class="mt-1 text-sm">{{ number_format($race->distance_km,1) }} km · {{ $race->race_date->translatedFormat('d M Y') }}</p>
                    <span class="mt-3 inline-block rounded-full bg-[#b7e52d] px-3 py-1 text-xs font-bold text-[#10271e]">{{ $days > 0 ? $days.' hari lagi' : ($days === 0 ? 'Hari race' : 'Tanggal race telah lewat') }}</span>
                </div>
            @else
                <p class="mt-3 text-sm text-telemetry-slate">Belum ada target race.</p>
            @endif
            <a href="{{ route('training') }}" class="mt-2 inline-flex min-h-11 items-center text-sm font-semibold text-emerald-900">Lihat Program &amp; Race →</a>
        </article>
        <article class="rounded-3xl border border-telemetry-line bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold">Arahan hari ini</h2>
            <p class="mt-2 text-lg font-bold text-telemetry-ink">Tinjau pemulihan</p>
            <p class="mt-1 text-sm text-telemetry-slate">Lengkapi check-in sebelum menentukan intensitas latihan.</p>
        </article>
    </div>
</section>
