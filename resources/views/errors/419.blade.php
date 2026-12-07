<!DOCTYPE html>
<html lang="id" data-theme="light" data-theme-pref="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sesi Berakhir | {{ config('sopacak.nama') }}</title>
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
<body class="bg-page font-sans antialiased text-body min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-surface rounded-3xl shadow-xl border border-line p-8 text-center space-y-6">
        <div class="w-16 h-16 rounded-2xl bg-accent-muted text-accent-text flex items-center justify-center mx-auto border border-accent shadow-2xs">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>

        <div class="space-y-2">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-accent-muted text-accent-text border border-accent">
                Sesi Habis &bull; Kode 419
            </span>
            <h1 class="text-2xl font-bold text-body tracking-tight">Sesi Anda Berakhir</h1>
            <p class="text-sm text-muted leading-relaxed">
                Sesi Anda berakhir, silakan masuk kembali. Jangan khawatir, draf SOP yang sudah tersimpan otomatis tetap aman dan tidak hilang.
            </p>
        </div>

        <div class="space-y-3 pt-2">
            <a href="{{ route('login') }}"
               class="btn-primary w-full justify-center py-3 min-h-[44px] rounded-xl text-sm cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                <span>Masuk Kembali ke {{ config('sopacak.nama') }}</span>
            </a>
            <a href="{{ route('dashboard') }}"
               class="inline-flex items-center justify-center gap-2 w-full px-4 py-2.5 rounded-xl border border-line-strong hover:bg-surface-2 text-body font-medium text-xs transition-colors">
                <span>Kembali ke Halaman Utama</span>
            </a>
        </div>

        <p class="text-xs text-muted">
            {{ config('sopacak.nama') }} &bull; {{ config('sopacak.instansi') }}
        </p>
    </div>
</body>
</html>
