<div class="space-y-6 pb-12 max-w-[1400px] mx-auto">

    {{-- ══════════════════════════════════════
         HEADER HALAMAN & BREADCRUMB
    ═══════════════════════════════════════ --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            {{-- Breadcrumb --}}
            <nav class="flex items-center gap-1.5 text-xs text-muted mb-1" aria-label="Breadcrumb">
                <a href="{{ route('dashboard') }}" wire:navigate
                    class="hover:text-body transition-colors">Dashboard</a>
                <span>/</span>
                <span class="text-body font-semibold">Rekap SOP</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-body tracking-tight">
                Rekap SOP
            </h1>
            <p class="text-xs sm:text-sm text-muted mt-0.5">
                Monitoring dan agregasi distribusi SOP berdasarkan tahun pembuatan
            </p>
        </div>

        {{-- Aksi Dokumen: Cetak, Unduh PDF, Unduh CSV & Opsi Tanda Tangan --}}
        <div class="flex flex-col sm:items-end gap-1.5 shrink-0">
            <div class="flex flex-wrap items-center gap-2">
                {{-- Kotak Centang Sertakan Tanda Tangan --}}
                <label
                    class="inline-flex items-center gap-1.5 cursor-pointer text-xs text-body select-none bg-surface-2 px-2.5 py-2 rounded-lg border border-line hover:bg-surface transition-colors"
                    title="Sertakan blok tanda tangan pejabat pengesah pada cetak dan PDF">
                    <input type="checkbox" wire:model.live="includeTtd"
                        class="rounded border-line-strong text-accent focus:ring-accent w-3.5 h-3.5">
                    <span class="font-medium">Sertakan tanda tangan</span>
                </label>

                {{-- Tombol Unduh CSV --}}
                <button type="button" wire:click="downloadCsv" wire:loading.attr="disabled"
                    class="btn-secondary text-xs sm:text-sm px-3 py-2 inline-flex items-center gap-2 cursor-pointer shadow-2xs"
                    title="Unduh data matriks ke format CSV">
                    <x-icon name="arrow-down-tray" class="w-4 h-4" />
                    <span wire:loading.remove wire:target="downloadCsv">Unduh CSV</span>
                    <span wire:loading wire:target="downloadCsv">Menyiapkan...</span>
                </button>

                {{-- Tombol Cetak Dokumen Resmi --}}
                <a href="{{ route('rekap.print', ['dari' => $tahunMulai, 'sampai' => $tahunSampai, 'kategori' => $kategori, 'ttd' => $includeTtd ? 1 : 0, 'auto' => 1]) }}"
                    target="_blank" rel="noopener"
                    class="btn-secondary text-xs sm:text-sm px-3.5 py-2 inline-flex items-center gap-2 cursor-pointer shadow-2xs"
                    title="Buka dokumen resmi siap cetak di tab baru">
                    <x-icon name="printer" class="w-4 h-4" />
                    <span>Cetak</span>
                </a>

                {{-- Tombol Unduh PDF Resmi --}}
                @if (\App\Services\BrowsershotResolver::isAvailable())
                    <a href="{{ route('rekap.pdf', ['dari' => $tahunMulai, 'sampai' => $tahunSampai, 'kategori' => $kategori, 'ttd' => $includeTtd ? 1 : 0]) }}"
                        class="btn-primary text-xs sm:text-sm px-3.5 py-2 inline-flex items-center gap-2 cursor-pointer shadow-xs"
                        title="Unduh PDF. Jika PDF otomatis tidak tersedia, dialog cetak akan terbuka (pilih Simpan sebagai PDF).">
                        <x-icon name="arrow-down-tray" class="w-4 h-4" />
                        <span>Unduh PDF</span>
                    </a>
                @else
                    <button type="button" disabled
                        class="btn-primary text-xs sm:text-sm px-3.5 py-2 inline-flex items-center gap-2 opacity-50 cursor-not-allowed shadow-none"
                        title="PDF otomatis tidak tersedia di server ini. Gunakan tombol Cetak lalu pilih Simpan sebagai PDF.">
                        <x-icon name="arrow-down-tray" class="w-4 h-4" />
                        <span>Unduh PDF</span>
                    </button>
                @endif
            </div>

            {{-- Teks Bantu Kecil --}}
            <span class="text-[11px] text-muted">
                Untuk hasil terbaik gunakan <strong>Unduh PDF</strong>.
            </span>
        </div>
    </div>

    {{-- ══════════════════════════════════════
         KARTU FILTER RENTANG TAHUN & KATEGORI
    ═══════════════════════════════════════ --}}
    <div class="card p-4 sm:p-5">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            {{-- Filter Tahun Mulai --}}
            <div>
                <label for="filter-tahun-mulai" class="block text-xs font-semibold text-body mb-1.5">
                    Tahun Mulai
                </label>
                <select id="filter-tahun-mulai" wire:model.live="tahunMulai"
                    class="form-input text-xs sm:text-sm rounded-lg py-2">
                    @foreach ($yearsAvailable as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Tahun Sampai --}}
            <div>
                <label for="filter-tahun-sampai" class="block text-xs font-semibold text-body mb-1.5">
                    Tahun Sampai
                </label>
                <select id="filter-tahun-sampai" wire:model.live="tahunSampai"
                    class="form-input text-xs sm:text-sm rounded-lg py-2">
                    @foreach ($yearsAvailable as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Kategori --}}
            <div>
                <label for="filter-kategori" class="block text-xs font-semibold text-body mb-1.5">
                    Kategori SOP
                </label>
                <select id="filter-kategori" wire:model.live="kategori"
                    class="form-input text-xs sm:text-sm rounded-lg py-2">
                    <option value="semua">Semua Kategori</option>
                    <option value="reguler">Teknis & Non Teknis (Reguler)</option>
                    <option value="inovasi">SOP Inovasi</option>
                </select>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════
         4 KARTU RINGKASAN ANGKA UNTUK RENTANG TERPILIH
    ═══════════════════════════════════════ --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 print:grid-cols-4 print:gap-3">
        {{-- Card 1: Total SOP --}}
        <div
            class="bg-surface rounded-xl p-4 shadow-xs border border-line flex flex-col justify-between">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider">Total SOP</span>
            <p class="text-2xl sm:text-3xl font-extrabold text-body tracking-tight mt-2 tabular-nums">
                {{ number_format($summary['total']) }}
            </p>
            <span class="text-[11px] text-muted mt-1">Rentang {{ $tahunMulai }} &ndash; {{ $tahunSampai }}</span>
        </div>

        {{-- Card 2: Final --}}
        <div
            class="bg-surface rounded-xl p-4 shadow-xs border border-line flex flex-col justify-between border-l-4 border-l-bps-green">
            <span class="text-xs font-semibold text-success-text uppercase tracking-wider">SOP Final</span>
            <p class="text-2xl sm:text-3xl font-extrabold text-success-text tracking-tight mt-2 tabular-nums">
                {{ number_format($summary['final']) }}
            </p>
            <span class="text-[11px] text-muted mt-1">
                {{ $summary['total'] > 0 ? round(($summary['final'] / $summary['total']) * 100) : 0 }}% dari total
            </span>
        </div>

        {{-- Card 3: Draft --}}
        <div
            class="bg-surface rounded-xl p-4 shadow-xs border border-line flex flex-col justify-between border-l-4 border-l-orange">
            <span class="text-xs font-semibold text-warning-text uppercase tracking-wider">SOP Draft</span>
            <p class="text-2xl sm:text-3xl font-extrabold text-orange tracking-tight mt-2 tabular-nums">
                {{ number_format($summary['draft']) }}
            </p>
            <span class="text-[11px] text-muted mt-1">
                {{ $summary['total'] > 0 ? round(($summary['draft'] / $summary['total']) * 100) : 0 }}% dari total
            </span>
        </div>

        {{-- Card 4: Revisi --}}
        <div
            class="bg-surface rounded-xl p-4 shadow-xs border border-line flex flex-col justify-between border-l-4 border-l-accent">
            <span class="text-xs font-semibold text-accent-text uppercase tracking-wider">Revisi Dicatat</span>
            <p class="text-2xl sm:text-3xl font-extrabold text-accent-text tracking-tight mt-2 tabular-nums">
                {{ number_format($summary['revisi']) }}
            </p>
            <span class="text-[11px] text-muted mt-1">Revisi &amp; Pemulihan</span>
        </div>
    </div>

    {{-- ══════════════════════════════════════
         GRAFIK PER TAHUN (Komponen Blade Bersama <x-rekap-chart>)
    ═══════════════════════════════════════ --}}
    <div class="card p-5 space-y-3.5 print:break-inside-avoid print:shadow-none">
        <div class="flex items-center justify-between border-b border-line pb-2.5">
            <div>
                <h2 class="text-base sm:text-lg font-bold text-body tracking-tight">
                    Grafik Perkembangan SOP
                </h2>
                <p class="text-xs text-muted">
                    Distribusi jumlah SOP final dan draft pada rentang tahun {{ $tahunMulai }} &ndash;
                    {{ $tahunSampai }}
                </p>
            </div>
        </div>

        <div class="w-full pt-2">
            <x-rekap-chart :data="$chartData" :height="230" />
        </div>
    </div>

    {{-- ══════════════════════════════════════
         MATRIKS TIM × TAHUN
    ═══════════════════════════════════════ --}}
    <div class="card p-5 space-y-3.5 print:break-inside-avoid print:shadow-none">
        <div class="flex items-center justify-between border-b border-line pb-2.5">
            <div>
                <h2 class="text-base sm:text-lg font-bold text-body tracking-tight">
                    Matriks Tim &times; Tahun
                </h2>
                <p class="text-xs text-muted">
                    Jumlah SOP per tim kerja dan tahun pembuatan (klik angka untuk membuka daftar SOP terkait)
                </p>
            </div>
            <div class="text-xs text-muted font-medium hidden sm:block print:hidden">
                Gulir horizontal bila kolom meluas &rarr;
            </div>
        </div>

        {{-- Tabel Matriks Responsif dengan Sticky Header & Sticky Kolom Tim --}}
        <div class="overflow-x-auto relative rounded-xl border border-line">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-surface-2 border-b border-line text-muted">
                        {{-- Header Kolom Tim (Sticky Kiri) --}}
                        <th scope="col"
                            class="sticky left-0 bg-surface-2 z-30 py-3 px-4 font-bold text-body border-r border-line min-w-[200px] shadow-xs">
                            Bagian / Tim Kerja
                        </th>

                        {{-- Header Kolom per Tahun --}}
                        @foreach ($matrix['years'] as $yr)
                            @php $isCurr = ($yr === (int) date('Y')); @endphp
                            <th scope="col"
                                class="py-3 px-3 text-center font-bold min-w-[80px] {{ $isCurr ? 'text-accent-text bg-accent-muted font-extrabold' : 'text-body' }}">
                                <span>{{ $yr }}</span>
                                @if ($isCurr)
                                    <span
                                        class="block text-[9px] text-accent-text font-bold uppercase tracking-tight">berjalan</span>
                                @endif
                            </th>
                        @endforeach

                        {{-- Header Kolom Jumlah --}}
                        <th scope="col"
                            class="py-3 px-4 text-center font-extrabold text-body bg-surface-2 min-w-[90px] border-l border-line">
                            Jumlah
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($matrix['rows'] as $row)
                        @php
                            $isInovasi = $row['id'] === 'inovasi';
                            $isUnassigned = $row['id'] === 'none';
                        @endphp
                        <tr
                            class="hover:bg-surface-2 transition-colors {{ $isInovasi ? 'bg-warning-bg/30' : ($isUnassigned ? 'bg-surface-2/60' : '') }}">
                            {{-- Nama Tim (Sticky Kiri) --}}
                            <td class="sticky left-0 bg-surface z-20 py-2.5 px-4 font-medium text-body border-r border-line shadow-xs truncate max-w-[240px]"
                                title="{{ $row['nama'] }}">
                                <div class="flex items-center gap-2">
                                    @if ($isInovasi)
                                        <x-icon name="light-bulb" class="w-4 h-4 text-orange shrink-0" />
                                    @elseif ($isUnassigned)
                                        <x-icon name="folder-minus" class="w-4 h-4 text-muted shrink-0" />
                                    @else
                                        <span class="w-2 h-2 rounded-full bg-accent shrink-0"></span>
                                    @endif
                                    <span class="truncate">{{ $row['clean_nama'] }}</span>
                                </div>
                            </td>

                            {{-- Nilai Angka per Tahun --}}
                            @foreach ($matrix['years'] as $yr)
                                @php
                                    $val = $row['counts'][$yr] ?? 0;
                                    $isCurr = $yr === (int) date('Y');
                                    $urlParams = ['tahun' => $yr];
                                    if ($row['kategori'] === 'inovasi') {
                                        $urlParams['kategori'] = 'inovasi';
                                    } else {
                                        $urlParams['kategori'] = 'reguler';
                                        if ($row['tim_param'] !== null) {
                                            $urlParams['tim'] = $row['tim_param'];
                                        }
                                    }
                                @endphp
                                <td class="py-2.5 px-3 text-center tabular-nums {{ $isCurr ? 'bg-accent-muted/35' : '' }}">
                                    @if ($val > 0)
                                        <a href="{{ route('sop.index', $urlParams) }}" wire:navigate
                                            class="inline-block px-2 py-0.5 rounded-md font-semibold text-accent-text bg-accent-muted hover:bg-accent hover:text-on-accent transition-colors cursor-pointer"
                                            title="Lihat {{ $val }} SOP {{ $row['clean_nama'] }} ({{ $yr }})">
                                            {{ $val }}
                                        </a>
                                    @else
                                        <span class="text-muted font-normal select-none">&mdash;</span>
                                    @endif
                                </td>
                            @endforeach

                            {{-- Jumlah per Baris --}}
                            @php
                                $rowUrlParams = [];
                                if ($row['kategori'] === 'inovasi') {
                                    $rowUrlParams['kategori'] = 'inovasi';
                                } else {
                                    $rowUrlParams['kategori'] = 'reguler';
                                    if ($row['tim_param'] !== null) {
                                        $rowUrlParams['tim'] = $row['tim_param'];
                                    }
                                }
                            @endphp
                            <td
                                class="py-2.5 px-4 text-center font-bold text-body bg-surface-2/60 border-l border-line tabular-nums">
                                @if ($row['total'] > 0)
                                    <a href="{{ route('sop.index', $rowUrlParams) }}" wire:navigate
                                        class="inline-block px-2 py-0.5 rounded-md font-bold text-body hover:text-accent-text hover:underline"
                                        title="Lihat semua {{ $row['total'] }} SOP {{ $row['clean_nama'] }}">
                                        {{ $row['total'] }}
                                    </a>
                                @else
                                    <span class="text-muted font-normal select-none">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($matrix['years']) + 2 }}" class="py-6 text-center text-muted">
                                Tidak ada data untuk kriteria rentang dan kategori ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    {{-- Baris Terakhir: Jumlah per Tahun --}}
                    <tr class="bg-surface-2 border-t-2 border-line-strong font-bold text-body">
                        <td
                            class="sticky left-0 bg-surface-2 z-20 py-3 px-4 font-bold text-body border-r border-line shadow-xs">
                            Jumlah
                        </td>
                        @foreach ($matrix['years'] as $yr)
                            @php
                                $colTotal = $matrix['totals_per_year'][$yr] ?? 0;
                                $isCurr = $yr === (int) date('Y');
                            @endphp
                            <td class="py-3 px-3 text-center tabular-nums {{ $isCurr ? 'bg-accent-muted text-accent-text' : '' }}">
                                @if ($colTotal > 0)
                                    <a href="{{ route('sop.index', ['tahun' => $yr, 'kategori' => $kategori === 'semua' ? 'reguler' : $kategori]) }}"
                                        wire:navigate
                                        class="font-extrabold hover:text-accent-text hover:underline cursor-pointer">
                                        {{ $colTotal }}
                                    </a>
                                @else
                                    <span class="text-muted font-normal">&mdash;</span>
                                @endif
                            </td>
                        @endforeach
                        <td
                            class="py-3 px-4 text-center text-base font-extrabold text-accent-text bg-surface-2 border-l border-line-strong tabular-nums">
                            {{ $matrix['grand_total'] }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Catatan Kaki Kecil --}}
        <p class="text-[11px] sm:text-xs text-muted mt-2 italic leading-relaxed">
            * Tahun dihitung dari Tgl Pembuatan pada cover SOP. SOP yang belum bertanggal dihitung berdasarkan tahun
            dibuat di aplikasi.
        </p>
    </div>

    {{-- Gaya CSS Khusus Cetak A4 Landscape --}}
    <style>
        @media print {
            @page {
                size: A4 landscape;
                margin: 10mm;
            }

            body {
                background: white !important;
                color: black !important;
                font-size: 11px !important;
            }

            aside,
            header,
            nav,
            .print\:hidden,
            [role="navigation"] {
                display: none !important;
            }

            main,
            .flex-1 {
                overflow: visible !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            table {
                page-break-inside: auto !important;
                width: 100% !important;
            }

            tr {
                page-break-inside: avoid !important;
                page-break-after: auto !important;
            }

            td,
            th {
                padding: 6px 8px !important;
                font-size: 10px !important;
            }

            .sticky {
                position: static !important;
            }
        }
    </style>
</div>
