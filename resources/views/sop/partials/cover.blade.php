@php
    $getVal = function($key, $default = null) use ($data) {
        if (is_array($data)) {
            return $data[$key] ?? $default;
        }
        return $data->{$key} ?? $default;
    };

    $formatDate = function($val) {
        if (empty($val)) return '........................................';
        try {
            $dt = \Carbon\Carbon::parse($val)->locale('id');
            return $dt->isoFormat('D MMMM Y');
        } catch (\Throwable $e) {
            return $val ?: '........................................';
        }
    };

    $getList = function($key) use ($getVal) {
        $val = $getVal($key);
        if (is_string($val)) {
            $decoded = json_decode($val, true);
            if (is_array($decoded)) $val = $decoded;
            else $val = array_filter(array_map('trim', explode("\n", $val)));
        }
        if (!is_array($val)) $val = [];
        return array_values(array_filter($val, fn($item) => $item !== null && trim((string)$item) !== ''));
    };

    $bagianTimKerja      = \App\Support\Cover::namaTimTampil((string) ($getVal('bagian_tim_kerja') ?? ''));
    $namaSop             = $getVal('nama_sop');
    $tglPembuatan        = $getVal('tgl_pembuatan');
    $tglRevisi           = $getVal('tgl_revisi');
    $tglEfektif          = $getVal('tgl_efektif');
    if ($data instanceof \App\Models\Sop) {
        $nomorSop = \App\Services\SopNumberService::format($data);
    } else {
        $rawNomor = $getVal('nomor_sop');
        if (! empty($rawNomor)) {
            $nomorSop = $rawNomor;
        } else {
            $tempSop = new \App\Models\Sop([
                'tgl_pembuatan' => $tglPembuatan,
                'nomor_urut' => $getVal('nomor_urut'),
                'nomor_tahun' => $getVal('nomor_tahun'),
                'nomor_kode' => $getVal('nomor_kode'),
                'current_version' => $getVal('current_version', 1),
            ]);
            $nomorSop = \App\Services\SopNumberService::format($tempSop);
        }
    }
    $pengesahJabatan     = $getVal('pengesah_jabatan', 'Kepala BPS Kabupaten Bangka Barat');
    $pengesahNama        = $getVal('pengesah_nama');
    $pengesahNip         = $getVal('pengesah_nip');

    $dasarHukum          = $getList('dasar_hukum');
    $kualifikasiPelaksana= $getList('kualifikasi_pelaksana');
    $keterkaitan         = $getList('keterkaitan');
    $peralatan           = $getList('peralatan');
    $peringatan          = $getList('peringatan');
    $pencatatanPendataan = $getList('pencatatan_pendataan');
    $kelasKepadatan      = \App\Support\Cover::kelasKepadatanDaftar(
        $dasarHukum,
        $kualifikasiPelaksana,
        $keterkaitan,
        $peralatan,
        $peringatan,
        $pencatatanPendataan
    );

    $embedLogoBase64 = (bool) ($embedLogoBase64 ?? false);
    if ($embedLogoBase64) {
        if (empty($GLOBALS['__sop_logo_base64'])) {
            $logoPath = public_path('images/logo-bps.png');
            $GLOBALS['__sop_logo_base64'] = file_exists($logoPath)
                ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
                : asset('images/logo-bps.png');
        }
        $logoSrc = $GLOBALS['__sop_logo_base64'];
    } else {
        $logoSrc = asset('images/logo-bps.png');
    }
@endphp

<style>
@page {
    size: A4 landscape;
    margin: 10mm;
}

*, *:before, *:after {
    box-sizing: border-box;
}

