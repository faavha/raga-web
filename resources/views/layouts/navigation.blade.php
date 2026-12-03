@php
    // Navigasi utama (baris atas) — modul yang paling sering dibuka.
    $primaryNav = [
        ['route' => 'dashboard', 'active' => 'dashboard', 'label' => 'Hari Ini'],
        ['route' => 'analytics', 'active' => 'analytics*', 'label' => 'Performa'],
        ['route' => 'training', 'active' => 'training*', 'label' => 'Program'],
        ['route' => 'ai', 'active' => 'ai', 'label' => 'Coach'],
    ];

    // Strip sekunder — modul analitik & penjelajahan.
    $secondaryNav = [
        ['route' => 'goals.index', 'active' => 'goals*', 'icon' => '🎯', 'label' => 'Goals'],
        ['route' => 'running', 'active' => 'running*', 'icon' => '🏃', 'label' => 'Running'],
        ['route' => 'trail', 'active' => 'trail*', 'icon' => '⛰️', 'label' => 'Trail'],
        ['route' => 'recovery', 'active' => 'recovery', 'icon' => '🔋', 'label' => 'Recovery'],
        ['route' => 'settings', 'active' => 'settings', 'icon' => '⚙️', 'label' => 'Settings'],
    ];

    // Item baru muncul hanya setelah rutenya terdaftar, supaya halaman lama
    // tidak rusak bila salah satu modul dinonaktifkan.
    $keepRegistered = static fn (array $item): bool => \Illuminate\Support\Facades\Route::has($item['route']);
    $primaryNav = array_values(array_filter($primaryNav, $keepRegistered));
    $secondaryNav = array_values(array_filter($secondaryNav, $keepRegistered));

    // Item untuk panel mobile: seluruh modul, dengan ikon.
    $mobileNav = [
        ['route' => 'goals.index', 'active' => 'goals*', 'icon' => '🎯', 'label' => 'Target'],
        ['route' => 'running', 'active' => 'running*', 'icon' => '🏃', 'label' => 'Lari jalan raya'],
        ['route' => 'trail', 'active' => 'trail*', 'icon' => '⛰️', 'label' => 'Trail run'],
        ['route' => 'health', 'active' => 'health*', 'icon' => '❤️', 'label' => 'Kesehatan'],
        ['route' => 'recovery', 'active' => 'recovery', 'icon' => '🔋', 'label' => 'Pemulihan'],
        ['route' => 'activities', 'active' => 'activities*', 'icon' => '📋', 'label' => 'Riwayat aktivitas'],
        ['route' => 'settings', 'active' => 'settings*', 'icon' => '⚙️', 'label' => 'Pengaturan'],
    ];
    $mobileNav = array_values(array_filter($mobileNav, $keepRegistered));

    // Bottom tab bar (khusus mobile, `lg:hidden`): 4–5 tujuan utama saja.
    // Item diambil dari $mobileNav yang sudah ada supaya label/`active`-nya
    // tetap satu sumber, lalu disaring lagi dengan Route::has() seperti di atas.
    $tabNav = array_values(array_filter([
        ['route' => 'dashboard', 'active' => 'dashboard', 'label' => 'Hari Ini'],
        ['route' => 'analytics', 'active' => 'analytics*', 'label' => 'Performa'],
        ['route' => 'training', 'active' => 'training*', 'label' => 'Program'],
        ['route' => 'ai', 'active' => 'ai', 'label' => 'Coach'],
    ], $keepRegistered));

    // Ikon SVG inline (stroke `currentColor`, 20px) untuk tab bar — dipilih
    // per nama rute; emoji $mobileNav tidak dipakai di sini agar konsisten.
    $tabIcons = [
        'dashboard' => 'M3 10.5 12 3l9 7.5M5.5 9.5V20a1 1 0 0 0 1 1h11a1 1 0 0 0 1-1V9.5',
        'analytics' => 'M3 3v18h18M6 15l5-5 4 3 6-8',
        'ai' => 'M4 4h16v12H9l-5 4V4Z M8 9h8M8 12h5',
        'feed' => 'M4 6h16M4 12h16M4 18h10',
        'record.index' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM12 9.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5Z',
        'training' => 'M4 9v6M8 6.5v11M16 6.5v11M20 9v6M8 12h8',
        'health' => 'M12 20.5 4.9 13.4a4.6 4.6 0 1 1 6.5-6.5l.6.6.6-.6a4.6 4.6 0 1 1 6.5 6.5Z',
        'goals.index' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18ZM12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10ZM12 11v2',
        'running' => 'M4 18h16M5 14l5-8 4 5 3-3 4 6',
        'trail' => 'M2 20 10 5l5 8 3-5 4 12H2Z',
        'recovery' => 'M3 8h17v8H3zM22 10v4M7 12h9',
        'activities' => 'M5 4h14v16H5zM8 8h8M8 12h8M8 16h5',
        'settings' => 'M4 6h16M4 12h16M4 18h16M8 4v4M16 10v4M10 16v4',
    ];
