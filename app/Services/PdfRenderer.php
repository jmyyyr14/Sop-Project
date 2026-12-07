<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class PdfRenderer
{
    /**
     * Render HTML string into raw PDF binary using remote PDF API (e.g. Browserless).
     *
     * @param  array<string, mixed>  $options
     */
    public static function fromHtml(string $html, array $options = []): string
    {
        $baseUrl = rtrim((string) config('services.pdf.url'), '/');
        $token = (string) config('services.pdf.token');

        if ($baseUrl === '' || $token === '') {
            throw new RuntimeException('Konfigurasi PDF remote renderer (PDF_API_URL / PDF_API_TOKEN) belum lengkap.');
        }

        $endpoint = str_ends_with($baseUrl, '/pdf')
            ? $baseUrl
            : $baseUrl.'/pdf';

        $pdfOptions = array_merge([
            'format' => 'A4',
            'landscape' => true,
            'printBackground' => true,
            'margin' => [
                'top' => '10mm',
                'right' => '10mm',
                'bottom' => '10mm',
                'left' => '10mm',
            ],
        ], $options);

        $timeout = BrowsershotResolver::resolveTimeout();

        $response = Http::timeout($timeout > 0 ? $timeout : 60)
            ->accept('application/pdf')
            ->withQueryParameters(['token' => $token])
            ->post($endpoint, [
                'html' => $html,
                'options' => $pdfOptions,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException(
                'Remote PDF renderer gagal (HTTP '.$response->status().'): '.$response->body()
            );
        }

        return $response->body();
    }
}
