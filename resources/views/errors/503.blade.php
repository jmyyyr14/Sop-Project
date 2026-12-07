<!DOCTYPE html>
<html lang="id" data-theme="light" data-theme-pref="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pemeliharaan Sistem | {{ config('sopacak.nama') }}</title>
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
        <div class="w-16 h-16 rounded-2xl bg-purple-bg text-purple-text flex items-center justify-center mx-auto border border-purple-border shadow-2xs">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        </div>

        <div class="space-y-2">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-purple-bg text-purple-text border border-purple-border">
                Kode 503 &bull; Pemeliharaan
            </span>
            <h1 class="text-2xl font-bold text-body tracking-tight">Layanan Sedang Pemeliharaan</h1>
            <p class="text-sm text-muted leading-relaxed">
                {{ config('sopacak.nama') }} {{ config('sopacak.instansi') }} sedang dalam proses pemeliharaan berkala untuk peningkatan kinerja dan keandalan sistem. Silakan kembali dalam beberapa menit.
            </p>
        </div>

        <div class="pt-2">
            <button onclick="window.location.reload()"
                    type="button"
                    class="btn-primary w-full justify-center py-3 min-h-[44px] rounded-xl text-sm cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Muat Ulang Halaman</span>
            </button>
        </div>

        <p class="text-xs text-muted">
            {{ config('sopacak.nama') }} &bull; {{ config('sopacak.instansi') }}
        </p>
    </div>
</body>
</html>
