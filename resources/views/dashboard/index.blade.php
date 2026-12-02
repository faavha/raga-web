@php
    $user = auth()->user();
    $firstName = explode(' ', $user->name)[0];
    $hour = (int) now()->format('G');
    $greeting = match (true) {
        $hour < 11 => 'Selamat Pagi',
        $hour < 15 => 'Selamat Siang',
        $hour < 18 => 'Selamat Sore',
        default => 'Selamat Malam',
    };

    // Kondisi fisiologis hari ini: readiness adalah skor gabungan yang sudah
    // dihitung engine RAGA (bukan angka Garmin).
    $readiness = $scores['readiness'];
    [$stateLabel, $stateTone] = match (true) {
        $readiness === null => ['BELUM ADA DATA', 'text-telemetry-slate'],
        $readiness >= 75 => ['KUAT', 'text-telemetry-emerald-deep'],
        $readiness >= 50 => ['CUKUP', 'text-telemetry-amber'],
        default => ['PEMULIHAN', 'text-telemetry-ember-deep'],
    };

    $loadRisk = $scores['load_risk'];
    [$loadLabel, $loadChip] = match ($loadRisk) {
        'undertraining' => ['Undertraining', 'neutral'],
        'optimal' => ['Optimal', 'recovery'],
        'caution' => ['Waspada', 'neutral'],
        'high_risk' => ['Beban Tinggi', 'strain'],
        default => ['Belum ada data', 'neutral'],
    };

    // Grafik puncak: Relative Effort harian; kalau belum ada HR sama sekali,
    // jatuh ke jarak harian supaya kartunya tidak kosong.
    $effortTotal = array_sum(array_column($peaks, 'relative_effort'));
    $useEffort = $effortTotal > 0;
    $peaksSeries = collect($peaks)->map(fn (array $day): array => [
        'label' => $day['label'],
        'value' => $useEffort ? $day['relative_effort'] : round($day['distance_meters'] / 1000, 1),
    ])->all();
    $peaksUnit = $useEffort ? 'Relative Effort' : 'km';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="mx-auto max-w-5xl">
            <p class="text-xs font-semibold text-emerald-800">{{ now()->translatedFormat('l, d F Y') }}</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-telemetry-ink">{{ $greeting }}, {{ $firstName }}</h1>
            <p class="mt-1 text-sm text-telemetry-slate">Kenali tubuhmu. Latihan lebih cerdas.</p>
        </div>
    </x-slot>

    <div class="py-4 sm:py-6 pb-16">
        <div class="mx-auto max-w-5xl space-y-4 px-4 sm:px-6 lg:px-8">
            <section class="rounded-3xl border border-emerald-100 bg-[#f1f6e8] p-5">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-bold text-emerald-950">Kondisi hari ini</h2>
                    <a href="{{ route('settings') }}" class="inline-flex min-h-11 items-center text-xs font-semibold text-emerald-900">Garmin &amp; sinkronisasi</a>
                </div>
                <p class="text-xs text-telemetry-slate">Sinkronisasi terakhir: {{ $garmin?->last_synced_at?->diffForHumans() ?? 'belum tercatat' }}</p>
                <p class="mt-4 text-lg font-semibold text-emerald-950">Tinjau pemulihan sebelum menentukan intensitas</p>
                <p class="mt-2 text-sm leading-relaxed text-telemetry-slate">Perhatikan kualitas tidur, energi dan rasa lelah. Data Garmin membantu evaluasi, tetapi belum cukup untuk memastikan kesiapan latihan secara otomatis.</p>
                <a href="{{ route('recovery') }}" class="mt-3 inline-flex min-h-11 items-center font-semibold text-sm text-emerald-900">Lihat detail pemulihan →</a>
            </section>
            @php
                $check = app(\App\Services\Health\DailyCheckInService::class)->forDate($user, today());
                $screen = (new \App\Services\Health\MedicalSafetyScreen)->assess($check?->safety_answers ?? []);
            @endphp
            <section class="rounded-3xl border border-telemetry-line bg-white p-5">
                <h2 class="text-lg font-bold">Check-in hari ini</h2>
                @if ($screen['status'] === 'urgent_assessment')
                    <p role="alert" class="mt-2 font-semibold text-red-800">Hentikan latihan dan cari pertolongan medis segera.</p>
                @elseif ($screen['status'] === 'clinical_review')
                    <p class="mt-2 font-semibold text-red-800">Tunda latihan dan konsultasikan keluhan dengan tenaga kesehatan.</p>
                @elseif ($screen['status'] === 'no_reported_flags')
                    <p class="mt-2 text-sm">Tidak ada tanda bahaya yang dilaporkan. Ini bukan izin medis untuk berolahraga.</p>
                @else
                    <p class="mt-2 text-sm">Screening belum lengkap.</p>
                @endif
                @if (session('status')) <p class="mt-2 text-sm">{{ session('status') }}</p> @endif
                @if ($errors->any()) <p role="alert" class="text-red-800">{{ $errors->first() }}</p> @endif
                <details class="mt-3" @if (!$check || $errors->any()) open @endif>
                    <summary class="cursor-pointer py-2 font-semibold">Isi atau perbarui check-in</summary>
                    <form method="POST" action="{{ route('training.check-in') }}" class="space-y-3">
                        @csrf
                        @foreach (['sleep_quality'=>'Kualitas tidur (5 = baik)','energy'=>'Energi (5 = tinggi)','soreness'=>'Nyeri otot (5 = berat)','mood'=>'Suasana hati (5 = baik)','motivation'=>'Motivasi (5 = tinggi)'] as $key => $label)
                            <label class="block text-sm">{{ $label }}
                                <select required name="{{ $key }}" class="block w-full rounded-xl">
                                    <option value="">Pilih</option>
                                    @for ($i=1;$i<=5;$i++)
                                        <option value="{{ $i }}" @selected((string) old($key, $check?->$key) === (string) $i)>{{ $i }}</option>
                                    @endfor
                                </select>
                            </label>
                        @endforeach
                        <p class="font-semibold">Apakah kamu mengalami gejala berikut?</p>
                        @foreach (['chest_pain_now'=>'Nyeri dada saat ini','severe_breathlessness_now'=>'Sesak napas berat saat ini','fainting_during_exercise'=>'Pingsan saat berolahraga','new_neurological_symptoms'=>'Gejala saraf baru (misalnya kelemahan mendadak atau sulit bicara)','fever'=>'Demam','acute_illness'=>'Sedang sakit akut','new_exertional_chest_pain'=>'Nyeri dada baru saat beraktivitas','unexplained_dizziness'=>'Pusing tanpa sebab jelas','injury_limiting_movement'=>'Cedera yang membatasi gerakan'] as $key => $label)
                            <fieldset class="border-b border-telemetry-line pb-2">
                                <legend class="text-sm">{{ $label }}</legend>
                                @foreach ([1=>'Ya',0=>'Tidak'] as $value=>$answer)
                                    <label class="mr-4 inline-flex min-h-11 items-center gap-2 text-sm"><input required type="radio" name="safety_answers[{{ $key }}]" value="{{ $value }}" @checked((string) old('safety_answers.'.$key, isset($check?->safety_answers[$key]) ? (int) $check->safety_answers[$key] : '') === (string) $value)>{{ $answer }}</label>
                                @endforeach
                            </fieldset>
                        @endforeach
                        <label class="block text-sm">Keluhan lain (opsional)<textarea name="symptoms" maxlength="1000" class="block w-full rounded-xl">{{ old('symptoms', $check?->symptoms) }}</textarea></label>
                        <button class="min-h-12 w-full rounded-xl bg-emerald-900 text-white font-semibold">Simpan check-in</button>
                    </form>
                </details>
            </section>
            <section class="rounded-3xl border border-telemetry-line bg-white p-5">
                <h2 class="text-lg font-bold text-telemetry-ink">Latihan hari ini</h2>
                <p class="mt-2 text-sm leading-relaxed text-telemetry-slate">Lihat jadwal latihanmu. Jika merasa sakit atau sangat lelah, jangan memaksakan sesi berat.</p>
                <a href="{{ route('training') }}" class="mt-4 flex min-h-12 items-center justify-center rounded-2xl bg-emerald-900 px-4 font-semibold text-white">Buka program</a>
                <a href="{{ route('ai') }}" class="mt-2 flex min-h-11 items-center justify-center text-sm font-semibold text-emerald-900">Diskusi dengan Coach</a>
            </section>
            <details class="rounded-2xl border border-telemetry-line bg-white p-4">
                <summary class="min-h-11 cursor-pointer py-3 font-semibold text-telemetry-ink">Detail data, grafik dan riwayat</summary>
                <div class="mt-3 space-y-4">

            {{-- 1. BEBAN MINGGU INI + PUNCAK 7 HARI --}}
            <section class="grid gap-3 sm:gap-4 lg:grid-cols-5">
                <x-card class="lg:col-span-3">
                    <x-section-heading title="Minggu Ini // Beban Aerobik" hint="Senin – Hari Ini" />

                    @if ($week['activity_count'] > 0)
                        <p class="telemetry-value text-6xl leading-none">
                            {{ number_format($week['total_distance_meters'] / 1000, 1) }}<span class="ml-2 text-base font-bold uppercase tracking-[0.08em] text-telemetry-slate">km</span>
                        </p>

                        @php $weekMinutes = intdiv($week['total_duration_seconds'], 60); @endphp
                        <div class="mt-4 grid grid-cols-3 gap-4 border-t sm:mt-6 border-telemetry-line pt-4">
                            <div>
                                <p class="telemetry-label">Aktivitas</p>
                                <p class="mt-1 telemetry-value text-2xl">{{ $week['activity_count'] }}</p>
                            </div>
                            <div>
                                <p class="telemetry-label">Durasi</p>
                                <p class="mt-1 telemetry-value text-2xl">{{ intdiv($weekMinutes, 60) }}<span class="text-sm">h</span> {{ $weekMinutes % 60 }}<span class="text-sm">m</span></p>
                            </div>
                            <div>
                                <p class="telemetry-label">Elevasi</p>
                                <p class="mt-1 telemetry-value text-2xl">{{ number_format($week['total_elevation_meters']) }}<span class="text-sm">m</span></p>
                            </div>
                        </div>

                        <div class="mt-4 sm:mt-5">
                            <x-weekly-bar-chart :series="$week['daily_series']" />
                        </div>
                    @else
                        <p class="mt-4 text-sm text-telemetry-slate">Belum ada aktivitas minggu ini.</p>
                    @endif
                </x-card>

                <x-card class="lg:col-span-2">
                    <x-section-heading title="7 Hari Terakhir // Puncak Beban" :hint="mb_strtoupper($peaksUnit)" />
                    <x-telemetry-peaks-chart
                        :series="$peaksSeries"
                        :caption="$useEffort
                            ? 'Relative Effort harian — dihitung RAGA dari zona HR kamu sendiri.'
                            : 'Jarak harian (km) — belum ada aktivitas dengan HR per-detik untuk menghitung Relative Effort.'"
                    />
                </x-card>
            </section>

            {{-- 2. KONDISI FISIOLOGIS --}}
            <x-card>
                <x-section-heading title="Pemulihan dan beban latihan" />
                <p class="text-sm text-telemetry-slate">Skor eksperimental tersedia di modul Recovery. Jangan gunakan skor saja untuk menentukan intensitas latihan.</p>
                <a href="{{ route('recovery') }}" class="mt-3 inline-flex min-h-11 items-center font-semibold text-emerald-900">Buka Recovery →</a>
            </x-card>

            {{-- 3. ATHLETE COGNITIVE ENGINE // INSIGHTS --}}
            <section>
                <x-section-heading title="Athlete Cognitive Engine" hint="Berbasis Data Kamu" />

                @if (count($insights) > 0)
                    <div class="grid gap-3 md:grid-cols-2 sm:gap-4">
                        @foreach ($insights as $index => $insight)
                            <x-card>
                                <div class="flex items-start justify-between gap-3">
                                    <p class="telemetry-label">Insight {{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</p>
                                    <x-chip variant="neutral">Data</x-chip>
                                </div>
                                <p class="mt-3 text-sm leading-relaxed text-telemetry-ink">{{ $insight }}</p>
                                <a href="{{ route('training') }}" class="mt-4 inline-flex items-center gap-1 min-h-11 sm:min-h-0 font-display text-[11px] font-bold uppercase tracking-[0.08em] text-telemetry-ember-deep hover:underline">
                                    Buka Training →
                                </a>
                            </x-card>
                        @endforeach
                    </div>
                @else
                    <x-card class="py-8 text-center">
                        <p class="text-telemetry-slate">Belum cukup data untuk insight yang bermakna. Terus sync Garmin kamu tiap hari.</p>
                    </x-card>
                @endif
            </section>

            {{-- 4. SESI KRONOLOGIS --}}
            <section>
                <x-section-heading title="Sesi Kronologis" :hint="$recentSessions->count() > 0 ? 'Terbaru lebih dulu' : null" />

                @if ($recentSessions->isNotEmpty())
                    @php
                        $latest = $recentSessions->first();
                        $latestMinutes = intdiv($latest->durationSeconds(), 60);
                        $latestPace = $latest->average_pace_seconds_per_km;
                        $latestIcon = match (true) {
                            str_contains((string) $latest->type, 'run') || $latest->type === 'walking' => '🏃',
                            str_contains((string) $latest->type, 'bik') || str_contains((string) $latest->type, 'cycl') => '🚴',
                            str_contains((string) $latest->type, 'swim') => '🏊',
                            str_contains((string) $latest->type, 'strength') => '🏋️',
                            default => '💪',
                        };
                    @endphp

                    <x-card>
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-11 w-11 items-center justify-center border border-telemetry-line bg-telemetry-well text-xl">{{ $latestIcon }}</span>
                                <div>
                                    <p class="telemetry-label">{{ $latest->start_date->isToday() ? 'Hari ini' : $latest->start_date->translatedFormat('D, d M') }} // {{ $latest->start_date->format('H:i') }}</p>
                                    <h3 class="telemetry-value text-xl">{{ $latest->name ?: ucwords(str_replace('_', ' ', (string) $latest->type)) }}</h3>
                                </div>
                            </div>
                            <a href="{{ route('activities.show', $latest) }}" class="inline-flex items-center min-h-11 sm:min-h-0 font-display text-[11px] font-bold uppercase tracking-[0.08em] text-telemetry-ember-deep hover:underline">
                                Lihat aktivitas →
                            </a>
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-4 border-t sm:mt-5 border-telemetry-line pt-4 sm:grid-cols-3 lg:grid-cols-5">
                            <div>
                                <p class="telemetry-label">Jarak</p>
                                <p class="mt-1 telemetry-value text-xl">{{ $latest->distance_meters ? number_format($latest->distance_meters / 1000, 2).' km' : '--' }}</p>
                            </div>
                            <div>
                                <p class="telemetry-label">Durasi</p>
                                <p class="mt-1 telemetry-value text-xl">{{ intdiv($latestMinutes, 60) }}h {{ $latestMinutes % 60 }}m</p>
                            </div>
                            <div>
                                <p class="telemetry-label">Pace</p>
                                <p class="mt-1 telemetry-value text-xl">{{ $latestPace ? sprintf('%d:%02d /km', intdiv((int) $latestPace, 60), (int) $latestPace % 60) : '--' }}</p>
                            </div>
                            <div>
                                <p class="telemetry-label">Elevasi</p>
                                <p class="mt-1 telemetry-value text-xl">{{ $latest->elevation_gain_meters ? round($latest->elevation_gain_meters).' m' : '--' }}</p>
                            </div>
                            <div>
                                <p class="telemetry-label">Relative Effort</p>
                                <p class="mt-1 telemetry-value text-xl">{{ $latest->relative_effort ?? '--' }}</p>
                            </div>
                        </div>
                    </x-card>

                    @if ($recentSessions->count() > 1)
                        <div class="mt-3 grid gap-4 md:grid-cols-2 sm:mt-4">
                            @foreach ($recentSessions->slice(1) as $session)
                                @php $sessionMinutes = intdiv($session->durationSeconds(), 60); @endphp
                                <x-card class="!p-4">
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="telemetry-label">{{ $session->start_date->translatedFormat('D, d M') }}</p>
                                            <p class="mt-1 truncate text-sm font-bold text-telemetry-ink">{{ $session->name ?: ucwords(str_replace('_', ' ', (string) $session->type)) }}</p>
                                        </div>
                                        <x-chip variant="neutral">{{ $session->type }}</x-chip>
                                    </div>
                                    <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 border-t border-telemetry-line pt-3">
                                        <span class="telemetry-value text-sm">{{ $session->distance_meters ? number_format($session->distance_meters / 1000, 2).' km' : '--' }}</span>
                                        <span class="telemetry-value text-sm">{{ intdiv($sessionMinutes, 60) }}h {{ $sessionMinutes % 60 }}m</span>
                                        <span class="telemetry-value text-sm">RE {{ $session->relative_effort ?? '--' }}</span>
                                    </div>
                                </x-card>
                            @endforeach
                        </div>
                    @endif
                @else
                    <x-card>
                        <p class="text-telemetry-slate">Belum ada aktivitas tercatat.</p>
                    </x-card>
                @endif
            </section>

            {{-- 5. GOALS --}}
            @if (count($goals) > 0)
                <section>
                    <div class="mb-3 flex items-end justify-between gap-4">
                        <h3 class="telemetry-label-lg text-telemetry-ink">Goals Aktif</h3>
                        <a href="{{ route('goals.index') }}" class="inline-flex items-center min-h-11 sm:min-h-0 font-display text-[11px] font-bold uppercase tracking-[0.08em] text-telemetry-ember-deep hover:underline">Kelola →</a>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-3">
                        @foreach ($goals as $g)
                            @php
                                $p = $g['progress'];
                                $reached = $p['percent'] !== null && $p['percent'] >= 100;
                            @endphp
                            <x-card class="!p-4">
                                <div class="flex items-center justify-between">
                                    <p class="telemetry-label">{{ $p['label'] }}</p>
                                    <p class="telemetry-value text-sm">{{ $p['percent'] !== null ? $p['percent'].'%' : '--' }}</p>
                                </div>
                                <p class="mt-2 text-sm text-telemetry-slate">
                                    @if ($p['current'] !== null)
                                        <span class="font-bold text-telemetry-ink">{{ $p['current_text'] }}</span> / {{ $p['target_text'] }}
                                    @else
                                        {{ $p['target_text'] }}
                                    @endif
                                </p>
                                @if ($p['percent'] !== null)
                                    <div class="mt-2 h-1 w-full bg-telemetry-well">
                                        <div class="h-full {{ $reached ? 'bg-telemetry-emerald' : 'bg-telemetry-ink' }}" style="width: {{ min(100, $p['percent']) }}%"></div>
                                    </div>
                                @endif
                            </x-card>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- 6. BIOMETRIK HARI INI --}}
            <section>
                <x-section-heading title="Hari Ini // Biometrik" hint="Sumber: Garmin Connect" />
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    <x-metric-tile label="Steps" :value="$today['steps'] !== null ? number_format((int) $today['steps']) : null" />
                    <x-metric-tile label="Resting HR" :value="$today['resting_heart_rate'] !== null ? round($today['resting_heart_rate']) : null" unit="bpm" />
                    <x-metric-tile label="Body Battery" :value="($today['body_battery']['charged'] !== null || $today['body_battery']['drained'] !== null) ? '+'.round($today['body_battery']['charged'] ?? 0).'/−'.round($today['body_battery']['drained'] ?? 0) : null" />
                    <x-metric-tile label="Stress" :value="$today['stress'] !== null ? round($today['stress']) : null" />
                    <x-metric-tile label="Training Load" :value="round($today['training_load'])" />
                    <x-metric-tile label="Active Calories" :value="$today['active_calories'] !== null ? number_format(round($today['active_calories'])) : null" unit="kcal" />
                </div>
            </section>

            {{-- 7. HEALTH TREND --}}
            <section>
                <x-section-heading title="Tren Kesehatan" hint="7 / 30 / 90 Hari" />
                <x-card>
                    <x-health-trend-chart :series="$trendSeries" />
                </x-card>
            </section>

            {{-- 8. REKOMENDASI AI --}}
            @if (count($recommendations) > 0)
                <section>
                    <x-section-heading title="Rekomendasi AI" hint="Belum Dibaca" />
                    <div class="space-y-3">
                        @foreach ($recommendations as $recommendation)
                            <x-card class="!p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="telemetry-label text-telemetry-ember-deep">{{ $recommendation->category }}</p>
                                        <p class="mt-1 text-sm font-bold text-telemetry-ink">{{ $recommendation->title }}</p>
                                        <p class="mt-1 text-sm text-telemetry-slate">{{ $recommendation->message }}</p>
                                    </div>
                                    <span class="shrink-0 telemetry-label">{{ $recommendation->date->translatedFormat('d M') }}</span>
                                </div>
                            </x-card>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- 9. AKSI CEPAT --}}
            <div class="flex gap-3">
                <a href="{{ route('health') }}" class="flex-1 inline-flex items-center justify-center min-h-11 sm:min-h-0 border border-telemetry-line bg-white px-5 py-2.5 text-center font-display text-[11px] font-bold uppercase tracking-[0.08em] text-telemetry-ink transition-colors hover:bg-telemetry-well">
                    Lihat Data Kesehatan →
                </a>
                <a href="{{ route('training') }}" class="flex-1 inline-flex items-center justify-center min-h-11 sm:min-h-0 border border-telemetry-line bg-white px-5 py-2.5 text-center font-display text-[11px] font-bold uppercase tracking-[0.08em] text-telemetry-ink transition-colors hover:bg-telemetry-well">
                    Lihat Training →
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
