<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use App\Services\BrowsershotResolver;
use App\Services\PdfRenderer;
use App\Services\SopRekapService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Spatie\Browsershot\Browsershot;

class SopRekapPrintController extends Controller
{
    /**
     * Tampilan cetak dokumen resmi Rekapitulasi SOP (HTML).
     */
    public function print(Request $request): Response
    {
        $params = $this->validateAndNormalizeParams($request);
        $data = $this->prepareDocumentData($params, $request->user());

        return response()->view('rekap.print', array_merge($data, [
            'isPdf' => false,
            'autoPrint' => $request->boolean('auto', false),
        ]));
    }

    /**
     * Unduh PDF resmi Rekapitulasi SOP.
     * Remote renderer (server) atau Browsershot (lokal). Gagal -> buka dialog cetak.
     */
    public function pdf(Request $request): Response|RedirectResponse
    {
        $params = $this->validateAndNormalizeParams($request);

        $printUrl = route('rekap.print', [
            'dari' => $params['tahunMulai'],
            'sampai' => $params['tahunSampai'],
            'kategori' => $params['kategori'],
            'ttd' => $params['includeTtd'] ? 1 : 0,
            'auto' => 1,
        ]);

        if (! BrowsershotResolver::isAvailable()) {
            return redirect($printUrl);
        }

        $data = $this->prepareDocumentData($params, $request->user());

        $html = view('rekap.print', array_merge($data, [
            'isPdf' => true,
            'autoPrint' => false,
        ]))->render();

        try {
            $nowWib = Carbon::now('Asia/Jakarta')->locale('id')->isoFormat('D MMMM Y, HH:mm').' WIB';
            $headerHtml = '<div style="font-size:1px;color:#fff;">&nbsp;</div>';
            $footerHtml = '<div style="width:100%;font-family:Arial,sans-serif;font-size:8px;color:#555;padding:0 10mm;display:flex;justify-content:space-between;">'
                .'<span>Aplikasi SOP BPS Kabupaten Bangka Barat | Dicetak '.htmlspecialchars($nowWib).'</span>'
                .'<span>Halaman <span class="pageNumber"></span> dari <span class="totalPages"></span></span>'
                .'</div>';

            if (BrowsershotResolver::isRemoteConfigured()) {
                $pdfContent = PdfRenderer::fromHtml($html, [
                    'landscape' => true,
                    'preferCSSPageSize' => false,
                    'displayHeaderFooter' => true,
                    'headerTemplate' => $headerHtml,
                    'footerTemplate' => $footerHtml,
                    'margin' => [
                        'top' => '12mm',
                        'right' => '10mm',
                        'bottom' => '16mm',
                        'left' => '10mm',
                    ],
                ]);
            } else {
                $browsershot = Browsershot::html($html)
                    ->format('A4')
                    ->landscape()
                    ->margins(12, 10, 16, 10)
                    ->showBackground()
                    ->showBrowserHeaderAndFooter()
                    ->headerHtml($headerHtml)
                    ->footerHtml($footerHtml)
                    ->setOption('preferCSSPageSize', false);

                BrowsershotResolver::configure($browsershot);

                $pdfContent = $browsershot->pdf();
            }

            $filename = "Rekap-SOP-{$params['tahunMulai']}-{$params['tahunSampai']}.pdf";

            return response($pdfContent, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
        } catch (\Throwable $e) {
            Log::error('Rekap PDF generation failed: '.$e->getMessage(), [
                'params' => $params,
                'exception' => $e,
            ]);

            // Fallback: buka halaman cetak, user pilih "Simpan sebagai PDF"
            return redirect($printUrl);
        }
    }

    /**
     * Validasi dan normalisasi parameter query string dengan whitelist.
     *
     * @return array{tahunMulai: int, tahunSampai: int, kategori: string, includeTtd: bool}
     */
    protected function validateAndNormalizeParams(Request $request): array
    {
        $currentYear = (int) date('Y');

        $dari = $request->query('dari');
        $sampai = $request->query('sampai');

        $tahunMulai = is_numeric($dari) ? (int) $dari : ($currentYear - 4);
        $tahunSampai = is_numeric($sampai) ? (int) $sampai : $currentYear;

        $tahunMulai = max(1950, min(2100, $tahunMulai));
        $tahunSampai = max(1950, min(2100, $tahunSampai));

        if ($tahunMulai > $tahunSampai) {
            [$tahunMulai, $tahunSampai] = [$tahunSampai, $tahunMulai];
        }

        $kategoriInput = (string) $request->query('kategori', 'semua');
        $kategori = in_array($kategoriInput, ['semua', 'reguler', 'inovasi'], true) ? $kategoriInput : 'semua';

        $includeTtd = $request->query('ttd', '1');
        $includeTtd = ! in_array($includeTtd, ['0', 'false', 'no'], true);

        return [
            'tahunMulai' => $tahunMulai,
            'tahunSampai' => $tahunSampai,
            'kategori' => $kategori,
            'includeTtd' => $includeTtd,
        ];
    }

    /**
     * Siapkan data dokumen rekap yang identik dengan tampilan /rekap.
     *
     * @param  array{tahunMulai: int, tahunSampai: int, kategori: string, includeTtd: bool}  $params
     * @return array<string, mixed>
     */
    protected function prepareDocumentData(array $params, ?User $user = null): array
    {
        $tahunMulai = $params['tahunMulai'];
        $tahunSampai = $params['tahunSampai'];
        $kategori = $params['kategori'];
        $includeTtd = $params['includeTtd'];

        $summary = SopRekapService::ringkasan($tahunMulai, $tahunSampai, $kategori, $user);
        $chartData = SopRekapService::perRentangTahun($tahunMulai, $tahunSampai, $kategori, $user);
        $matrix = SopRekapService::matriksTimTahun($tahunMulai, $tahunSampai, $kategori, $user);

        $logoPath = public_path('images/logo-bps.png');
        $logoSrc = file_exists($logoPath)
            ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
            : null;

        $pengesahJabatan = (string) Setting::get('pengesah_jabatan', 'Kepala BPS Kabupaten Bangka Barat');
        $pengesahNama = Setting::get('pengesah_nama', null);
        $pengesahNip = Setting::get('pengesah_nip', null);
        $instansiAlamat = Setting::get('instansi_alamat', null);

        return [
            'tahunMulai' => $tahunMulai,
            'tahunSampai' => $tahunSampai,
            'kategori' => $kategori,
            'includeTtd' => $includeTtd,
            'summary' => $summary,
            'chartData' => $chartData,
            'matrix' => $matrix,
            'logoSrc' => $logoSrc,
            'pengesahJabatan' => $pengesahJabatan,
            'pengesahNama' => $pengesahNama,
            'pengesahNip' => $pengesahNip,
            'instansiAlamat' => $instansiAlamat,
        ];
    }
}