@endphp

<aside class="raga-sidebar fixed inset-y-0 left-0 z-40 hidden w-60 flex-col overflow-y-auto bg-[#123b2b] px-4 py-6 text-white lg:flex" aria-label="Navigasi desktop">
    <a href="{{ route('dashboard') }}" class="mb-6 flex items-center gap-3 rounded-xl px-2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-lime-300">
        <svg aria-hidden="true" viewBox="0 0 32 32" class="h-9 w-9 shrink-0 text-white" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 26 13 6l6 11 4-7 7 16H2Z" stroke-linejoin="round"/></svg>
        <span class="text-2xl font-bold tracking-tight">RAGA</span>
    </a>
    @php
        $desktopRoutes = ['dashboard', 'analytics', 'training', 'ai', 'health', 'recovery', 'activities', 'trail', 'goals.index', 'running', 'settings'];
        $desktopItems = collect(array_merge($primaryNav, $mobileNav))->keyBy('route');
        $desktopLabels = ['training' => 'Program & Race', 'ai' => 'Coach AI', 'activities' => 'Aktivitas', 'trail' => 'Trail'];
    @endphp
    @foreach (['Modul RAGA' => array_filter(array_map(fn ($route) => $desktopItems->get($route), $desktopRoutes))] as $group => $items)
        <nav aria-label="{{ $group }}" class="mb-5 space-y-1">
            @foreach ($items as $item)
                <a href="{{ route($item['route']) }}" @if(request()->routeIs($item['active'])) aria-current="page" @endif
                    @class(['flex min-h-11 items-center gap-3 rounded-xl px-3 py-2 text-sm font-semibold transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-lime-300 motion-reduce:transition-none', 'bg-[#24633b] text-white' => request()->routeIs($item['active']), 'text-emerald-50 hover:bg-white/10' => !request()->routeIs($item['active'])])>
                    <svg aria-hidden="true" class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $tabIcons[$item['route']] ?? $tabIcons['dashboard'] }}"/></svg>
                    <span>{{ $desktopLabels[$item['route']] ?? __($item['label']) }}</span>
                </a>
            @endforeach
        </nav>
    @endforeach
</aside>

<header
    x-data="{ mobileOpen: false, userMenu: false }" @keydown.escape.window="mobileOpen = false; userMenu = false" @raga-menu.window="mobileOpen = $event.detail.open" x-effect="$dispatch('raga-menu-state', { open: mobileOpen })"
    class="raga-topbar sticky top-0 z-40 border-b border-telemetry-line bg-telemetry-surface pt-[env(safe-area-inset-top)]"