.sop-cover-sheet {
    box-sizing: border-box;
    width: 277mm;
    min-height: 188mm;
    height: 188mm;
    margin: 0 auto;
    background: #ffffff;
    color: #000000;
    font-family: Arial, "Liberation Sans", Helvetica, sans-serif;
    font-size: 9pt;
    line-height: 1.25;
    border: 1px solid #000000;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    position: relative;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.sop-cover-sheet::after {
    content: "";
    position: absolute;
    top: 0;
    bottom: 0;
    left: 50%;
    width: 0;
    border-left: 1px solid #000000;
    z-index: 10;
    pointer-events: none;
}

/* Tabel Bagian Atas: Kiri Logo (50%), Kanan Info (50%) */
.sop-cover-top-table {
    width: 100%;
    table-layout: fixed;
    border-collapse: separate !important;
    border-spacing: 0 !important;
    border: none !important;
    height: 75mm;
    max-height: 75mm;
    box-sizing: border-box;
}

.sop-cover-left-cell {
    width: 50%;
    height: 75mm;
    border: none !important;
    padding: 10px 14px !important;
    vertical-align: middle;
    box-sizing: border-box;
}

.sop-cover-left-content {
    --sop-instansi-gap: 7mm;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    text-align: center;
    width: 100%;
    height: 100%;
    box-sizing: border-box;
}

.sop-logo-img {
    height: 90px;
    width: auto;
    object-fit: contain;
    display: block;
    margin-bottom: 14px;
}

.sop-instansi-text {
    text-align: center;
    line-height: 1.25;
}

.sop-instansi-block {
    margin: var(--sop-instansi-gap) 0;
}

