<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $srcSop = $originalSop ?? $sop;
        $namaFile = trim((string) ($srcSop->nomor_sop ?: $srcSop->nama_sop ?: 'SOP'));
        $namaFile = preg_replace('/[\\\\\/:*?"<>|]+/', '-', $namaFile);
        if (isset($version)) {
            $namaFile .= ' v' . $version;
        }
    @endphp
    <title>{{ $namaFile }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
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
            background-color: #ffffff;
            font-family: Arial, "Liberation Sans", Helvetica, sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .print-toolbar {
            width: 277mm;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 18px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .toolbar-info {
            font-size: 13px;
            color: #475569;
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
            white-space: nowrap;
        }

        .btn {
            font-size: 13px;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 8px;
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
        }

        .btn-blue:hover {
            background-color: #084c85;
        }

        .btn-gray {
            background-color: #f8fafc;
            color: #334155;
            border-color: #cbd5e1;
        }

        .btn-gray:hover {
            background-color: #ffffff;
        }

        .print-wrapper {
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 24px;
        }

        .print-page {
            background: #ffffff;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            box-sizing: border-box;
        }

        .print-page-cover {
            width: 277mm;
            height: 188mm;
            page-break-after: always;
            break-after: page;
        }

        .print-page-table {
            width: 277mm;
            page-break-before: always;
            break-before: page;
        }

        .page-break {
            page-break-before: always;
            break-before: page;
        }


        @media print {
            :root {
                color-scheme: light;
            }

            html,
            body {
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
                width: 277mm !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .print-wrapper {
                padding: 0 !important;
                margin: 0 !important;
                display: block !important;
                width: 277mm !important;
                gap: 0 !important;
            }

            .print-page {
                box-shadow: none !important;
                margin: 0 !important;
                width: 277mm !important;
            }

            .print-page-cover {
                width: 277mm !important;
                height: 188mm !important;
                page-break-after: always !important;
                break-after: page !important;
            }

            .print-page-table {
                width: 277mm !important;
                page-break-before: always !important;
                break-before: page !important;
            }

            .page-break {
                page-break-before: always !important;
                break-before: page !important;
            }

            .no-print {
                display: none !important;
            }
        }
    </style>
</head>

<body>
    <div class="print-wrapper">
        {{-- Toolbar Layar (Tersembunyi saat Cetak/PDF) --}}
        <div class="no-print print-toolbar">
            <div class="toolbar-info">
                <strong>{{ $sop->nomor_sop ?: 'SOP BPS' }}</strong> &mdash; {{ $sop->nama_sop }}
            </div>
            <div class="toolbar-actions">
                <button type="button" onclick="window.print()" class="btn btn-blue">
                    Cetak Dokumen (Ctrl+P)
                </button>
                @php
                    $downloadPdfUrl =
                        isset($version) && isset($originalSop)
                            ? route('sop.version.pdf', ['sop' => $originalSop, 'version' => $version])
                            : route('sop.pdf', $sop);
                @endphp
                @if (\App\Services\BrowsershotResolver::isAvailable())
                    <a href="{{ $downloadPdfUrl }}" class="btn btn-gray">
                        Unduh PDF
                    </a>
                @else
                    <button type="button" disabled class="btn btn-gray" style="opacity: 0.5; cursor: not-allowed;"
                        title="PDF otomatis tidak tersedia di server ini. Gunakan Cetak lalu Simpan sebagai PDF.">
                        Unduh PDF
                    </button>
                @endif
                <button type="button" class="btn btn-gray"
                    onclick="if (window.history.length > 1 && !window.opener) { window.history.back(); } else { window.close(); setTimeout(function () { window.location.href = '{{ route('sop.show', $originalSop ?? $sop) }}'; }, 150); }">
                    Tutup
                </button>
            </div>
        </div>

        {{-- Halaman 1: Cover --}}
        <div class="sop-page print-page print-page-cover">
            @include('sop.partials.cover', ['data' => $sop, 'embedLogoBase64' => true])
        </div>

        {{-- Semua halaman tabel dihitung server oleh SopPaginator --}}
        @include('sop.partials.table', [
            'sop' => $sop,
            'executors' => $sop->executors()->orderBy('urutan')->get(),
            'activities' => $sop->activities()->orderBy('urutan')->get(),
        ])
    </div>

    @if (request()->boolean('auto') || ($autoPrint ?? false))
        <script>
            window.addEventListener('load', function() {
                setTimeout(function() {
                    window.print();
                }, 50);
            });
        </script>
    @endif
</body>

</html>
