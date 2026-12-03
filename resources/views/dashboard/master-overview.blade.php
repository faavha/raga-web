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
@php
    $daysFor = fn ($count) => collect(range($count - 1, 0))->map(fn ($offset) => today()->subDays($offset));
    $loadDates = $daysFor(7);
    $loadRows = $user->workouts()->whereBetween('start_date', [$loadDates->first(), today()->endOfDay()])
        ->whereNotNull('training_load')->get(['start_date', 'training_load'])->groupBy(fn ($row) => $row->start_date->toDateString());
    $loadSeries = $loadDates->map(function ($date) use ($loadRows) {
        $rows = $loadRows->get($date->toDateString(), collect());
        return ['label' => $date->locale('id')->translatedFormat('D'), 'value' => $rows->isEmpty() ? null : round($rows->sum('training_load'), 1)];
    })->all();
    $recoveryDates = $daysFor(14);
    $recoveryRows = $user->recoveryScores()->whereBetween('date', [$recoveryDates->first()->toDateString(), today()->toDateString()])
        ->get(['date', 'interpretable_score'])->keyBy(fn ($row) => $row->date->toDateString());
    $recoverySeries = $recoveryDates->map(fn ($date) => [
        'label' => $date->format('d/m'),
        'value' => $recoveryRows->get($date->toDateString())?->interpretable_score,
    ])->all();
    $metricIcons = ['pulse', 'heart', 'sleep', 'battery'];
@endphp
<section class="raga-overview" aria-label="Ringkasan hari ini">
    <article class="raga-panel raga-readiness">
        <h2>Kondisi hari ini</h2>
        <x-raga-gauge :score="$score" label="Readiness" />
        <div class="raga-readiness-copy">
            <p class="raga-pill">{{ $score === null ? 'Data belum cukup' : 'Skor eksperimental' }}</p>
            <p>Gunakan bersama check-in dan kondisi tubuh.</p>
            <a href="{{ route('recovery') }}">Detail pemulihan →</a>
        </div>
    </article>
    <article class="raga-panel raga-metrics">
        <h2>Kondisi Utama</h2>
        <dl>
            @foreach ($metrics as [$label, $value, $unit])
                <div>
                    <x-raga-icon :name="$metricIcons[$loop->index]" />
                    <dt>{{ $label }}</dt>
                    <dd>{{ $value ?? '—' }} @if ($value !== null && $unit !== '')<small>{{ $unit }}</small>@endif</dd>
                </div>
            @endforeach
        </dl>
    </article>
    <article class="raga-panel raga-race">
        <h2>Target Race</h2>
        @if ($race)
            <a class="raga-race-banner" href="{{ route('training') }}#target-race">
                <span><strong>{{ $race->name }}</strong><small>{{ number_format($race->distance_km, 1) }} km · {{ $race->race_date->locale('id')->translatedFormat('d M Y') }}</small></span>
                <span class="raga-pill">{{ $days > 0 ? $days.' hari lagi' : ($days === 0 ? 'Hari race' : 'Tanggal race telah lewat') }}</span>
            </a>
        @else
            <p class="mt-3 text-sm text-telemetry-slate">Belum ada target race.</p>
        @endif
        <a class="raga-detail-link" href="{{ route('training') }}#target-race">Lihat Program &amp; Race →</a>
    </article>
    <article class="raga-panel raga-advice">
        <h2>Arahan Latihan Hari Ini</h2>
        <div>
            <span class="raga-icon-tile"><x-raga-icon name="run" /></span>
            <p><strong>Tinjau pemulihan</strong><small>Lengkapi check-in sebelum menentukan intensitas latihan.</small></p>
            <a href="#check-in-hari-ini">Lihat detail</a>
        </div>
    </article>
    <article class="raga-panel raga-load">
        <h2>Training Load (7 Hari)</h2>
        <x-raga-load-bars :series="$loadSeries" />
    </article>
    <article class="raga-panel raga-recovery">
        <h2>Recovery Trend (14 Hari)</h2>
        <x-telemetry-peaks-chart :series="$recoverySeries" caption="Skor pemulihan yang dapat diinterpretasikan. — berarti data belum tersedia." />
    </article>
</section>