.sop-instansi-title {
    font-weight: bold;
    font-style: italic;
    font-size: 11pt;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.sop-instansi-sub {
    font-weight: bold;
    font-style: italic;
    font-size: 10.5pt;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-top: 1px;
}

.sop-bagian-text {
    font-weight: bold;
    font-size: 9pt;
    text-transform: uppercase;
    text-align: center;
    line-height: 1.3;
}

/* Tabel Info Bagian Kanan (CSS Grid penuh setinggi 75mm) */
.sop-cover-right-cell {
    width: 50%;
    height: 75mm;
    padding: 0 !important;
    border: none !important;
    vertical-align: top;
    box-sizing: border-box;
}

.sop-cover-meta-grid {
    display: grid;
    grid-template-rows: 6.5mm 6.5mm 6.5mm 6.5mm minmax(26mm, 1fr) auto;
    width: 100%;
    height: 75mm;
    box-sizing: border-box;
}

.sop-meta-row {
    display: grid;
    grid-template-columns: 32% 20px minmax(0, 1fr);
    border-bottom: 1px solid #000000 !important;
    box-sizing: border-box;
    min-height: 0;
}

.sop-meta-row:last-child {
    border-bottom: none !important;
}

.sop-row-fixed {
    height: 6.5mm;
    max-height: 6.5mm;
}

.sop-row-fixed .sop-meta-label,
.sop-row-fixed .sop-meta-sep,
.sop-row-fixed .sop-meta-val {
    display: flex;
    align-items: center;
    font-size: 8.5pt;
    box-sizing: border-box;
}

.sop-meta-label {
    font-weight: bold;
    font-size: 9pt !important;
    text-transform: uppercase;
    white-space: nowrap;
    padding: 2px 8px 2px 10px !important;
    border-right: 1px solid #000000 !important;
    border-left: none !important;
    box-sizing: border-box;
}

.sop-meta-sep {
    text-align: left;
    padding: 2px 4px 2px 8px !important;
    font-weight: bold;
    border-left: none !important;
    border-right: none !important;
    box-sizing: border-box;
}

.sop-meta-val {
    font-family: Arial, "Liberation Sans", Helvetica, sans-serif;
    font-size: 8.5pt;
    font-weight: normal;
    word-break: break-word;
    overflow-wrap: anywhere;
    min-width: 0;
    padding: 2px 10px 2px 4px !important;
    border-left: none !important;
    border-right: none !important;
    box-sizing: border-box;
}

.sop-row-disahkan {
    min-height: 26mm;
}

.sop-row-disahkan .sop-meta-label {
    display: flex;
    align-items: flex-start;
    padding: 6px 8px 6px 10px !important;
}

.sop-row-disahkan .sop-meta-sep {
    display: flex;
    align-items: flex-start;
    padding: 6px 4px 6px 8px !important;
}

.sop-meta-val-disahkan {
    padding: 6px 10px 4px 4px !important;
    box-sizing: border-box;
    text-align: center;
    border-left: none !important;
    border-right: none !important;
    min-width: 0;
    min-height: 0;
}

.sop-disahkan-wrapper {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    align-items: center;
    height: 100%;
    text-align: center;
    box-sizing: border-box;
}

.sop-disahkan-jabatan {
    font-size: 9pt !important;
    text-align: center;
}

.sop-disahkan-ttd-space {
    flex: 1;
    min-height: 6mm;
}

.sop-disahkan-pejabat {
    text-align: center;
    width: 100%;
    font-size: 9pt !important;
    padding-bottom: 2px;
}

.sop-disahkan-nama {
    text-decoration: underline;
    font-weight: bold;
    text-align: center;
}

.sop-disahkan-nip {
    text-align: center;
    margin-top: 1px;
}

.sop-row-nama {
    min-height: 7.5mm;
}

.sop-row-nama .sop-meta-label,
.sop-row-nama .sop-meta-sep {
    display: flex;
    align-items: center;
}

.sop-meta-val-nama {
    font-weight: bold;
    font-size: 9pt;
    line-height: 1.2;
    white-space: normal;
    overflow-wrap: anywhere;
    word-break: break-word;
    padding: 3px 10px 3px 4px !important;
    min-height: 7.5mm;
    display: flex;
    align-items: center;
    min-width: 0;
    border-left: none !important;
    border-right: none !important;
    box-sizing: border-box;
}

.sop-meta-val-nama.sop-nama-normal {
    font-size: 9pt;
}

.sop-meta-val-nama.sop-nama-sedang {
    font-size: 8.5pt;
}

.sop-meta-val-nama.sop-nama-padat {
    font-size: 8pt;
}

.sop-meta-val-nama.sop-nama-sangat-panjang {
    font-size: 8pt;
}

.sop-meta-val-nama.sop-nama-sangat-panjang .sop-nama-text {
    display: -webkit-box;
    -webkit-line-clamp: 4;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Tabel Bagian Bawah: 6 Kotak (2 Kolom x 3 Baris) */
.sop-cover-bottom-table {
    width: 100%;
    table-layout: fixed;
    border-collapse: separate !important;
    border-spacing: 0 !important;
    border: none !important;
    flex: 1;
    box-sizing: border-box;
}

.sop-box-cell {
    width: 50%;
    vertical-align: top;
    padding: 0 !important;
    border: none !important;
    box-sizing: border-box;
    height: 38.3mm;
}

.sop-box-left {
    border: none !important;
}

.sop-box-right {
    border: none !important;
}

.sop-box-container {
    display: flex;
    flex-direction: column;
    height: 100%;
    box-sizing: border-box;
}

.sop-cover-box-header {
    position: relative;
    z-index: 5;
    background-color: #e5e7eb;
    font-weight: bold;
    font-size: 9pt;
    height: 22px;
    min-height: 22px;
    max-height: 22px;
    padding: 0 10px;
    border-top: 1px solid #000000 !important;
    border-bottom: 1px solid #000000 !important;
    border-left: none !important;
    border-right: none !important;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    display: flex;
    align-items: center;
    box-sizing: border-box;
    flex-shrink: 0;
}

.sop-cover-box-body {
    padding: 4px 10px;
    overflow: hidden;
    flex: 1;
    box-sizing: border-box;
    border: none !important;
}

.sop-cover-list {
    margin: 0;
    padding: 0;
    font-size: 9pt;
    line-height: 1.25;
}

.sop-cover-list-item {
    display: grid;
    grid-template-columns: 5mm minmax(0, 1fr);
    column-gap: 1.5mm;
    align-items: start;
    margin-bottom: 1px;
}

.sop-cover-list-num {
    text-align: right;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

.sop-cover-list-text {
    min-width: 0;
    word-break: break-word;
    overflow-wrap: anywhere;
}

/* Kepadatan daftar adaptif agar seluruh 6 kotak tetap muat dalam 1 halaman A4 landscape */
.sop-cover-sheet.sop-cover-density-padat .sop-box-cell,
.sop-cover-sheet.sop-cover-density-sangat-padat .sop-box-cell,
.sop-cover-sheet.sop-cover-density-ekstrem .sop-box-cell {
    height: auto !important;
}

.sop-cover-sheet.sop-cover-density-padat .sop-cover-bottom-table tr:last-child .sop-box-cell,
.sop-cover-sheet.sop-cover-density-sangat-padat .sop-cover-bottom-table tr:last-child .sop-box-cell,
.sop-cover-sheet.sop-cover-density-ekstrem .sop-cover-bottom-table tr:last-child .sop-box-cell {
    height: 100% !important;
}

.sop-cover-sheet.sop-cover-density-padat .sop-cover-list {
    font-size: 8pt;
    line-height: 1.18;
}
.sop-cover-sheet.sop-cover-density-padat .sop-cover-box-header {
    height: 19px;
    min-height: 19px;
    max-height: 19px;
    font-size: 8.5pt;
}
.sop-cover-sheet.sop-cover-density-padat .sop-cover-box-body {
    padding: 3px 7px;
}

.sop-cover-sheet.sop-cover-density-sangat-padat .sop-cover-list {
    font-size: 7.2pt;
    line-height: 1.14;
}
.sop-cover-sheet.sop-cover-density-sangat-padat .sop-cover-box-header {
    height: 17px;
    min-height: 17px;
    max-height: 17px;
    font-size: 8pt;
}
.sop-cover-sheet.sop-cover-density-sangat-padat .sop-cover-box-body {
    padding: 2px 6px;
}

.sop-cover-sheet.sop-cover-density-ekstrem .sop-cover-top-table,
.sop-cover-sheet.sop-cover-density-ekstrem .sop-cover-left-cell,
.sop-cover-sheet.sop-cover-density-ekstrem .sop-cover-right-cell,
.sop-cover-sheet.sop-cover-density-ekstrem .sop-cover-meta-grid {
    height: 66mm;
    max-height: 66mm;
}
.sop-cover-sheet.sop-cover-density-ekstrem .sop-logo-img {
    height: 74px;
    margin-bottom: 8px;
}
.sop-cover-sheet.sop-cover-density-ekstrem .sop-row-disahkan {
    min-height: 20mm;
}
.sop-cover-sheet.sop-cover-density-ekstrem .sop-cover-list {
    font-size: 6.5pt;
    line-height: 1.1;
}
.sop-cover-sheet.sop-cover-density-ekstrem .sop-cover-box-header {
    height: 15px;
    min-height: 15px;
    max-height: 15px;
    font-size: 7.5pt;
}
.sop-cover-sheet.sop-cover-density-ekstrem .sop-cover-box-body {
    padding: 1.5px 6px;
}

@media print {
    html, body {
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        width: 277mm !important;
        height: 190mm !important;
    }
    .print-wrapper {
        margin: 0 !important;
        padding: 0 !important;
        display: block !important;
        width: 277mm !important;
        height: 190mm !important;
    }
    .sop-cover-sheet {
        margin: 0 !important;
        width: 277mm !important;
        height: 190mm !important;
        max-height: 190mm !important;
        box-shadow: none !important;
        border: 1px solid #000000 !important;
        page-break-after: avoid !important;
        break-after: avoid !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
}
</style>

<div class="sop-cover-sheet {{ $kelasKepadatan }}">
    {{-- BARIS ATAS: Tabel 2 Sel (Kiri Logo & Instansi 50%, Kanan Tabel Info 50%) --}}
    <table class="sop-cover-top-table">
        <colgroup>
            <col style="width: 50%;">
            <col style="width: 50%;">
        </colgroup>
        <tbody>
            <tr>
                {{-- Sel Kiri: Logo + Instansi + Tim Kerja --}}
                <td class="sop-cover-left-cell">
                    <div class="sop-cover-left-content">
                        <img src="{{ $logoSrc }}"
                             alt="Logo BPS"
                             class="sop-logo-img">
                        <div class="sop-instansi-text">
                            <div class="sop-instansi-title">BADAN PUSAT STATISTIK</div>
                            <div class="sop-instansi-block">
                                <div class="sop-instansi-title">BADAN PUSAT STATISTIK</div>
                                <div class="sop-instansi-sub">KABUPATEN BANGKA BARAT</div>
                            </div>
                        </div>
                        <div class="sop-bagian-text">
                            TIM KERJA {{ $bagianTimKerja !== '' ? $bagianTimKerja : '..................................................' }}
                        </div>
                    </div>
                </td>

                {{-- Sel Kanan: Grid Meta Info SOP --}}
                <td class="sop-cover-right-cell">
                    <div class="sop-cover-meta-grid">
                        <div class="sop-meta-row sop-row-fixed">
                            <div class="sop-meta-label">NOMOR SOP</div>
                            <div class="sop-meta-sep">:</div>
                            <div class="sop-meta-val" style="font-family: Arial, 'Liberation Sans', Helvetica, sans-serif;">{{ $nomorSop ?: '........................................' }}</div>
                        </div>
                        <div class="sop-meta-row sop-row-fixed">
                            <div class="sop-meta-label">TGL. PEMBUATAN</div>
                            <div class="sop-meta-sep">:</div>
                            <div class="sop-meta-val">{{ $formatDate($tglPembuatan) }}</div>
                        </div>
                        <div class="sop-meta-row sop-row-fixed">
                            <div class="sop-meta-label">TGL. REVISI</div>
                            <div class="sop-meta-sep">:</div>
                            <div class="sop-meta-val">{{ !empty($tglRevisi) ? $formatDate($tglRevisi) : '' }}</div>
                        </div>
                        <div class="sop-meta-row sop-row-fixed">
                            <div class="sop-meta-label">TGL. EFEKTIF</div>
                            <div class="sop-meta-sep">:</div>
                            <div class="sop-meta-val">{{ $formatDate($tglEfektif) }}</div>
                        </div>
                        <div class="sop-meta-row sop-row-disahkan">
                            <div class="sop-meta-label">DISAHKAN OLEH</div>
                            <div class="sop-meta-sep">:</div>
                            <div class="sop-meta-val-disahkan">
                                <div class="sop-disahkan-wrapper">
                                    <div class="sop-disahkan-jabatan">{{ $pengesahJabatan ?: 'Kepala BPS Kabupaten Bangka Barat' }}</div>
                                    <div class="sop-disahkan-ttd-space"></div>
                                    <div class="sop-disahkan-pejabat">
                                        <div class="sop-disahkan-nama">
                                            {{ $pengesahNama ?: '................................................' }}
                                        </div>
                                        <div class="sop-disahkan-nip">NIP. {{ $pengesahNip ?: '........................' }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="sop-meta-row sop-row-nama">
                            <div class="sop-meta-label">NAMA SOP</div>
                            <div class="sop-meta-sep">:</div>
                            <div class="sop-meta-val-nama {{ \App\Support\Cover::kelasNamaSop((string) ($namaSop ?? '')) }}">
                                <span class="sop-nama-text">{{ $namaSop ?: '................................................' }}</span>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    {{-- BARIS BAWAH: Tabel 6 Kotak (2 Kolom x 3 Baris) --}}
    <table class="sop-cover-bottom-table">
        <colgroup>
            <col style="width: 50%;">
            <col style="width: 50%;">
        </colgroup>
        <tbody>
            {{-- Row 1: DASAR HUKUM | KUALIFIKASI PELAKSANA --}}
            <tr>
                <td class="sop-box-cell sop-box-left">
                    <div class="sop-box-container">
                        <div class="sop-cover-box-header">DASAR HUKUM:</div>
                        <div class="sop-cover-box-body">
                            @if (count($dasarHukum) > 0)
                                <div class="sop-cover-list">
                                    @foreach ($dasarHukum as $item)
                                        <div class="sop-cover-list-item">
                                            <span class="sop-cover-list-num">{{ $loop->iteration }}.</span>
                                            <span class="sop-cover-list-text">{{ $item }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </td>
                <td class="sop-box-cell sop-box-right">
                    <div class="sop-box-container">
                        <div class="sop-cover-box-header">KUALIFIKASI PELAKSANA:</div>
                        <div class="sop-cover-box-body">
                            @if (count($kualifikasiPelaksana) > 0)
                                <div class="sop-cover-list">
                                    @foreach ($kualifikasiPelaksana as $item)
                                        <div class="sop-cover-list-item">
                                            <span class="sop-cover-list-num">{{ $loop->iteration }}.</span>
                                            <span class="sop-cover-list-text">{{ $item }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </td>
            </tr>

            {{-- Row 2: KETERKAITAN | PERALATAN / PERLENGKAPAN --}}
            <tr>
                <td class="sop-box-cell sop-box-left">
                    <div class="sop-box-container">
                        <div class="sop-cover-box-header">KETERKAITAN:</div>
                        <div class="sop-cover-box-body">
                            @if (count($keterkaitan) > 0)
                                <div class="sop-cover-list">
                                    @foreach ($keterkaitan as $item)
                                        <div class="sop-cover-list-item">
                                            <span class="sop-cover-list-num">{{ $loop->iteration }}.</span>
                                            <span class="sop-cover-list-text">{{ $item }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </td>
                <td class="sop-box-cell sop-box-right">
                    <div class="sop-box-container">
                        <div class="sop-cover-box-header">PERALATAN / PERLENGKAPAN:</div>
                        <div class="sop-cover-box-body">
                            @if (count($peralatan) > 0)
                                <div class="sop-cover-list">
                                    @foreach ($peralatan as $item)
                                        <div class="sop-cover-list-item">
                                            <span class="sop-cover-list-num">{{ $loop->iteration }}.</span>
                                            <span class="sop-cover-list-text">{{ $item }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </td>
            </tr>

            {{-- Row 3: PERINGATAN | PENCATATAN DAN PENDATAAN --}}
            <tr>
                <td class="sop-box-cell sop-box-left">
                    <div class="sop-box-container">
                        <div class="sop-cover-box-header">PERINGATAN:</div>
                        <div class="sop-cover-box-body">
                            @if (count($peringatan) > 0)
                                <div class="sop-cover-list">
                                    @foreach ($peringatan as $item)
                                        <div class="sop-cover-list-item">
                                            <span class="sop-cover-list-num">{{ $loop->iteration }}.</span>
                                            <span class="sop-cover-list-text">{{ $item }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </td>
                <td class="sop-box-cell sop-box-right">
                    <div class="sop-box-container">
                        <div class="sop-cover-box-header">PENCATATAN DAN PENDATAAN:</div>
                        <div class="sop-cover-box-body">
                            @if (count($pencatatanPendataan) > 0)
                                <div class="sop-cover-list">
                                    @foreach ($pencatatanPendataan as $item)
                                        <div class="sop-cover-list-item">
                                            <span class="sop-cover-list-num">{{ $loop->iteration }}.</span>
                                            <span class="sop-cover-list-text">{{ $item }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