>
    {{-- Baris utama --}}
    <div class="flex h-14 items-center justify-between gap-2 px-4 sm:px-6 lg:h-16 lg:gap-4 lg:px-8">
        <a href="{{ route('dashboard') }}" class="shrink-0 lg:invisible">
            <x-application-logo />
        </a>

        <nav class="hidden">
            @foreach ($primaryNav as $item)
                <x-topnav-link :href="route($item['route'])" :active="request()->routeIs($item['active'])">
                    {{ __($item['label']) }}
                </x-topnav-link>
            @endforeach
        </nav>

        <div class="flex items-center gap-2">

            <x-notification-bell />

            {{-- Menu profil --}}
            <div class="relative">
                <button
                    type="button"
                    @click="userMenu = !userMenu"
                    :aria-expanded="userMenu"
                    aria-label="Menu profil" class="flex min-h-11 items-center gap-2 rounded-xl border border-transparent p-1 transition-colors motion-reduce:transition-none hover:border-telemetry-line hover:bg-telemetry-well"
                >
                    @if (Auth::user()->avatar_path)
                        <img src="{{ asset(Auth::user()->avatar_path) }}" alt="Foto profil {{ Auth::user()->name }}" class="h-8 w-8 shrink-0 rounded-full object-cover" />
                    @else
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-telemetry-ink font-display text-xs font-bold text-white">
                            {{ Auth::user()->initials() }}
                        </span>
                    @endif
                    <span class="hidden max-w-[10rem] truncate font-display text-[11px] font-bold uppercase tracking-[0.06em] text-telemetry-ink md:block">
                        {{ Auth::user()->name }}
                    </span>
                    <svg class="hidden h-3.5 w-3.5 text-telemetry-slate md:block" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                <div
                    x-show="userMenu"
                    x-cloak
                    @click.outside="userMenu = false"
                    class="absolute right-0 z-50 mt-2 w-60 border border-telemetry-line bg-white p-1 shadow-overlay"
                >
                    <div class="border-b border-telemetry-line px-3 py-2">
                        <p class="truncate text-sm font-semibold text-telemetry-ink">{{ Auth::user()->name }}</p>
                        <p class="truncate text-xs text-telemetry-slate">
                            {{ Auth::user()->username ? '@'.Auth::user()->username : Auth::user()->email }}
                        </p>
                    </div>

                    <a href="{{ route('profile.edit') }}" class="block px-3 py-2 text-sm font-medium text-telemetry-slate transition-colors motion-reduce:transition-none hover:bg-telemetry-well hover:text-telemetry-ink">
                        {{ __('Profil') }}
                    </a>

                    @if (Route::has('goals.index'))
                        <a href="{{ route('goals.index') }}" class="block px-3 py-2 text-sm font-medium text-telemetry-slate transition-colors motion-reduce:transition-none hover:bg-telemetry-well hover:text-telemetry-ink">
                            {{ __('Goals') }}
                        </a>
                    @endif

                    @if (Route::has('settings'))
                        <a href="{{ route('settings') }}" class="block px-3 py-2 text-sm font-medium text-telemetry-slate transition-colors motion-reduce:transition-none hover:bg-telemetry-well hover:text-telemetry-ink">
                            {{ __('Settings') }}
                        </a>
                    @endif

                    <form method="POST" action="{{ route('logout') }}" class="border-t border-telemetry-line">
                        @csrf
                        <button type="submit" class="block w-full px-3 py-2 text-left text-sm font-semibold text-telemetry-ember-deep transition-colors motion-reduce:transition-none hover:bg-telemetry-well">
                            {{ __('Log Out') }}
                        </button>
                    </form>
                </div>
            </div>

            <button
                type="button"
                @click="mobileOpen = !mobileOpen"
                :aria-expanded="mobileOpen"
                aria-controls="raga-mobile-menu"
                aria-label="Detail dan pengaturan"
                class="flex h-11 w-11 items-center justify-center rounded border border-telemetry-line text-telemetry-slate transition-colors motion-reduce:transition-none hover:bg-telemetry-well hover:text-telemetry-ink lg:hidden"
            >
                <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>
    </div>

    {{-- Strip sekunder (desktop): modul analitik & penjelajahan --}}
    @if ($secondaryNav !== [])
        <div class="hidden">
            <div class="flex items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <nav class="flex items-center gap-4 py-2">
                    @foreach ($secondaryNav as $item)
                        <x-topnav-link variant="sub" :href="route($item['route'])" :active="request()->routeIs($item['active'])">
                            {{ __($item['label']) }}
                        </x-topnav-link>
                    @endforeach
                </nav>
                <p class="telemetry-label hidden xl:block">Detail analisis</p>
            </div>
        </div>
    @endif

    {{-- Panel mobile: seluruh modul --}}
    <div id="raga-mobile-menu" x-show="mobileOpen" x-cloak class="border-t border-telemetry-line bg-white lg:hidden">
        <nav class="grid grid-cols-2 gap-1 px-4 py-3">
            @foreach ($mobileNav as $item)
                <a
                    href="{{ route($item['route']) }}"
                    @if(request()->routeIs($item['active'])) aria-current="page" @endif
                    @class([
                        'flex min-h-11 items-center gap-2 rounded px-3 py-2 text-sm font-semibold transition-colors motion-reduce:transition-none',
                        'bg-telemetry-ink text-white' => request()->routeIs($item['active']),
                        'text-telemetry-slate hover:bg-telemetry-well hover:text-telemetry-ink' => ! request()->routeIs($item['active']),
                    ])
                >
                    <svg aria-hidden="true" class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $tabIcons[$item['route']] ?? $tabIcons['dashboard'] }}"/></svg>
                    <span class="truncate">{{ __($item['label']) }}</span>
                </a>
            @endforeach
        </nav>
    </div>
