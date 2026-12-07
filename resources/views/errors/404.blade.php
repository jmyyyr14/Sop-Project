<!DOCTYPE html>
<html lang="id" data-theme="light" data-theme-pref="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Halaman Tidak Ditemukan | {{ config('sopacak.nama') }}</title>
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
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>

        <div class="space-y-2">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-accent-muted text-accent-text border border-accent">
                Kode 404 &bull; Tidak Ditemukan
            </span>
            <h1 class="text-2xl font-bold text-body tracking-tight">Halaman Tidak Ditemukan</h1>
            <p class="text-sm text-muted leading-relaxed">
                Tautan yang Anda tuju atau dokumen SOP yang dicari tidak ditemukan. Mungkin alamat telah berubah atau dokumen telah dipindahkan.
            </p>
        </div>

        <div class="pt-2">
            <a href="{{ route('dashboard') }}"
               class="btn-primary w-full justify-center py-3 min-h-[44px] rounded-xl text-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Kembali ke Dashboard</span>
            </a>
        </div>

        <p class="text-xs text-muted">
            {{ config('sopacak.nama') }} &bull; {{ config('sopacak.instansi') }}
        </p>
    </div>
</body>
</html>
