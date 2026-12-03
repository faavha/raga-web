<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="telemetry-value text-2xl sm:text-3xl lg:text-5xl">Program &amp; Race</h1>
            <p class="mt-1 text-sm font-medium text-telemetry-slate">Target, jadwal, dan arah latihanmu.</p>
        </div>
    </x-slot>

    <div class="py-4 sm:py-6 pb-16">
        <div class="px-4 sm:px-6 lg:px-8 space-y-3 sm:space-y-6">

            @php
                $calendar = app(\App\Services\Training\TrainingCalendarService::class)->forMonth(auth()->user(), today());
            @endphp
            <nav class="raga-segments" aria-label="Program dan race">
                <a href="#kalender" >Kalender</a>
                <a href="#program-latihan">Program</a>
                <a href="#target-race">Race</a>
            </nav>
            <div id="kalender" class="scroll-mt-24">
                @include('training.calendar-grid', ['linkPlannedDays' => false])
            </div>

            @php $race = \App\Models\RaceTarget::where('user_id', auth()->id())->first(); @endphp
            <x-card id="target-race" class="scroll-mt-24">
                <p class="telemetry-label">Target race utama</p>
                @if ($race)
                    <h2 class="mt-3 rounded-2xl bg-gradient-to-br from-[#315c48] to-[#123b2b] p-5 text-2xl font-bold text-white">{{ $race->name }}</h2>
                    <p class="mt-1 text-sm text-telemetry-slate">{{ $race->distance_km }} km · {{ $race->race_date->translatedFormat('d M Y') }}</p>
                    <p class="mt-3 text-lg font-semibold text-telemetry-ink">{{ $race->race_date->isPast() && !$race->race_date->isToday() ? 'Tanggal race telah lewat' : 'H-' . (int) today()->diffInDays($race->race_date) }}</p>
                    <p class="text-sm text-telemetry-slate">Target: {{ $race->target_minutes ?? '—' }} menit · COT: {{ $race->cutoff_minutes ?? '—' }} menit</p>
                @else
                    <h2 class="mt-2 text-xl font-bold text-telemetry-ink">Tentukan race berikutnya</h2>
                @endif
                @if (session('status')) <p class="mt-2 text-sm text-telemetry-ink">{{ session('status') }}</p> @endif
                <details class="mt-4" @if (!$race || $errors->any()) open @endif>
                    <summary class="min-h-11 cursor-pointer font-semibold text-telemetry-ink">{{ $race ? 'Ubah target race' : 'Tambah target race' }}</summary>
                    <form method="POST" action="{{ route('training.race-target.store') }}" class="space-y-3">
                        @csrf
                        @foreach ([
                            ['name','Nama race','text',null],
                            ['race_date','Tanggal race','date',null],
                            ['distance_km','Jarak kategori (km)','number','0.1'],
                            ['target_minutes','Target finish (menit)','number','1'],
                            ['cutoff_minutes','COT (menit)','number','1'],
                        ] as [$field,$label,$type,$step])
                            <label class="block text-sm font-semibold text-telemetry-ink">{{ $label }}
                                <input name="{{ $field }}" type="{{ $type }}" @if ($step) step="{{ $step }}" min="{{ $step }}" @endif
                                    value="{{ old($field, $field === 'race_date' ? $race?->race_date?->format('Y-m-d') : $race?->{$field}) }}"
                                    class="mt-1 block min-h-11 w-full rounded-xl border-telemetry-line bg-white text-telemetry-ink" @if (in_array($field,['name','race_date','distance_km'])) required @endif>
                                @error($field)<span class="block text-sm text-red-700">{{ $message }}</span>@enderror
                            </label>
                        @endforeach
                        <button class="min-h-11 w-full rounded-xl bg-telemetry-ink px-4 font-semibold text-white">Simpan target</button>
                    </form>
                </details>
                @if ($race)
                    @if ($race->course)
                        <div class="mt-4 rounded-xl bg-telemetry-well p-3">
                            <p class="font-semibold text-telemetry-ink">Rute dari GPX</p>
                            <div class="mt-2 grid grid-cols-3 gap-2 text-sm">
                                <div>Jarak <strong class="block">{{ number_format($race->course['distance_m']/1000,2) }} km</strong></div>
                                <div>D+ <strong class="block">{{ $race->course['gain_m'] === null ? '—' : round($race->course['gain_m']).' m' }}</strong></div>
                                <div>D- <strong class="block">{{ $race->course['loss_m'] === null ? '—' : round($race->course['loss_m']).' m' }}</strong></div>
                            </div>
                            @php
                                $points = collect($race->course['profile'] ?? []);
                                $valid = $points->filter(fn($p) => $p['elevation_m'] !== null);
                                $min = $valid->min('elevation_m');
                                $range = max(1, $valid->max('elevation_m') - $min);
                                $paths = [];
                                $line = [];
                                $lastSegment = null;
                                foreach ($points as $p) {
                                    if ($p['elevation_m'] === null || ($p['segment'] ?? 0) !== $lastSegment) {
                                        if ($line) $paths[] = implode(' ', $line);
                                        $line = [];
                                    }
                                    if ($p['elevation_m'] !== null) $line[] = round(10+300*$p['distance_m']/$race->course['distance_m'],2).','.round(100-90*($p['elevation_m']-$min)/$range,2);
                                    $lastSegment = $p['segment'] ?? 0;
                                }
                                if ($line) $paths[] = implode(' ', $line);
                                $terrain = collect($race->course['terrain'] ?? []);
                            @endphp
                            @if ($valid->count() > 1)
                                <h3 class="mt-4 text-sm font-semibold">Profil elevasi</h3>
                                <svg viewBox="0 0 320 110" class="mt-2 w-full text-telemetry-ink" role="img" aria-label="Grafik elevasi rute">
                                    @foreach ($paths as $linePath)
                                        <polyline points="{{ $linePath }}" fill="none" stroke="currentColor" stroke-width="2"/>
                                    @endforeach
                                </svg>
                                <p class="text-xs text-telemetry-slate">0 km — {{ number_format($race->course['distance_m']/1000,2) }} km · {{ round($min) }}–{{ round($valid->max('elevation_m')) }} mdpl (titik sampel)</p>
                            @endif
                            @php
                                $routePoints = collect($race->course['route'] ?? []);
                                $routeLines = [];
                                if ($routePoints->count() > 1) {
                                    $lat0 = $routePoints->avg('lat');
                                    $lon0 = $routePoints->first()['lon'];
                                    $projected = $routePoints->map(fn($p)=>['x'=>fmod($p['lon']-$lon0+540,360)-180,'y'=>$p['lat']-$lat0,'segment'=>$p['segment']])->map(fn($p)=>array_replace($p,['x'=>$p['x']*cos(deg2rad($lat0))]));
                                    $scale = min(300/max(0.000001,$projected->max('x')-$projected->min('x')),150/max(0.000001,$projected->max('y')-$projected->min('y')));
                                    foreach ($projected->groupBy('segment') as $group) {
                                        $routeLines[] = $group->map(fn($p)=>round(10+($p['x']-$projected->min('x'))*$scale,2).','.round(160-($p['y']-$projected->min('y'))*$scale,2))->implode(' ');
                                    }
                                }
                            @endphp
                            @if ($routeLines)
                                <h3 class="mt-4 text-sm font-semibold">Jejak rute</h3>
                                <svg viewBox="0 0 320 170" class="mt-2 w-full rounded-xl bg-white text-telemetry-ink" role="img" aria-label="Sketsa rute GPX">
                                    @foreach ($routeLines as $routeLine)
                                        <polyline points="{{ $routeLine }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                                    @endforeach
                                </svg>
                                <p class="text-xs text-telemetry-slate">Sketsa koordinat rute, utara di atas. Bukan peta navigasi.</p>
                            @endif
                            @if ($terrain->isNotEmpty())
                                <h3 class="mt-4 text-sm font-semibold">Karakteristik medan</h3>
                                <p class="text-sm">Kemiringan rata-rata interval teramati: {{ $terrain->min('grade_percent') }}% hingga {{ $terrain->max('grade_percent') }}%.</p>
                                <p class="text-xs text-telemetry-slate">Interval minimal 100 m, bukan kemiringan maksimum sesaat. Permukaan dan teknikalitas tidak diketahui.</p>
                                <details class="mt-2">
                                    <summary class="min-h-11 cursor-pointer text-sm font-semibold">Segmen tanjakan dan turunan</summary>
                                    @foreach ($terrain->sortByDesc(fn($t)=>abs($t['grade_percent']))->take(8) as $t)
                                        <p class="border-t border-telemetry-line py-2 text-sm">Km {{ number_format($t['start_m']/1000,2) }}–{{ number_format($t['end_m']/1000,2) }} · {{ $t['grade_percent'] }}%</p>
                                    @endforeach
                                </details>
                            @endif
                            <p class="mt-2 text-xs text-telemetry-slate">Elevasi mentah GPX, belum dikoreksi noise. Cakupan elevasi {{ round($race->course['elevation_coverage']*100) }}%.</p>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('training.race-target.gpx') }}" enctype="multipart/form-data" class="mt-4 space-y-2">
                        @csrf
                        <label class="block text-sm font-semibold text-telemetry-ink">Upload / ganti GPX
                            <input type="file" name="gpx" accept=".gpx,application/gpx+xml" required class="mt-2 block w-full text-sm">
                        </label>
                        @error('gpx')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                        <button class="min-h-11 w-full rounded-xl border border-telemetry-line font-semibold text-telemetry-ink">Analisis rute</button>
                    </form>
                @endif
            </x-card>
            @if ($race)
                @php
                    $prep = app(\App\Services\Trail\RacePreparationService::class)->summarize($race, \Illuminate\Support\Carbon::yesterday());
                @endphp
                <x-card>
                    <p class="telemetry-label">Bukti latihan Garmin · 12 minggu</p>
                    <h2 class="mt-2 text-xl font-bold text-telemetry-ink">Persiapan menghadapi race</h2>
                    <p class="mt-2 text-sm text-telemetry-slate">{{ $prep['activity_count'] }} sesi lari tercatat hingga kemarin. Bandingkan sesi terbesar dengan tuntutan rute.</p>
                    @foreach ([
                        ['Jarak','distance_meters','race_distance_m',1000,'km'],
                        ['Elevasi naik','elevation_gain_meters','race_gain_m',1,'m'],
                        ['Elevasi turun','elevation_loss_meters','race_loss_m',1,'m'],
                    ] as [$label,$key,$demand,$divisor,$unit])
                        <div class="mt-4 border-t border-telemetry-line pt-3">
                            <p class="text-sm font-semibold text-telemetry-ink">{{ $label }}</p>
                            <div class="mt-2 grid grid-cols-2 gap-3 text-sm">
                                <div><p class="text-xs text-telemetry-slate">Terbesar dalam satu sesi</p><strong>{{ $prep['metrics'][$key]['max'] === null ? '—' : number_format($prep['metrics'][$key]['max']/$divisor,1).' '.$unit }}</strong></div>
                                <div><p class="text-xs text-telemetry-slate">Tuntutan race</p><strong>{{ $prep[$demand] === null ? '—' : number_format($prep[$demand]/$divisor,1).' '.$unit }}</strong></div>
                            </div>
                            <p class="mt-1 text-xs text-telemetry-slate">{{ $prep['metrics'][$key]['count'] }} sesi dengan data.</p>
                        </div>
                    @endforeach
                    <p class="mt-4 text-sm text-telemetry-ink">Durasi sesi terpanjang: {{ $prep['longest_elapsed_seconds'] === null ? 'Belum ada data' : number_format($prep['longest_elapsed_seconds']/3600,1).' jam' }}</p>
                    <p class="mt-3 text-xs text-telemetry-slate">Ini perbandingan deskriptif, bukan skor kesiapan atau jaminan finish. Maksimum tiap metrik dapat berasal dari sesi berbeda. Cakupan sinkronisasi belum diketahui. Tidak perlu meniru seluruh jarak atau elevasi race dalam satu latihan.</p>
                </x-card>
            @endif
            @if ($race)
                @php $reference = app(\App\Services\Trail\RaceTimeReferenceService::class)->summarize($race, \Illuminate\Support\Carbon::yesterday()); @endphp
                <x-card>
                    <p class="telemetry-label">Referensi waktu race</p>
                    <h2 class="mt-2 text-xl font-bold text-telemetry-ink">Berapa lama rute ini?</h2>
                    @if ($reference['status'] === 'historical_reference')
                        <p class="mt-2 text-sm text-telemetry-slate">{{ $reference['count'] }} sesi dengan jarak dan elevasi serupa dalam 12 minggu.</p>
                        <div class="mt-3 grid grid-cols-3 gap-2 text-sm">
                            @foreach (['fastest_minutes'=>'Tercepat','median_minutes'=>'Median','slowest_minutes'=>'Terlama'] as $key=>$label)
                                <div class="rounded-xl bg-telemetry-well p-2"><p class="text-xs">{{ $label }}</p><strong>{{ intdiv((int)$reference[$key],60) }}j {{ (int)$reference[$key]%60 }}m</strong></div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-2 text-sm text-telemetry-slate">Belum cukup latihan pembanding ({{ $reference['count'] }}/3 sesi minimum). GPX dengan elevasi lengkap diperlukan.</p>
                    @endif
                    <p class="mt-3 text-xs text-telemetry-slate">Referensi durasi historis, bukan prediksi finish. Jarak ±15%, elevasi naik dan turun ±20% atau 30 m. Medan, cuaca, intensitas dan waktu berhenti dapat berbeda.</p>
                </x-card>
            @endif
            @if ($race && $race->course)
                @php
                    $strategy = app(\App\Services\Trail\RaceStrategyService::class)->summarize($race);
                    $guidance = [
                        'steep_uphill'=>['Tanjakan curam','Pertimbangkan power hiking sejak awal.'],
                        'uphill'=>['Tanjakan','Jaga usaha tetap terkendali; berjalan bila perlu.'],
                        'rolling'=>['Relatif landai','Lari nyaman jika permukaan dan kondisi memungkinkan.'],
                        'downhill'=>['Turunan','Jaga langkah dan kontrol kecepatan.'],
                        'steep_downhill'=>['Turunan curam','Utamakan pijakan dan keselamatan, berjalan bila perlu.'],
                    ];
                @endphp
                <x-card>
                    <p class="telemetry-label">Strategi race</p>
                    <h2 class="mt-2 text-xl font-bold text-telemetry-ink">Atur usaha sepanjang rute</h2>
                    @foreach (['target_pace_seconds_per_km'=>'Pace rata-rata target','cutoff_pace_seconds_per_km'=>'Pace rata-rata batas COT'] as $key=>$label)
                        @if ($strategy[$key] !== null)
                            @php $seconds = (int) floor($strategy[$key]); @endphp
                            <p class="mt-2 text-sm">{{ $label }}: <strong>{{ sprintf('%d:%02d',intdiv($seconds,60),$seconds%60) }}/km</strong></p>
                        @endif
                    @endforeach
                    <p class="mt-2 text-xs text-telemetry-slate">Rata-rata seluruh rute termasuk berhenti, bukan pace wajib setiap segmen.</p>
                    <details class="mt-4">
                        <summary class="min-h-11 cursor-pointer font-semibold">Panduan medan per segmen</summary>
                        <p class="mb-2 text-xs text-telemetry-slate">Cakupan interval {{ number_format($strategy['classified_distance_m']/1000,2) }} km. Kemiringan rata-rata tidak menunjukkan teknikalitas jalur.</p>
                        @forelse ($strategy['segments'] as $segment)
                            <div class="border-t border-telemetry-line py-3 text-sm">
                                <p class="font-semibold">{{ number_format($segment['start_m']/1000,2) }}–{{ number_format($segment['end_m']/1000,2) }} km · {{ $guidance[$segment['type']][0] }}</p>
                                <p class="text-telemetry-slate">{{ $guidance[$segment['type']][1] }}</p>
                            </div>
                        @empty
                            <p class="text-sm">Belum ada interval elevasi yang cukup. Unggah ulang GPX bila diperlukan.</p>
                        @endforelse
                    </details>
                    <p class="mt-3 text-sm text-telemetry-slate">Siapkan nutrisi dan hidrasi yang telah dicoba saat latihan. Sesuaikan dengan durasi, cuaca dan lokasi pos resmi.</p>
                </x-card>
            @endif
            @if ($race)
                @php
                    $state = app(\App\Services\Health\AthleteStateService::class)->forDate(auth()->user(), \Illuminate\Support\Carbon::today());
                    $advice = app(\App\Services\Training\AdaptiveTrainingAdvisor::class)->advise($race, \Illuminate\Support\Carbon::today(), $state);
                    $phaseLabels = ['post_race'=>'Pemulihan pascarace','race_day'=>'Hari race','taper'=>'Menjaga kesegaran','specific'=>'Persiapan spesifik','build'=>'Membangun kemampuan'];
                    $phaseText = ['post_race'=>'Tinjau pemulihan sebelum kembali berlatih.','race_day'=>'Ikuti strategi yang telah dicoba dan sesuaikan dengan kondisi.','taper'=>'Jangan mengejar kekurangan volume mendadak.','specific'=>'Tinjau latihan yang sesuai karakter rute tanpa lonjakan beban.','build'=>'Bangun kemampuan secara bertahap sesuai riwayat latihan.'];
                    $statusText = ['symptoms'=>'Ada keluhan tercatat. Tunda latihan berat dan evaluasi keluhan; cari bantuan medis bila diperlukan.','check_in_required'=>'Isi check-in sebelum menentukan intensitas.','reduce'=>'Pertimbangkan mengurangi intensitas atau beristirahat.','review_plan'=>'Tinjau jadwal dan kondisi tubuh; check-in bukan izin otomatis untuk latihan berat.'];
                @endphp
                <x-card>
                    <p class="telemetry-label">Penyesuaian harian · panduan awal</p>
                    <h2 class="mt-2 text-xl font-bold text-telemetry-ink">{{ $phaseLabels[$advice['phase']] }}</h2>
                    <p class="mt-2 text-sm">{{ $phaseText[$advice['phase']] }}</p>
                    <p class="mt-3 rounded-xl bg-telemetry-well p-3 text-sm">{{ $statusText[$advice['status']] }}</p>
                    <details class="mt-3" @if (!$state['check_in']) open @endif>
                        <summary class="min-h-11 cursor-pointer font-semibold">Check-in kondisi hari ini</summary>
                        <form method="POST" action="{{ route('training.check-in') }}" class="space-y-3">
                            @csrf
                            @foreach (['sleep_quality'=>'Kualitas tidur','energy'=>'Energi','soreness'=>'Nyeri otot (1 ringan, 5 berat)','mood'=>'Suasana hati','motivation'=>'Motivasi'] as $key=>$label)
                                <label class="block text-sm font-semibold">{{ $label }}
                                    <select name="{{ $key }}" required class="mt-1 block min-h-11 w-full rounded-xl border-telemetry-line">
                                        <option value="">Pilih 1–5</option>
                                        @for ($i=1;$i<=5;$i++)
                                            <option value="{{ $i }}" @selected((string)old($key,$state['check_in'][$key] ?? '') === (string)$i)>{{ $i }}</option>
                                        @endfor
                                    </select>
                                    @error($key)<span class="text-red-700">{{ $message }}</span>@enderror
                                </label>
                            @endforeach
                            <p class="text-xs text-telemetry-slate">Selain nyeri otot, 1 berarti rendah/buruk dan 5 tinggi/baik.</p>
                            <label class="block text-sm font-semibold">Keluhan (opsional)
                                <textarea name="symptoms" maxlength="1000" class="mt-1 block w-full rounded-xl border-telemetry-line">{{ old('symptoms', \App\Models\DailyCheckIn::where('user_id',auth()->id())->whereDate('date',today())->value('symptoms')) }}</textarea>
                            </label>
                            @error('symptoms')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                            <button class="min-h-11 w-full rounded-xl bg-telemetry-ink font-semibold text-white">Simpan check-in</button>
                        </form>
                    </details>
                    <p class="mt-3 text-xs text-telemetry-slate">Panduan fase dan check-in bukan keputusan medis.</p>
                    @php $draft = app(\App\Services\Training\RaceWeekDraftService::class)->draft($race, \Illuminate\Support\Carbon::today(), $advice, $prep); @endphp
                    <details class="mt-4 border-t border-telemetry-line pt-3">
                        <summary class="min-h-11 cursor-pointer font-semibold">Rancangan 7 hari ke depan</summary>
                        @foreach ($draft['days'] as $day)
                            <div class="border-b border-telemetry-line py-3 text-sm">
                                <p class="font-semibold">{{ \Illuminate\Support\Carbon::parse($day['date'])->translatedFormat('D, d M') }}</p>
                                <p class="text-telemetry-slate">{{ $day['session'] }}</p>
                            </div>
                        @endforeach
                        <p class="mt-3 text-xs text-telemetry-slate">Rancangan konservatif, belum disimpan sebagai program. Tinjau ulang setiap hari; durasi, intensitas dan volume belum dipersonalisasi.</p>
                    </details>
                </x-card>
            @endif
            <x-card>
                <p class="telemetry-label">Arah latihan</p>
                <h2 id="program-latihan" class="scroll-mt-24 mt-2 text-xl font-bold text-telemetry-ink">Latihan menuju targetmu</h2>
                <p class="mt-2 text-sm text-telemetry-slate">Tentukan target race, ikuti jadwal, dan tinjau kondisi tubuh sebelum memilih intensitas.</p>
                <div class="mt-4 grid grid-cols-2 gap-3">
                    <a href="{{ route('goals.index') }}" class="flex min-h-11 items-center justify-center rounded-xl bg-telemetry-ink px-3 text-center text-sm font-semibold text-white">Target & race</a>
                    <a href="{{ route('training.calendar') }}" class="flex min-h-11 items-center justify-center rounded-xl border border-telemetry-line px-3 text-center text-sm font-semibold text-telemetry-ink">Kalender</a>
                </div>
            </x-card>
            <div>
                <div class="mb-3 flex items-end justify-between gap-4">
                    <p class="telemetry-label-lg text-telemetry-ink">Program latihan</p>
                    <a href="{{ route('training.calendar') }}" class="inline-flex items-center min-h-11 sm:min-h-0 font-display text-[11px] font-bold uppercase tracking-[0.08em] text-telemetry-chrono hover:underline">Lihat Kalender →</a>
                </div>

                @if ($plans->isEmpty())
                    <x-card class="text-center py-10">
                        <p class="telemetry-value text-lg">Belum Ada Training Plan</p>
                        <p class="mt-2 text-sm text-telemetry-slate">Diskusikan target dan susun jadwal bersama Coach.</p>
                        <a href="{{ route('ai') }}" class="mt-4 inline-flex min-h-11 items-center rounded-xl bg-telemetry-ink px-4 text-sm font-semibold text-white">Buka Coach</a>
                    </x-card>
                @else
                    <div class="space-y-4">
                        @foreach ($plans as $plan)
                            <a href="{{ route('training.plan', $plan) }}">
                                <x-card class="hover:border-telemetry-line-strong">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <p class="font-bold text-telemetry-ink">{{ $plan->name }}</p>
                                            <p class="text-sm text-telemetry-slate">
                                                {{ ucfirst($plan->status) }} · {{ $plan->start_date->translatedFormat('d M') }} – {{ $plan->target_date->translatedFormat('d M Y') }}
                                            </p>
                                        </div>
                                        <span class="text-sm font-bold text-telemetry-chrono">→</span>
                                    </div>
                                </x-card>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <details class="rounded-2xl border border-telemetry-line bg-white p-4">
                <summary class="min-h-11 cursor-pointer font-semibold text-telemetry-ink">Statistik dan riwayat latihan</summary>
                <p class="mb-3 text-xs text-telemetry-slate">Rasio beban bersifat deskriptif, bukan prediksi cedera. Hari tanpa catatan belum tentu hari istirahat.</p>
            <div class="grid sm:grid-cols-2 gap-4">
                <x-card>
                    <div class="mb-4 flex items-end justify-between gap-4">
                        <p class="telemetry-label">Volume 7 Hari</p>
                        <a href="{{ route('training.volume') }}" class="inline-flex items-center min-h-11 sm:min-h-0 font-display text-[11px] font-bold uppercase tracking-[0.08em] text-telemetry-chrono hover:underline">Detail →</a>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="telemetry-label">Jarak</p>
                            <p class="mt-1 telemetry-value text-xl">{{ number_format($weekTotals['distance_meters'] / 1000, 1) }}<span class="ml-1 text-[10px] font-semibold uppercase tracking-[0.08em] text-telemetry-slate">km</span></p>
                        </div>
                        <div>
                            @php $durMin = intdiv($weekTotals['duration_seconds'], 60); @endphp
                            <p class="telemetry-label">Durasi</p>
                            <p class="mt-1 telemetry-value text-xl">{{ intdiv($durMin, 60) }}h {{ $durMin % 60 }}m</p>
                        </div>
                        <div>
                            <p class="telemetry-label">Elevasi</p>
                            <p class="mt-1 telemetry-value text-xl">{{ number_format($weekTotals['elevation_gain_meters']) }}<span class="ml-1 text-[10px] font-semibold uppercase tracking-[0.08em] text-telemetry-slate">m</span></p>
                        </div>
                        <div>
                            <p class="telemetry-label">Aktivitas</p>
                            <p class="mt-1 telemetry-value text-xl">{{ $weekTotals['activity_count'] }}</p>
                        </div>
                    </div>
                </x-card>

                @php
                    $riskLabels = [
                        'undertraining' => 'Beban rendah', 'optimal' => 'Beban relatif stabil', 'caution' => 'Beban meningkat',
                        'high_risk' => 'Kenaikan beban tinggi', 'insufficient_data' => 'Data Belum Cukup',
                    ];
                    $riskClasses = [
                        'undertraining' => 'border-telemetry-chrono/20 bg-[rgba(0,112,243,0.08)] text-telemetry-chrono-deep',
                        'optimal' => 'border-telemetry-emerald/20 bg-[rgba(0,184,101,0.08)] text-telemetry-emerald-deep',
                        'caution' => 'border-[rgba(245,158,11,0.25)] bg-[rgba(245,158,11,0.10)] text-telemetry-amber',
                        'high_risk' => 'border-telemetry-ember/25 bg-[rgba(255,62,29,0.08)] text-telemetry-ember-deep',
                        'insufficient_data' => 'border-telemetry-line bg-telemetry-well text-telemetry-slate',
                    ];
                @endphp
                <x-card>
                    <div class="mb-4 flex items-end justify-between gap-4">
                        <p class="telemetry-label">Perubahan beban</p>
                        <a href="{{ route('training.load') }}" class="inline-flex items-center min-h-11 sm:min-h-0 font-display text-[11px] font-bold uppercase tracking-[0.08em] text-telemetry-chrono hover:underline">Detail →</a>
                    </div>
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="telemetry-label">Rasio beban 7/28 hari</p>
                            <p class="mt-1 telemetry-value text-2xl">{{ $status->acute_chronic_ratio !== null ? number_format($status->acute_chronic_ratio, 2) : '--' }}</p>
                        </div>
                        <span class="inline-flex h-5 items-center rounded border px-2 text-[10px] font-bold uppercase tracking-[0.08em] {{ $riskClasses[$status->risk_level] ?? $riskClasses['insufficient_data'] }}">{{ $riskLabels[$status->risk_level] ?? 'Data Belum Cukup' }}</span>
                    </div>
                </x-card>

                <x-card>
                    <div class="mb-4 flex items-end justify-between gap-4">
                        <p class="telemetry-label">Konsistensi 30 Hari</p>
                        <a href="{{ route('training.calendar') }}" class="inline-flex items-center min-h-11 sm:min-h-0 font-display text-[11px] font-bold uppercase tracking-[0.08em] text-telemetry-chrono hover:underline">Detail →</a>
                    </div>
                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <p class="telemetry-label">Konsisten</p>
                            <p class="mt-1 telemetry-value text-xl">{{ $consistency['consistency_percent'] }}%</p>
                        </div>
                        <div>
                            <p class="telemetry-label">Hari tanpa aktivitas tercatat</p>
                            <p class="mt-1 telemetry-value text-xl">{{ $consistency['rest_days'] }}</p>
                        </div>
                        <div>
                            <p class="telemetry-label">Streak Aktif</p>
                            <p class="mt-1 telemetry-value text-xl">{{ $consistency['current_streak_days'] }}</p>
                        </div>
                    </div>
                </x-card>

                <x-card>
                    <div class="mb-4 flex items-end justify-between gap-4">
                        <p class="telemetry-label">Distribusi Aktivitas</p>
                        <a href="{{ route('training.distribution') }}" class="inline-flex items-center min-h-11 sm:min-h-0 font-display text-[11px] font-bold uppercase tracking-[0.08em] text-telemetry-chrono hover:underline">Detail →</a>
                    </div>
                    @forelse ($topTypes as $type)
                        <div class="flex items-center justify-between border-b border-telemetry-line/70 py-1.5 text-sm last:border-0">
                            <span class="text-telemetry-slate">{{ $type['icon'] }} {{ $type['label'] }}</span>
                            <span class="telemetry-value">{{ $type['percent'] }}%</span>
                        </div>
                    @empty
                        <p class="text-sm text-telemetry-slate">Belum ada aktivitas 30 hari terakhir.</p>
                    @endforelse
                </x-card>
            </div>

            @if ($personalRecords->isNotEmpty())
                <div>
                    <p class="mb-3 telemetry-label-lg text-telemetry-ink">Personal Records</p>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach ($personalRecords as $pr)
                            <x-card class="!p-4">
                                <p class="telemetry-label">{{ $pr->label() }}</p>
                                <p class="mt-1.5 telemetry-value text-xl">{{ $pr->formattedValue() }}</p>
                                <p class="mt-1 text-[11px] text-telemetry-slate">{{ $pr->achieved_date->translatedFormat('d M Y') }}</p>
                            </x-card>
                        @endforeach
                    </div>
                </div>
            @endif

            <div>
                <div class="mb-3 flex items-end justify-between gap-4">
                    <p class="telemetry-label-lg text-telemetry-ink">Aktivitas Terakhir</p>
                    <a href="{{ route('activities') }}" class="inline-flex items-center min-h-11 sm:min-h-0 font-display text-[11px] font-bold uppercase tracking-[0.08em] text-telemetry-chrono hover:underline">Lihat semua →</a>
                </div>
                <x-card class="!p-0 divide-y divide-telemetry-line overflow-hidden">
                    @forelse ($recentWorkouts as $workout)
                        @php
                            $icon = \App\Support\ActivityTypeIcon::icon($workout->type);
                            $pace = $workout->average_pace_seconds_per_km ? (int) round($workout->average_pace_seconds_per_km) : null;
                        @endphp
                        <a href="{{ route('activities.show', $workout) }}" class="flex items-center justify-between px-5 py-3.5 transition-colors hover:bg-telemetry-well">
                            <div class="flex items-center gap-3">
                                <span class="text-xl">{{ $icon }}</span>
                                <div>
                                    <p class="text-sm font-bold text-telemetry-ink">{{ \App\Support\ActivityTypeIcon::label($workout->type) }}</p>
                                    <p class="text-[11px] text-telemetry-slate">{{ $workout->start_date->translatedFormat('d M Y, H:i') }}</p>
                                </div>
                            </div>
                            <div class="text-right text-sm">
                                @if ($workout->distance_meters)
                                    <p class="telemetry-value">{{ number_format($workout->distance_meters / 1000, 2) }} km</p>
                                @endif
                                <p class="text-[11px] text-telemetry-slate">
                                    @if ($pace) {{ sprintf('%d:%02d', intdiv($pace, 60), $pace % 60) }}/km @endif
                                    @if ($workout->average_heart_rate) · {{ round($workout->average_heart_rate) }} bpm @endif
                                </p>
                            </div>
                        </a>
                    @empty
                        <div class="px-5 py-6 text-center text-sm text-telemetry-slate">Belum ada aktivitas</div>
                    @endforelse
                </x-card>
            </div>

            </details>
        </div>
    </div>
</x-app-layout>
