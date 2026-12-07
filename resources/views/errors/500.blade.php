<!DOCTYPE html>
<html lang="id" data-theme="light" data-theme-pref="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kendala Sistem | {{ config('sopacak.nama') }}</title>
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
        <div class="w-16 h-16 rounded-2xl bg-danger-bg text-danger-text flex items-center justify-center mx-auto border border-danger-border shadow-2xs">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        </div>

        <div class="space-y-2">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-danger-bg text-danger-text border border-danger-border">
                Kode 500 &bull; Kendala Server
            </span>
            <h1 class="text-2xl font-bold text-body tracking-tight">Terjadi Kendala pada Sistem</h1>
            <p class="text-sm text-muted leading-relaxed">
                Mohon maaf, sistem sedang mengalami kendala sementara saat memproses permintaan Anda. Data yang telah tersimpan tetap aman. Silakan muat ulang atau coba kembali beberapa saat lagi.
            </p>
        </div>

        <div class="space-y-3 pt-2">
            <button onclick="window.location.reload()"
                    type="button"
                    class="btn-primary w-full justify-center py-3 min-h-[44px] rounded-xl text-sm cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Muat Ulang Halaman</span>
            </button>
            <a href="{{ route('dashboard') }}"
               class="inline-flex items-center justify-center gap-2 w-full px-4 py-2.5 rounded-xl border border-line-strong hover:bg-surface-2 text-body font-medium text-xs transition-colors">
                <span>Kembali ke Dashboard</span>
            </a>
        </div>

        <p class="text-xs text-muted">
            {{ config('sopacak.nama') }} &bull; {{ config('sopacak.instansi') }}
        </p>
    </div>
</body>
</html>
