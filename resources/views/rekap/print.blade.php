<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekap SOP {{ $tahunMulai }}-{{ $tahunSampai }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm 10mm 16mm 10mm;
        }

        *,
        *:before,
        *:after {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            background: #FFFFFF !important;
            font-family: Arial, "Liberation Sans", Helvetica, sans-serif;
            font-size: 10pt;
            color: #000000;
            line-height: 1.35;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* ── Toolbar Layar Browser (Hanya tampil di layar) ───────────────── */
        .print-toolbar {
            width: 277mm;
            margin: 14px auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 16px;
            background: #FFFFFF;
            border: 1px solid #cbd5e1;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08);
        }

        .toolbar-info {
            font-size: 12px;
            color: #475569;
        }

        .toolbar-info strong {
            color: #0f172a;
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn {
            font-size: 12px;
            font-weight: 600;
            padding: 6px 14px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            border: 1px solid transparent;
            line-height: 1.4;
        }

        .btn-blue {
            background-color: #0B5FA5;
            color: #ffffff;
            border-color: #0B5FA5;
        }

        .btn-blue:hover {
            background-color: #0A4A82;
        }

        .btn-gray {
            background-color: #ffffff;
            color: #334155;
            border-color: #cbd5e1;
        }

        .btn-gray:hover {
            background-color: #f8fafc;
        }

        /* ── Kanvas Konten Dokumen (Lebar Konten 277mm, Latar Putih Bersih) ── */
        .document-wrapper {
            width: 277mm;
            margin: 0 auto;
            background: #FFFFFF !important;
            padding: 0;
            border: none !important;
            box-shadow: none !important;
        }

        /* Tabel & Grid Standar Dokumen Resmi */
        table {
            border-collapse: collapse;
            width: 100%;
            font-size: 9pt;
            color: #000000;
        }

        thead {
            display: table-header-group;
        }

        tfoot {
            display: table-footer-group;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        th,
        td {
            border: 0.5pt solid #000000;
        }

        th {
            background-color: #D9D9D9;
            font-weight: bold;
        }

        .bg-jumlah {
            background-color: #F2F2F2 !important;
            font-weight: bold;
        }

        .section-heading {
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0 0 4px 0;
            color: #000000;
            page-break-after: avoid;
            break-after: avoid;
        }

        /* ── Aturan Cetak (Print Media) ─────────────────────────────────── */
        @media print {
            :root {
                color-scheme: light;
            }

            body {
                background: #FFFFFF !important;
                padding: 0;
                margin: 0;
            }

            .print-toolbar {
                display: none !important;
            }

            .document-wrapper {
                width: 100%;
                margin: 0;
                padding: 0;
                border: none !important;
                box-shadow: none !important;
                background: #FFFFFF !important;
            }
        }
    </style>
</head>

<body>

    {{-- Toolbar Layar Browser (Tidak tercetak) --}}
    <div class="print-toolbar no-print">
        <div class="toolbar-info">
            <strong>Dokumen Resmi Rekapitulasi SOP</strong> &bull; Periode {{ $tahunMulai }} &ndash;
            {{ $tahunSampai }}
            <div style="font-size: 11px; color: #64748B; margin-top: 2px;">
                Untuk hasil terbaik gunakan <strong>Unduh PDF</strong>.
            </div>
        </div>
        <div class="toolbar-actions">
            <button type="button" onclick="window.print()" class="btn btn-blue">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="6 9 6 2 18 2 18 9"></polyline>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                    <rect x="6" y="14" width="12" height="8"></rect>
                </svg>
                <span>Cetak (Ctrl+P)</span>
            </button>

            @if (\App\Services\BrowsershotResolver::isAvailable())
                <a href="{{ route('rekap.pdf', ['dari' => $tahunMulai, 'sampai' => $tahunSampai, 'kategori' => $kategori, 'ttd' => $includeTtd ? 1 : 0]) }}"
                    class="btn btn-gray">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    <span>Unduh PDF</span>
                </a>
            @else
                <button type="button" disabled class="btn btn-gray" style="opacity: 0.5; cursor: not-allowed;"
                    title="PDF otomatis tidak tersedia di server ini. Gunakan Cetak lalu Simpan sebagai PDF.">
                    <span>Unduh PDF</span>
                </button>
            @endif

            <button type="button" onclick="window.close()" class="btn btn-gray">
                Tutup
            </button>
        </div>
    </div>

    {{-- Kanvas Dokumen Resmi --}}
    <div class="document-wrapper">

        {{-- ══════════════════════════════════════════════════════════════
             HALAMAN 1: KOP, JUDUL, RINGKASAN, GRAFIK & TABEL I
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="page-1" style="box-sizing: border-box;">

            {{-- 1. KOP SURAT RESMI --}}
            <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 5px;">
                @if (!empty($logoSrc))
                    <img src="{{ $logoSrc }}" alt="Logo BPS"
                        style="width: 18mm; height: 18mm; object-fit: contain; flex-shrink: 0;">
                @endif
                <div style="flex-grow: 1;">
                    <div
                        style="font-size: 12pt; font-weight: bold; text-transform: uppercase; color: #000000; line-height: 1.25;">
                        BADAN PUSAT STATISTIK
                    </div>
                    <div
                        style="font-size: 11pt; font-weight: bold; text-transform: uppercase; color: #000000; line-height: 1.25;">
                        BPS KABUPATEN BANGKA BARAT
                    </div>
                    @if (!empty($instansiAlamat))
                        <div style="font-size: 8.5pt; color: #222222; margin-top: 1px; line-height: 1.25;">
                            {{ $instansiAlamat }}
                        </div>
                    @endif
                </div>
            </div>

            {{-- Garis Ganda Pembatas Kop --}}
            <div
                style="border-top: 1.5px solid #000000; border-bottom: 0.5px solid #000000; height: 3.5px; margin-bottom: 10px; width: 100%;">
            </div>

            {{-- 2. JUDUL DOKUMEN & METADATA PERIODE --}}
            <div style="text-align: center; margin-bottom: 10px;">
                <h1
                    style="font-size: 13pt; font-weight: bold; text-transform: uppercase; margin: 0; color: #000000; letter-spacing: 0.5px;">
                    REKAPITULASI STANDAR OPERASIONAL PROSEDUR
                </h1>
                <div style="font-size: 10pt; color: #000000; margin-top: 3px; font-weight: 500;">
                    Periode Tahun {{ $tahunMulai }} &ndash; {{ $tahunSampai }}
                </div>
                <div style="font-size: 10pt; color: #000000; margin-top: 1px;">
                    Kategori:
                    {{ match ($kategori) {'inovasi' => 'SOP Inovasi','reguler' => 'SOP Teknis & Non Teknis',default => 'Semua Kategori'} }}
                </div>
            </div>

            {{-- 3. TABEL RINGKASAN 1 BARIS (Tanpa kartu) --}}
            <table style="margin-bottom: 10px;">
                <thead>
                    <tr>
                        <th style="padding: 4px 6px; text-align: center; width: 25%;">Total SOP</th>
                        <th style="padding: 4px 6px; text-align: center; width: 25%;">SOP Final</th>
                        <th style="padding: 4px 6px; text-align: center; width: 25%;">SOP Draft</th>
                        <th style="padding: 4px 6px; text-align: center; width: 25%;">Revisi Dicatat</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="padding: 5px 6px; text-align: center; font-size: 11pt; font-weight: bold;">
                            {{ number_format($summary['total']) }}
                        </td>
                        <td style="padding: 5px 6px; text-align: center; font-size: 11pt; font-weight: bold;">
                            {{ number_format($summary['final']) }}
                        </td>
                        <td style="padding: 5px 6px; text-align: center; font-size: 11pt; font-weight: bold;">
                            {{ number_format($summary['draft']) }}
                        </td>
                        <td style="padding: 5px 6px; text-align: center; font-size: 11pt; font-weight: bold;">
                            {{ number_format($summary['revisi']) }}
                        </td>
                    </tr>
                </tbody>
            </table>

            {{-- 4. BARIS DUA KOLOM: KIRI GRAFIK (±58%), KANAN TABEL I (±40%) --}}
            <div
                style="display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; width: 100%; box-sizing: border-box;">
                {{-- Kolom Kiri: Grafik Batang Bertumpuk (±58% lebar, tinggi ±60mm) --}}
                <div
                    style="width: 58%; border: 0.5pt solid #000000; padding: 6px 10px; background: #FFFFFF; box-sizing: border-box;">
                    <div
                        style="font-size: 9pt; font-weight: bold; text-transform: uppercase; margin-bottom: 2px; color: #000000;">
                        Grafik Perkembangan SOP
                    </div>
                    <x-rekap-chart :data="$chartData" :print="true" mode="print" :height="150" />
                </div>

                {{-- Kolom Kanan: Tabel I Rekapitulasi per Tahun (±40% lebar) --}}
                <div style="width: 40%; box-sizing: border-box;">
                    <div class="section-heading">I. Rekapitulasi per Tahun</div>
                    <table style="width: 100%; border-collapse: collapse; font-size: 8.5pt;">
                        <thead>
                            <tr>
                                <th style="padding: 3px 4px; text-align: center; width: 24px;">No</th>
                                <th style="padding: 3px 4px; text-align: center;">Tahun</th>
                                <th style="padding: 3px 4px; text-align: center;">Total</th>
                                <th style="padding: 3px 4px; text-align: center;">Final</th>
                                <th style="padding: 3px 4px; text-align: center;">Draft</th>
                                <th style="padding: 3px 4px; text-align: center;">Inovasi</th>
                                <th style="padding: 3px 4px; text-align: center;">Revisi</th>
                                <th style="padding: 3px 4px; text-align: center; font-size: 7.5pt; line-height: 1.15;">
                                    Selisih thd<br>Tahun Lalu</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($chartData as $row)
                                <tr style="height: 6mm;">
                                    <td style="padding: 2.5px 3px; text-align: center;">{{ $loop->iteration }}</td>
                                    <td style="padding: 2.5px 3px; text-align: center;">
                                        {{ $row['tahun'] }}
                                    </td>
                                    <td style="padding: 2.5px 3px; text-align: center; font-weight: bold;">
                                        {{ $row['total'] }}</td>
                                    <td style="padding: 2.5px 3px; text-align: center;">{{ $row['final'] }}</td>
                                    <td style="padding: 2.5px 3px; text-align: center;">{{ $row['draft'] }}</td>
                                    <td style="padding: 2.5px 3px; text-align: center;">{{ $row['inovasi'] }}</td>
                                    <td style="padding: 2.5px 3px; text-align: center;">{{ $row['revisi'] }}</td>
                                    <td style="padding: 2.5px 3px; text-align: center;">
                                        @if ($row['diff_prev'] === null || $row['diff_prev'] === 0)
                                            &mdash;
                                        @elseif ($row['diff_prev'] > 0)
                                            +{{ $row['diff_prev'] }}
                                        @else
                                            {{ $row['diff_prev'] }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-jumlah" style="height: 6mm;">
                                <td colspan="2" style="padding: 3px 4px; text-align: center;">Jumlah</td>
                                <td style="padding: 3px 4px; text-align: center;">
                                    {{ array_sum(array_column($chartData, 'total')) }}</td>
                                <td style="padding: 3px 4px; text-align: center;">
                                    {{ array_sum(array_column($chartData, 'final')) }}</td>
                                <td style="padding: 3px 4px; text-align: center;">
                                    {{ array_sum(array_column($chartData, 'draft')) }}</td>
                                <td style="padding: 3px 4px; text-align: center;">
                                    {{ array_sum(array_column($chartData, 'inovasi')) }}</td>
                                <td style="padding: 3px 4px; text-align: center;">
                                    {{ array_sum(array_column($chartData, 'revisi')) }}</td>
                                <td style="padding: 3px 4px; text-align: center;">&mdash;</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

        </div>

        {{-- ══════════════════════════════════════════════════════════════
             HALAMAN 2: TABEL II (MATRIKS), CATATAN KAKI & BLOK TANDA TANGAN
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="page-2"
            style="page-break-before: always; break-before: page; margin-top: 0; box-sizing: border-box;">

            @php
                $totalRows = count($matrix['rows']);
                // Bila baris matriks banyak, pindahkan minimal 3 baris terakhir bersama TTD agar tanda tangan tidak sendirian
                $forceBreakRowIndex = null;
                if (!empty($includeTtd) && $totalRows > 14) {
                    $rowsOnLastPage = max(4, $totalRows % 20);
                    $forceBreakRowIndex = max(1, $totalRows - $rowsOnLastPage);
                }
            @endphp

            <div class="section-heading" style="margin-bottom: 6px;">II. Rekapitulasi per Tim dan Tahun</div>
            <table style="margin-bottom: 6px;">
                <thead>
                    <tr>
                        <th style="padding: 4px 6px; text-align: center; width: 35px;">No</th>
                        <th style="padding: 4px 8px; text-align: left;">Bagian / Tim Kerja</th>
                        @foreach ($matrix['years'] as $yr)
                            <th style="padding: 4px 6px; text-align: center;">
                                {{ $yr }}
                            </th>
                        @endforeach
                        <th style="padding: 4px 6px; text-align: center; width: 65px;">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($matrix['rows'] as $r)
                        @php
                            $isNearEnd = $loop->iteration >= $totalRows - 2;
                            $needBreak = $forceBreakRowIndex !== null && $loop->index === $forceBreakRowIndex;
                        @endphp
                        <tr
                            style="{{ $isNearEnd ? 'page-break-after: avoid; break-after: avoid;' : '' }} {{ $needBreak ? 'page-break-before: always; break-before: page;' : '' }}">
                            <td style="padding: 3.5px 6px; text-align: center;">{{ $loop->iteration }}</td>
                            <td style="padding: 3.5px 8px; text-align: left;">{{ $r['nama'] }}</td>
                            @foreach ($matrix['years'] as $yr)
                                @php $val = $r['counts'][$yr] ?? 0; @endphp
                                <td style="padding: 3.5px 6px; text-align: center;">
                                    {{ $val > 0 ? $val : '-' }}
                                </td>
                            @endforeach
                            <td style="padding: 3.5px 6px; text-align: center; font-weight: bold;">
                                {{ $r['total'] > 0 ? $r['total'] : '-' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-jumlah">
                        <td colspan="2" style="padding: 4px 8px; text-align: center;">Jumlah</td>
                        @foreach ($matrix['years'] as $yr)
                            @php $totYr = $matrix['totals_per_year'][$yr] ?? 0; @endphp
                            <td style="padding: 4px 6px; text-align: center;">
                                {{ $totYr > 0 ? $totYr : '-' }}
                            </td>
                        @endforeach
                        <td style="padding: 4px 6px; text-align: center;">
                            {{ $matrix['grand_total'] }}
                        </td>
                    </tr>
                </tfoot>
            </table>

            {{-- Catatan Kaki Dokumen (8pt) --}}
            <p style="font-size: 8pt; color: #222222; margin: 4px 0 0 0; line-height: 1.3; font-style: italic;">
                * Catatan: Tahun dihitung dari Tgl Pembuatan pada cover SOP. SOP yang belum bertanggal dihitung
                berdasarkan tahun dibuat di aplikasi. SOP yang dihapus tidak dihitung.
            </p>

            {{-- Blok Tanda Tangan: Berjarak 8mm setelah catatan kaki, break-inside: avoid --}}
            @if (!empty($includeTtd))
                <div
                    style="display: flex; justify-content: flex-end; margin-top: 8mm; page-break-inside: avoid; break-inside: avoid;">
                    <div style="width: 250px; text-align: left; font-size: 10pt; line-height: 1.35;">
                        <p style="margin: 0;">Bangka Barat,
                            {{ \Carbon\Carbon::now('Asia/Jakarta')->locale('id')->isoFormat('D MMMM Y') }}</p>
                        <p style="margin: 2px 0 0 0;">Mengetahui,</p>
                        <p style="margin: 2px 0 0 0; font-weight: bold;">{{ $pengesahJabatan }}</p>
                        <div style="height: 20mm;"></div>
                        <p style="margin: 0; font-weight: bold; text-decoration: underline;">
                            {{ $pengesahNama ?: '........................................' }}
                        </p>
                        @if (!empty($pengesahNip))
                            <p style="margin: 2px 0 0 0;">NIP. {{ $pengesahNip }}</p>
                        @endif
                    </div>
                </div>
            @endif

        </div>

    </div>

    @if (!empty($autoPrint))
        <script>
            window.addEventListener('load', function() {
                setTimeout(function() {
                    window.print();
                }, 300);
            });
        </script>
    @endif

</body>

</html>
