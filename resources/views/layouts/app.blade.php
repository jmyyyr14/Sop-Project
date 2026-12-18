@php
$routePageTitles = [
    'dashboard'        => 'Dashboard',
    'sop.index'        => 'Daftar SOP',
    'sop.create'       => 'Buat SOP Baru',
    'sop.show'         => 'Detail SOP',
    'sop.edit'         => 'Edit SOP',
    'sop.show.history' => 'Riwayat SOP',
    'sop.history'      => 'Riwayat',
    'sop.riwayat'      => 'Riwayat',
    'rekap'            => 'Rekap SOP',
    'help'             => 'Bantuan & Panduan',
    'settings'         => 'Pengaturan Sistem',
    'admin.teams'      => 'Kelola Tim Kerja',
    'profile'          => 'Profil Saya',
];
$pageTitle = $title ?? $routePageTitles[request()->route()?->getName() ?? ''] ?? config('sopacak.nama');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }} | {{ config('sopacak.nama') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-bps.png') }}">
    <script>
        (function() {
            var pref = 'light';
            try {
                var savedTheme = localStorage.getItem('sopacak-theme');
                if (savedTheme === 'light' || savedTheme === 'dark' || savedTheme === 'system') {
                    pref = savedTheme;
                }
            } catch (e) {}
            var resolved = pref;
            if (pref === 'system') {
                try {
                    resolved = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
                } catch (e) {
                    resolved = 'light';
                }
            }
            document.documentElement.setAttribute('data-theme', resolved);
            document.documentElement.setAttribute('data-theme-pref', pref);
            document.documentElement.style.colorScheme = resolved;

            try {
                var savedSize = localStorage.getItem('fontSizePreference') || 'normal';
                document.documentElement.setAttribute('data-font-size', savedSize);
            } catch (e) {
                document.documentElement.setAttribute('data-font-size', 'normal');
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="font-sans antialiased bg-page text-body h-screen overflow-hidden print:h-auto print:overflow-visible">

{{-- Root Alpine component --}}
<div
    x-data="{
        desktopOpen: localStorage.getItem('sidebarOpen') !== 'false',
        mobileOpen: false,
        isMobile: window.innerWidth < 1024,
        toggle() {
            if (this.isMobile) {
                this.mobileOpen = !this.mobileOpen;
            } else {
                this.desktopOpen = !this.desktopOpen;
                localStorage.setItem('sidebarOpen', this.desktopOpen);
            }
        }
    }"
    x-init="
        const onResize = () => {
            isMobile = window.innerWidth < 1024;
            if (!isMobile) mobileOpen = false;
        };
        window.addEventListener('resize', onResize);
        $watch('$el', () => {
            return () => window.removeEventListener('resize', onResize);
        });
    "
    class="flex h-screen overflow-hidden"
>

    {{-- ══════════════════════════════════════
         MOBILE BACKDROP
    ═══════════════════════════════════════ --}}
    <div
        x-show="mobileOpen && isMobile"
        x-transition:enter="transition-opacity duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="mobileOpen = false"
        class="fixed inset-0 z-30 bg-black/50 lg:hidden"
        style="display:none"
    ></div>

    {{-- ══════════════════════════════════════
         SIDEBAR
    ═══════════════════════════════════════ --}}
    <aside
        id="app-sidebar"
        class="fixed inset-y-0 left-0 z-40 flex flex-col
               bg-gradient-to-b from-[#0B5FA5] to-[#083f70]
               transition-[transform,width] duration-200 ease-in-out
               lg:static lg:z-auto"
        :class="[
            (!isMobile || mobileOpen) ? 'translate-x-0' : '-translate-x-full',
            (!desktopOpen && !isMobile) ? 'overflow-visible' : 'overflow-hidden'
        ]"
        :style="`width: ${isMobile ? '260px' : (desktopOpen ? '260px' : '72px')}`"
    >
        {{-- ── Header: logo + app name ── --}}
        <div class="flex items-center h-16 px-4 border-b border-white/10 shrink-0 gap-3 select-none">
            <x-brand-logo :mini="true" onerror="this.style.display='none'" />
            <div class="overflow-hidden transition-all duration-200"
                 :class="desktopOpen || isMobile ? 'opacity-100 max-w-[200px]' : 'opacity-0 max-w-0'">
                <div class="leading-tight whitespace-nowrap">
                    <x-brand-logo size="md" variant="dark" class="sidebar-text" />
                </div>
                <p class="sidebar-text-muted text-xs font-medium whitespace-nowrap mt-0.5">{{ config('sopacak.instansi') }}</p>
                <div class="w-[32px] h-[2px] bg-[#F7941D] rounded-[2px] mt-1" aria-hidden="true"></div>
            </div>
        </div>

        {{-- ── Navigation ── --}}
        <nav aria-label="Navigasi Utama"
             class="flex-1 px-2 py-3 space-y-4"
             :class="(!desktopOpen && !isMobile) ? 'overflow-visible' : 'overflow-y-auto sidebar-scroll'"
             x-effect="document.documentElement.toggleAttribute('data-sidebar-mini', !desktopOpen && !isMobile)">
            @php
                $userDraftCount = 0;
                $currentUser = auth()->user();
                if ($currentUser instanceof \App\Models\User) {
                    if ($currentUser->isTim()) {
                        if ($currentUser->hasAssignedTeam()) {
                            $teamIds = $currentUser->teamIds();
                            $userDraftCount = \Illuminate\Support\Facades\Cache::remember(
                                'sidebar_team_draft_count_'.implode('_', $teamIds),
                                30,
                                fn () => \App\Models\Sop::whereIn('owner_team_id', $teamIds)->where('status', 'draft')->count()
                            );
                        }
                    } elseif ($currentUser->isAdmin() || $currentUser->isPimpinan()) {
                        $userDraftCount = \Illuminate\Support\Facades\Cache::remember(
                            'sidebar_user_draft_count_'.$currentUser->id,
                            30,
                            fn () => \App\Models\Sop::where('user_id', $currentUser->id)->where('status', 'draft')->count()
                        );
                    }
                }

                $mainItems = [
                    ['route' => 'dashboard',   'icon' => 'home',                  'label' => 'Dashboard'],
                    ['route' => 'sop.index',   'icon' => 'document-text',         'label' => 'Daftar SOP'],
                    ['route' => 'sop.history', 'icon' => 'clock',                 'label' => 'Riwayat'],
                    ['route' => 'rekap',       'icon' => 'chart-bar',             'label' => 'Rekap'],
                ];
                $helpItems = [
                    ['route' => 'help',        'icon' => 'question-mark-circle',  'label' => 'Bantuan'],
                ];
                if ($currentUser?->isAdmin()) {
                    $helpItems[] = ['route' => 'admin.teams', 'icon' => 'user-group',  'label' => 'Kelola Tim'];
                    $helpItems[] = ['route' => 'admin.users', 'icon' => 'users',       'label' => 'Kelola Akun'];
                    $helpItems[] = ['route' => 'settings',    'icon' => 'cog-6-tooth', 'label' => 'Pengaturan'];
                }

                $isRiwayat = request()->routeIs('sop.history*', 'sop.riwayat*', 'sop.show.history*');
                $isSop = request()->routeIs('sop.*') && ! $isRiwayat;

                $checkItemActive = function (string $route) use ($isSop, $isRiwayat): bool {
                    return match ($route) {
                        'sop.index' => $isSop,
                        'sop.history' => $isRiwayat,
                        'settings' => request()->routeIs('settings*') && ! request()->routeIs('admin.teams*'),
                        default => request()->routeIs($route.'*'),
                    };
                };
            @endphp

            {{-- Kelompok: Utama --}}
            <div class="space-y-1 select-none">
                <div class="px-3 py-1 text-[11px] font-semibold sidebar-label uppercase tracking-wider transition-opacity duration-200"
                     :class="desktopOpen || isMobile ? 'opacity-100' : 'opacity-0 h-0 py-0 overflow-hidden'">
                    Utama
                </div>
                @foreach($mainItems as $item)
                    @php
                        $isActive = $checkItemActive($item['route']);
                        $isDaftarSop = ($item['route'] === 'sop.index');
                    @endphp
                    <a href="{{ route($item['route']) }}"
                       wire:navigate
                       data-tooltip="{{ $item['label'] }}"
                       data-tooltip-when="collapsed"
                       aria-label="{{ $item['label'] }}"
                       aria-current="{{ $isActive ? 'page' : 'false' }}"
                       :class="['sidebar-item', {{ $isActive ? "'is-active'" : "''" }}]"
                       class="sidebar-item group relative flex items-center h-11 rounded-[10px] gap-3 px-3
                              font-medium transition-colors duration-150 select-none
                              {{ $isActive ? 'is-active' : '' }}"
                    >
                        <div class="relative shrink-0 flex items-center justify-center">
                            <x-icon :name="$item['icon']" class="w-5 h-5 shrink-0" aria-hidden="true" focusable="false" />
                            @if($isDaftarSop && $userDraftCount > 0)
                                <span
                                    x-show="!desktopOpen && !isMobile"
                                    class="absolute -top-1 -right-1 w-[8px] h-[8px] bg-[#F7941D] rounded-full ring-2 ring-[#0B5FA5]"
                                    aria-hidden="true"
                                ></span>
                            @endif
                        </div>

                        <span class="truncate transition-all duration-200"
                              :class="desktopOpen || isMobile ? 'opacity-100 max-w-[180px]' : 'opacity-0 max-w-0 overflow-hidden'">
                            {{ $item['label'] }}
                        </span>

                        @if($isDaftarSop && $userDraftCount > 0)
                            <span
                                x-show="desktopOpen || isMobile"
                                class="ml-auto inline-flex items-center justify-center min-w-[20px] h-[20px] px-1.5 text-[11px] font-semibold text-white bg-[#F7941D] rounded-full leading-none shrink-0"
                            >
                                {{ $userDraftCount }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>

            {{-- Kelompok: Bantuan & Administrasi --}}
            <div class="space-y-1 pt-1 select-none">
                <div class="px-3 py-1 text-[11px] font-semibold sidebar-label uppercase tracking-wider transition-opacity duration-200"
                     :class="desktopOpen || isMobile ? 'opacity-100' : 'opacity-0 h-0 py-0 overflow-hidden'">
                    Bantuan
                </div>
                @foreach($helpItems as $item)
                    @php
                        $isActive = $checkItemActive($item['route']);
                    @endphp
                    <a href="{{ route($item['route']) }}"
                       wire:navigate
                       data-tooltip="{{ $item['label'] }}"
                       data-tooltip-when="collapsed"
                       aria-label="{{ $item['label'] }}"
                       aria-current="{{ $isActive ? 'page' : 'false' }}"
                       :class="['sidebar-item', {{ $isActive ? "'is-active'" : "''" }}]"
                       class="sidebar-item group relative flex items-center h-11 rounded-[10px] gap-3 px-3
                              font-medium transition-colors duration-150 select-none
                              {{ $isActive ? 'is-active' : '' }}"
                    >
                        <x-icon :name="$item['icon']" class="w-5 h-5 shrink-0" aria-hidden="true" focusable="false" />

                        <span class="truncate transition-all duration-200"
                              :class="desktopOpen || isMobile ? 'opacity-100 max-w-[180px]' : 'opacity-0 max-w-0 overflow-hidden'">
                            {{ $item['label'] }}
                        </span>
                    </a>
                @endforeach
            </div>
        </nav>

        {{-- ── Footer Sidebar ── --}}
        <div class="p-3 border-t border-white/10 shrink-0 text-center transition-all duration-200 select-none"
             :class="desktopOpen || isMobile ? 'opacity-100' : 'opacity-0 overflow-hidden py-1'">
            <p class="text-[11px] text-white/80 font-medium tracking-wide whitespace-nowrap">
                {{ config('sopacak.instansi') }}
            </p>
        </div>

    </aside>

    {{-- ══════════════════════════════════════
         MAIN AREA
    ═══════════════════════════════════════ --}}
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">

        {{-- ── TOPBAR ── --}}
        <header class="h-16 bg-surface border-b border-line shadow-sm
                       flex items-center gap-3 px-4 shrink-0 z-20">

            {{-- Hamburger --}}
            <button type="button"
                    @click="toggle()"
                    :aria-expanded="(isMobile ? mobileOpen : desktopOpen).toString()"
                    aria-controls="app-sidebar"
                    class="p-2 min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-lg text-muted hover:bg-surface-2 hover:text-body
                           transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-text
                           focus-visible:ring-offset-2 shrink-0 cursor-pointer"
                    aria-label="Buka/tutup sidebar">
                <x-icon name="bars-3" class="w-5 h-5" />
            </button>

            {{-- Page title --}}
            <div class="flex-1 text-base font-semibold text-body truncate">
                {{ $pageTitle }}
            </div>

            {{-- Font size switcher (A+) --}}
            <div x-data="{
                size: localStorage.getItem('fontSizePreference') || 'normal',
                setSize(newSize) {
                    this.size = newSize;
                    localStorage.setItem('fontSizePreference', newSize);
                    document.documentElement.setAttribute('data-font-size', newSize);
                },
                cycle() {
                    if (this.size === 'normal') this.setSize('large');
                    else if (this.size === 'large') this.setSize('xlarge');
                    else this.setSize('normal');
                }
            }" class="shrink-0">
                <button type="button"
                        @click="cycle()"
                        title="Ubah Ukuran Huruf {{ config('sopacak.nama') }} (A+)"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 min-h-[44px] rounded-lg bg-surface text-body hover:bg-surface-2 transition-colors border border-line text-sm font-semibold cursor-pointer focus:outline-none focus:ring-2 focus:ring-accent-text"
                        aria-label="Ubah ukuran huruf">
                    <span class="text-base font-bold">A</span><span class="text-xs font-bold text-accent-text">+</span>
                    <span class="hidden sm:inline text-xs font-medium text-muted" x-text="size === 'xlarge' ? 'Sangat Besar' : (size === 'large' ? 'Besar' : 'Normal')"></span>
                </button>
            </div>

            {{-- Theme switcher (Terang / Gelap / Ikuti perangkat) --}}
            <x-theme-switcher id="topbar-theme-switcher" />

            {{-- Avatar + dropdown --}}
            <div x-data="{ open: false }" class="relative shrink-0">
                <button type="button"
                        @click="open = !open"
                        :aria-expanded="open.toString()"
                        aria-haspopup="true"
                        @keydown.escape.window="open = false"
                        class="flex items-center gap-2.5 rounded-lg px-2.5 py-1.5 min-h-[44px]
                                hover:bg-surface-2 transition-colors duration-150
                                focus:outline-none focus:ring-2 focus:ring-accent-text focus:ring-offset-1 cursor-pointer">
                    @php
                        $topbarUser = auth()->user();
                        $topbarDisplayName = $topbarUser?->name ?? '';
                        $topbarTeamName = $topbarUser?->teamDisplayName() ?? '';
                        $topbarRoleLabel = $topbarUser?->roleLabel() ?? '';
                        $topbarSubLabel = ($topbarUser?->isTim() && $topbarTeamName !== '')
                            ? "{$topbarTeamName} · {$topbarRoleLabel}"
                            : $topbarRoleLabel;
                    @endphp
                    <div class="w-8 h-8 rounded-full bg-accent flex items-center justify-center
                                text-white font-semibold text-sm shrink-0">
                        {{ strtoupper(substr($topbarDisplayName ?: 'U', 0, 1)) }}
                    </div>
                    <div class="hidden sm:block text-left leading-tight">
                        <p class="text-sm font-semibold text-body">{{ $topbarDisplayName }}</p>
                        <p class="text-xs text-muted">{{ $topbarSubLabel }}</p>
                    </div>
                    <x-icon name="chevron-down" class="w-4 h-4 hidden sm:block text-muted" />
                </button>

                {{-- Dropdown --}}
                <div x-show="open"
                     x-transition:enter="transition ease-out duration-100"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-75"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     @click.outside="open = false"
                     class="absolute right-0 top-full mt-2 w-52 bg-surface rounded-xl
                            shadow-lg border border-line overflow-hidden z-50 divide-y divide-line"
                     style="display:none">
                    <div class="px-4 py-3 bg-surface-2">
                        <p class="text-sm font-semibold text-body">{{ $topbarDisplayName }}</p>
                        <p class="text-xs text-muted mt-0.5">{{ $topbarSubLabel }}</p>
                    </div>
                    <div class="py-1">
                        <a href="{{ route('profile') }}"
                           class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm font-medium
                                  text-body hover:bg-surface-2 transition-colors duration-150">
                            <x-icon name="pencil-square" class="w-4 h-4" />
                            Profil & Kata Sandi
                        </a>
                        <a href="{{ route('help') }}"
                           class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm font-medium
                                  text-body hover:bg-surface-2 transition-colors duration-150">
                            <x-icon name="question-mark-circle" class="w-4 h-4" />
                            Bantuan Penggunaan
                        </a>
                    </div>
                    <div class="py-1">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm font-medium
                                           text-danger-text hover:bg-danger-bg transition-colors duration-150">
                                <x-icon name="arrow-right-on-rectangle" class="w-4 h-4" />
                                Keluar dari {{ config('sopacak.nama') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        {{-- ── PAGE CONTENT ── --}}
        <main id="main-content" class="flex-1 overflow-y-auto" style="overflow-anchor: none;">
            <div class="p-4 sm:p-6 max-w-[1400px] mx-auto">
                @if (auth()->user()?->isUnassignedTim())
                    <div role="alert" class="mb-5 p-4 rounded-xl bg-warning-bg border border-[var(--warning-border)] text-warning-text flex items-center gap-3 shadow-xs">
                        <x-icon name="exclamation-triangle" class="w-5 h-5 text-warning-text shrink-0" />
                        <p class="text-sm font-semibold">Akun Anda belum dihubungkan ke tim kerja. Hubungi admin.</p>
                    </div>
                @endif
                {{ $slot }}
            </div>
        </main>
    </div>

</div>

@livewireScripts
<script>
    document.addEventListener('livewire:init', () => {
        Livewire.hook('request', ({ fail }) => {
            fail(({ status, preventDefault }) => {
                if (status === 419) {
                    preventDefault();
                    alert('Sesi Anda berakhir, silakan masuk kembali. Draf yang sudah tersimpan otomatis tidak hilang.');
                    window.location.href = "{{ route('login') }}";
                }
            });
        });
    });
</script>
<div x-data="globalTooltip()" x-cloak
     @mouseover.window="show($event)" @mouseout.window="hide($event)"
     @focusin.window="show($event)" @focusout.window="hide()"
     @keydown.escape.window="hide()" @scroll.window.passive="hide()" @resize.window="hide()">
    <div x-show="visible" x-transition.opacity.duration.120ms
         :style="`left:${x}px; top:${y}px`"
         class="fixed z-[9999] pointer-events-none -translate-y-1/2 px-2.5 py-1.5 rounded-lg bg-surface text-body border border-line text-xs font-semibold shadow-lg whitespace-nowrap"
         role="tooltip">
        <span x-text="text"></span>
        <span class="absolute right-full top-1/2 -translate-y-1/2 border-4 border-transparent border-r-[var(--surface)]"></span>
    </div>
</div>
</body>
</html>
