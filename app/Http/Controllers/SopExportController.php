<?php

namespace App\Http\Controllers;

use App\Models\Sop;
use App\Services\BrowsershotResolver;
use App\Services\PdfRenderer;
use App\Services\SopRevisionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Spatie\Browsershot\Browsershot;

class SopExportController extends Controller
{
    /**
     * Halaman cetak versi aktif (CSS print)
     */
    public function print(Request $request, Sop $sop)
    {
        Gate::authorize('print', $sop);

        return view('sop.print', [
            'sop' => $sop,
            'autoPrint' => $request->boolean('auto'),
        ]);
    }

    /**
     * Halaman cetak versi lama (CSS print)
     */
    public function printVersion(Request $request, Sop $sop, int $version)
    {
        Gate::authorize('viewVersion', $sop);

        $revision = $sop->revisions()
            ->where('version', $version)
            ->whereIn('action', ['finalized', 'revised', 'restored'])
            ->whereNotNull('snapshot')
            ->latest('id')
            ->first();

        if (! $revision || empty($revision->snapshot)) {
            abort(404, 'Data versi ini tidak tersedia.');
        }

        $hydratedSop = SopRevisionService::hydrateFromSnapshot($revision->snapshot, $sop);

        return view('sop.print', [
            'sop' => $hydratedSop,
            'originalSop' => $sop,
            'version' => $version,
            'autoPrint' => $request->boolean('auto'),
        ]);
    }

    /**
     * Unduh PDF versi aktif
     */
    public function pdf(Request $request, Sop $sop)
    {
        Gate::authorize('pdf', $sop);

        return $this->generatePdfResponse($sop, $sop->current_version ?: 1);
    }

    /**
     * Unduh PDF versi lama
     */
    public function pdfVersion(Request $request, Sop $sop, int $version)
    {
        Gate::authorize('viewVersion', $sop);

        $revision = $sop->revisions()
            ->where('version', $version)
            ->whereIn('action', ['finalized', 'revised', 'restored'])
            ->whereNotNull('snapshot')
            ->latest('id')
            ->first();

        if (! $revision || empty($revision->snapshot)) {
            abort(404, 'Data versi ini tidak tersedia.');
        }

        $hydratedSop = SopRevisionService::hydrateFromSnapshot($revision->snapshot, $sop);

        return $this->generatePdfResponse($hydratedSop, $version, $sop);
    }

    /**
     * Generate PDF: remote renderer (jika dikonfigurasi) atau Browsershot lokal.
     * Jika tidak tersedia / gagal, arahkan ke halaman cetak (Simpan sebagai PDF).
     */
    protected function generatePdfResponse(Sop $sopToRender, int $versionNumber, ?Sop $originalSop = null)
    {
        $targetSop = $originalSop ?? $sopToRender;

        $printUrl = $originalSop
            ? route('sop.version.print', ['sop' => $targetSop, 'version' => $versionNumber, 'auto' => 1])
            : route('sop.print', ['sop' => $targetSop, 'auto' => 1]);

        if (! BrowsershotResolver::isAvailable()) {
            return $this->fallbackToPrint($printUrl);
        }

        // Render view cetak tanpa skrip window.print
        $html = view('sop.print', [
            'sop' => $sopToRender,
            'originalSop' => $targetSop,
            'version' => $versionNumber,
            'autoPrint' => false,
        ])->render();

        try {
            if (BrowsershotResolver::isRemoteConfigured()) {
                $pdfContent = PdfRenderer::fromHtml($html, [
                    'format' => 'A4',
                    'landscape' => true,
                    'printBackground' => true,
                    'margin' => [
                        'top' => '10mm',
                        'right' => '10mm',
                        'bottom' => '10mm',
                        'left' => '10mm',
                    ],
                ]);
            } else {
                $browsershot = Browsershot::html($html)
                    ->format('A4')
                    ->landscape()
                    ->margins(10, 10, 10, 10)
                    ->showBackground();

                BrowsershotResolver::configure($browsershot);

                $pdfContent = $browsershot->pdf();
            }

            $nomorSlug = Str::slug($targetSop->nomor_sop ?: $targetSop->nama_sop ?: 'sop');
            $filename = "SOP-{$nomorSlug}-v{$versionNumber}.pdf";

            return response($pdfContent, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
        } catch (\Throwable $e) {
            Log::error('PDF generation failed for SOP ID '.$targetSop->id.' v'.$versionNumber.': '.$e->getMessage(), [
                'exception' => $e,
            ]);

            return $this->fallbackToPrint($printUrl);
        }
    }

    protected function fallbackToPrint(string $printUrl): RedirectResponse
    {
        return redirect($printUrl);
    }
}
