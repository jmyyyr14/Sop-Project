<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Masuk' }} | {{ config('sopacak.nama') }}</title>
    <meta name="description"
        content="{{ config('sopacak.nama') }} — {{ config('sopacak.kepanjangan') }} ({{ config('sopacak.instansi') }})">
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
                    resolved = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ?
                        'dark' : 'light';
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

<body class="font-sans antialiased min-h-screen bg-page text-body flex items-center justify-center p-4 lg:p-8 relative">

    {{-- Pemilih Tema di Pojok Kanan Atas --}}
    <div class="fixed top-4 right-4 z-40">
        <x-theme-switcher id="guest-theme-switcher" />
    </div>

    <div
        class="w-full max-w-4xl bg-surface rounded-3xl shadow-xl overflow-hidden border border-line flex flex-col lg:flex-row min-h-[520px]">

        {{-- Panel Kiri (Biru BPS) --}}
        <div
            class="lg:w-1/2 bg-gradient-to-br from-bps-primary to-bps-primary-dark p-8 lg:p-12 text-white flex flex-col justify-between relative overflow-hidden">
            {{-- Pola geometris halus --}}
            <div class="absolute -top-16 -left-16 w-56 h-56 rounded-full bg-surface/5 pointer-events-none"></div>
            <div class="absolute -bottom-20 -right-20 w-72 h-72 rounded-full bg-surface/5 pointer-events-none"></div>
            <div
                class="absolute inset-0 bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:24px_24px] opacity-10 pointer-events-none">
            </div>

            <div class="relative z-10">
                <div
                    class="w-20 h-20 rounded-2xl bg-surface/10 backdrop-blur-xs border border-white/20 flex items-center justify-center p-3 shadow-md mb-8">
                    <img src="{{ asset('images/logo-bps.png') }}" alt="Logo BPS" class="w-14 h-14 object-contain"
                        onerror="this.outerHTML='<span class=\'text-white font-black text-2xl tracking-wider\'>BPS</span>'">
                </div>

                <h1 class="mb-2">
                    <x-brand-logo size="lg" variant="dark" />
                </h1>
                <p class="text-white/95 text-base font-semibold leading-snug mb-3">
                    {{ config('sopacak.kepanjangan') }}
                </p>
                <p class="text-blue-100/90 text-sm leading-relaxed">
                    {{ config('sopacak.tagline') }}
                </p>
            </div>

            <div class="relative z-10 pt-8 border-t border-white/15 mt-8">
                <p class="text-xs text-blue-200/80 font-medium">
                    {{ config('sopacak.instansi') }}
                </p>
            </div>
        </div>

        {{-- Panel Kanan (Formulir Login) --}}
        <div class="lg:w-1/2 p-8 lg:p-12 flex flex-col justify-center bg-surface">
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-body tracking-tight">Masuk ke {{ config('sopacak.nama') }}</h2>
                <p class="text-sm text-muted mt-1">Gunakan akun resmi Anda untuk melanjutkan</p>
            </div>

            {{ $slot }}

            <div class="mt-8 pt-6 border-t border-line text-center">
                <p class="text-xs text-muted">
                    &copy; {{ date('Y') }} {{ config('sopacak.instansi') }}
                </p>
            </div>
        </div>

    </div>

    @livewireScripts
</body>

</html>
