<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light" data-theme-pref="light">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('sopacak.nama') }} &mdash; {{ config('sopacak.instansi') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo-bps.png') }}">
        <script>
            (function () {
                try {
                    var pref = localStorage.getItem('sopacak-theme') || 'light';
                    if (pref !== 'light' && pref !== 'dark' && pref !== 'system') pref = 'light';
                    var resolved = pref === 'system'
                        ? (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
                        : pref;
                    document.documentElement.setAttribute('data-theme', resolved);
                    document.documentElement.setAttribute('data-theme-pref', pref);
                    document.documentElement.style.colorScheme = resolved;
                } catch (e) {}
            })();
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="antialiased font-sans bg-page text-body min-h-screen flex flex-col items-center justify-center p-6">
        <div class="max-w-lg w-full bg-surface border border-line rounded-2xl shadow-lg p-8 text-center space-y-6">
            <img src="{{ asset('images/logo-bps.png') }}" alt="Logo BPS" class="w-16 h-16 mx-auto object-contain">
            <div class="space-y-2">
                <h1 class="text-2xl font-bold text-body">{{ config('sopacak.nama') }}</h1>
                <p class="text-sm text-muted">{{ config('sopacak.kepanjangan') }}</p>
                <p class="text-xs text-muted">{{ config('sopacak.instansi') }}</p>
            </div>
            @if (Route::has('login'))
                <livewire:welcome.navigation />
            @endif
        </div>
    </body>
</html>
