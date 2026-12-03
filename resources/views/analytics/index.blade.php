<x-app-layout>
    <x-slot name="header">
        <h1 class="telemetry-value text-2xl sm:text-3xl lg:text-5xl">
            Performa
        </h1>
        <p class="mt-1 text-sm font-medium text-telemetry-slate">Pahami perkembangan latihan dan kemampuanmu.</p>
    </x-slot>

    <div class="py-4 sm:py-6 pb-16">
        <div class="px-4 sm:px-6 lg:px-8 space-y-3 sm:space-y-6">

            @php
                $current = $performance['volume']['current'];
                $previous = $performance['volume']['previous'];
                $vo2 = $performance['vo2max'];
                $vo2Points = auth()->user()->vitalMeasurements()->where('type', 'vo2max')->where('source', 'garmin')
                    ->whereBetween('date', [today()->subDays(364), today()->endOfDay()])->orderBy('date')->get()
                    ->groupBy(fn ($row) => $row->date->toDateString())->filter(fn ($rows) => $rows->count() === 1)
                    ->map(fn ($rows, $date) => ['date' => $date, 'value' => (float) $rows->first()->value])
                    ->filter(fn ($point) => is_finite($point['value']) && $point['value'] > 0)->values()->all();
                $vo2Series = ['vo2max' => ['label' => 'VO₂max', 'unit' => 'ml/kg/min', 'color' => '#23704b', 'decimals' => 1, 'points' => $vo2Points]];

            @endphp
            <x-card class="raga-performance-chart">
                <h2 class="font-bold">VO₂max (estimasi)</h2>
                <p class="mt-2 telemetry-value text-3xl">{{ $vo2Points ? number_format(end($vo2Points)['value'], 1, ',', '.') : '—' }}
                    @if ($vo2Points) <small class="text-sm font-medium">ml/kg/min</small>@endif
                </p>
                @if ($vo2['change_absolute'] !== null)
                    <p class="mt-1 text-sm text-emerald-800">{{ sprintf('%+.1f', $vo2['change_absolute']) }} dibanding periode 28 hari sebelumnya</p>
                @endif
                <x-health-trend-chart :series="$vo2Series" :ranges="[28, 90, 180, 365]" :range-labels="[28 => '4 Minggu', 90 => '3 Bulan', 180 => '6 Bulan', 365 => '1 Tahun']" />
            </x-card>
            <x-card class="border-emerald-200 bg-gradient-to-br from-white to-[#eff6e7]">
                <p class="telemetry-label">Garmin · 28 hari terakhir hingga kemarin</p>
                <h2 class="mt-2 text-xl font-bold text-telemetry-ink">Konsistensi latihan</h2>
                <p class="mt-2 text-3xl font-bold text-telemetry-ink">{{ $current['activity_count'] }} <span class="text-base font-medium">aktivitas tercatat</span></p>
                <p class="mt-1 text-sm text-telemetry-slate">{{ $current['observed_active_days'] }} hari aktif tercatat · periode sebelumnya {{ $previous['activity_count'] }} aktivitas.</p>
                <p class="mt-3 text-xs text-telemetry-slate">Cakupan sinkronisasi belum diketahui. Volume latihan bukan ukuran langsung kebugaran.</p>
                <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                    @foreach ([
                        ['Jarak', 'distance_meters', 'distance_sample_count', 1000, 'km'],
                        ['Elevasi naik', 'elevation_gain_meters', 'elevation_gain_sample_count', 1, 'm'],
                        ['Elevasi turun', 'elevation_loss_meters', 'elevation_loss_sample_count', 1, 'm'],
                        ['Durasi total', 'elapsed_seconds', 'duration_sample_count', 3600, 'jam'],
                    ] as [$label, $key, $count, $divisor, $unit])
                        <div class="rounded-xl bg-telemetry-well p-3">
                            <p class="text-xs font-semibold text-telemetry-slate">{{ $label }}</p>
                            <p class="mt-1 text-lg font-bold text-telemetry-ink">{{ $current[$key] === null ? '—' : number_format($current[$key] / $divisor, 1, ',', '.') . ' ' . $unit }}</p>
                            <p class="text-xs text-telemetry-slate">{{ $current[$count] }}/{{ $current['activity_count'] }} aktivitas dengan data</p>
                        </div>
                    @endforeach
                </div>
            </x-card>
            <div class="grid grid-cols-2 gap-3">
                <a href="{{ route('running') }}" class="block rounded-2xl border border-telemetry-line bg-white p-4">
                    <h2 class="font-bold text-telemetry-ink">Lari jalan raya</h2>
                    <p class="mt-1 text-sm text-telemetry-slate">Pace, jarak dan rekor</p>
                </a>
                <a href="{{ route('trail') }}" class="block rounded-2xl border border-telemetry-line bg-white p-4">
                    <h2 class="font-bold text-telemetry-ink">Trail run</h2>
                    <p class="mt-1 text-sm text-telemetry-slate">Elevasi dan rute</p>
                </a>
            </div>
            <details class="rounded-2xl border border-telemetry-line bg-white p-4">
                <summary class="min-h-11 cursor-pointer font-semibold text-telemetry-ink">Grafik dan analisis mendalam</summary>
            <div class="grid sm:grid-cols-2 gap-4">
                <x-card>
                    <div class="flex items-end justify-between gap-4 mb-2">
                        <p class="telemetry-label">Tren kesehatan</p>
                        <a href="{{ route('analytics.health_trends') }}" class="telemetry-label inline-flex items-center min-h-11 sm:min-h-0 transition-colors hover:text-telemetry-ink">Lihat →</a>
                    </div>
                    <p class="text-sm text-telemetry-slate">Tren resting HR, stress, body battery, dan training load.</p>
                </x-card>

                <x-card>
                    <div class="flex items-end justify-between gap-4 mb-2">
                        <p class="telemetry-label">Tren latihan</p>
                        <a href="{{ route('analytics.training_trends') }}" class="telemetry-label inline-flex items-center min-h-11 sm:min-h-0 transition-colors hover:text-telemetry-ink">Lihat →</a>
                    </div>
                    <p class="text-sm text-telemetry-slate">Tren jarak, durasi, elevasi, jumlah aktivitas, dan training load.</p>
                </x-card>
            </div>

            <div>
                <h3 class="mb-3 telemetry-label-lg text-telemetry-ink">Hubungan antar data (90 hari terakhir)</h3>
                <div class="space-y-3">
                    @foreach ($relationships as $rel)
                        <a href="{{ route('analytics.relationship', ['pair' => $rel['slug']]) }}" class="block">
                            <x-card>
                                <div class="flex items-center justify-between gap-3">
                                    <p class="font-bold text-telemetry-ink">{{ $rel['title'] }}</p>
                                    @unless ($rel['sufficient_data'])
                                        <x-chip class="shrink-0">Belum Cukup Data</x-chip>
                                    @endunless
                                </div>
                                <p class="mt-1 text-sm text-telemetry-slate">{{ $rel['description'] }}</p>
                            </x-card>
                        </a>
                    @endforeach
                </div>
            </div>

            </details>
        </div>
    </div>
</x-app-layout>