</header>

{{-- Bottom tab bar — hanya mobile; di `lg` ke atas top nav di atas yang dipakai. --}}
@if ($tabNav !== [])
    <nav
        x-data="{ expanded: false }" @raga-menu-state.window="expanded = $event.detail.open"
        aria-label="Navigasi utama"
        class="fixed inset-x-0 bottom-0 z-40 border-t border-telemetry-line bg-white/95 backdrop-blur-md pb-[env(safe-area-inset-bottom)] lg:hidden"
    >
        <div class="flex items-stretch">
            @foreach ($tabNav as $item)
                <a
                    href="{{ route($item['route']) }}"
                    @if(request()->routeIs($item['active'])) aria-current="page" @endif
                    @class([
                        'relative flex h-16 min-w-0 flex-1 flex-col items-center justify-center gap-0.5 px-1 transition-colors motion-reduce:transition-none',
                        'text-[#123b2b] bg-[#eff6d9]' => request()->routeIs($item['active']),
                        'text-telemetry-slate hover:bg-telemetry-well hover:text-telemetry-ink' => ! request()->routeIs($item['active']),
                    ])
                >
                    @if (request()->routeIs($item['active']))
                        <span class="absolute inset-x-4 top-0 h-1 rounded-b-full bg-lime-500" aria-hidden="true"></span>
                    @endif

                    <svg class="h-5 w-5 shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="{{ $tabIcons[$item['route']] ?? $tabIcons['dashboard'] }}" />
                    </svg>

                    <span @class(['text-xs font-semibold truncate', 'text-telemetry-ink' => request()->routeIs($item['active'])])>
                        {{ __($item['label']) }}
                    </span>
                </a>
            @endforeach
            <button type="button" @click="$dispatch('raga-menu', {open: !expanded})" :aria-expanded="expanded"
                aria-controls="raga-mobile-menu" class="flex h-16 min-w-0 flex-1 flex-col items-center justify-center gap-0.5 text-xs font-semibold text-telemetry-slate">
                <svg aria-hidden="true" viewBox="0 0 24 24" class="h-5 w-5" fill="currentColor"><circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/></svg>
                Lainnya
            </button>
        </div>
    </nav>
@endif
