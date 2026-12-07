<?php

namespace App\Console\Commands;

use App\Services\BrowsershotResolver;
use Illuminate\Console\Command;
use Spatie\Browsershot\Browsershot;

class CheckPdfCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sop:pdf-check';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Periksa kesiapan dependensi Browsershot (Node, NPM, Chrome) dan uji render PDF';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $appName = config('sopacak.nama', 'SOPACAK');
        $this->info('================================================================');
        $this->info(" {$appName} — Pemeriksaan Lingkungan & Kesiapan Ekspor PDF (Browsershot)");
        $this->info('================================================================');
        $this->newLine();

        $allOk = true;
        $suggestions = [];

        // 1. Periksa Node.js
        $rawNodeConfig = config('services.browsershot.node');
        $nodePath = BrowsershotResolver::resolveNodeBinary();
        $nodeSource = ! empty($rawNodeConfig) ? 'Config (.env)' : 'Deteksi Otomatis (PATH)';
        $nodeVersion = $nodePath ? BrowsershotResolver::getNodeVersion($nodePath) : null;

        $nodeStatus = 'OK';
        if (empty($nodePath)) {
            $nodeStatus = 'GAGAL (Tidak Ditemukan)';
            $allOk = false;
            $suggestions[] = 'Node.js belum terdeteksi. Pasang Node.js versi 20+ atau tentukan BROWSERSHOT_NODE_BINARY di file .env.';
        } elseif ($nodeVersion) {
            $majorVersion = (int) explode('.', $nodeVersion)[0];
            if ($majorVersion < 20) {
                $nodeStatus = "PERINGATAN (v{$nodeVersion} < 20)";
                $suggestions[] = "Versi Node.js ({$nodeVersion}) lebih rendah dari versi 20 LTS. Disarankan memperbarui ke Node.js 20+ agar kompatibel penuh dengan Puppeteer terbaru.";
            }
        }

        // 2. Periksa NPM
        $rawNpmConfig = config('services.browsershot.npm');
        $npmPath = BrowsershotResolver::resolveNpmBinary();
        $npmSource = ! empty($rawNpmConfig) ? 'Config (.env)' : 'Deteksi Otomatis (PATH)';
        $npmVersion = $npmPath ? BrowsershotResolver::getNpmVersion($npmPath) : null;

        $npmStatus = 'OK';
        if (empty($npmPath)) {
            $npmStatus = 'PERINGATAN (Tidak Ditemukan)';
            $suggestions[] = 'NPM tidak terdeteksi di PATH sistem atau .env. Pastikan npm terpasang bersama Node.js.';
        }

        // 3. Periksa Chrome / Chromium
        $rawChromeConfig = config('services.browsershot.chrome');
        $chromePath = BrowsershotResolver::resolveChromePath();
        $chromeSource = ! empty($rawChromeConfig) ? 'Config (.env)' : 'Deteksi Otomatis';
        $chromeVersion = $chromePath ? BrowsershotResolver::getChromeVersion($chromePath) : null;

        $chromeStatus = 'OK';
        if (empty($chromePath)) {
            $chromeStatus = 'GAGAL (Tidak Ditemukan)';
            $allOk = false;
            $suggestions[] = 'Chromium atau Chrome tidak ditemukan. Di Linux: pasang dengan "apt install -y chromium". Di Windows/dev: pasang dengan "npx puppeteer browsers install chrome" atau atur BROWSERSHOT_CHROME_PATH di file .env.';
        }

        // 4. Periksa Direktori Temp
        $tempDir = BrowsershotResolver::resolveTempDir();
        $tempStatus = 'OK';
        if (! file_exists($tempDir)) {
            if (! @mkdir($tempDir, 0755, true)) {
                $tempStatus = 'GAGAL (Gagal Dibuat)';
                $allOk = false;
                $suggestions[] = "Direktori temp ({$tempDir}) tidak dapat dibuat. Periksa izin folder storage/app.";
            }
        }
        if (file_exists($tempDir) && ! is_writable($tempDir)) {
            $tempStatus = 'GAGAL (Izin Tulis Ditolak)';
            $allOk = false;
            $suggestions[] = "Direktori temp ({$tempDir}) tidak dapat ditulisi oleh web server / pengguna saat ini. Jalankan 'chmod -R 775 storage bootstrap/cache'.";
        }

        // Tampilkan Tabel Komponen
        $this->table(
            ['Komponen', 'Path / Lokasi', 'Sumber', 'Versi', 'Status'],
            [
                ['Node.js', $nodePath ?: '—', $nodeSource, $nodeVersion ?: '—', $nodeStatus],
                ['NPM', $npmPath ?: '—', $npmSource, $npmVersion ?: '—', $npmStatus],
                ['Chrome / Chromium', $chromePath ?: '—', $chromeSource, $chromeVersion ?: '—', $chromeStatus],
                ['Direktori Temp', $tempDir, 'Config / Storage', is_writable($tempDir) ? 'Writable' : 'Not Writable', $tempStatus],
                ['Timeout', BrowsershotResolver::resolveTimeout().' detik', 'Config', '—', 'OK'],
                ['No Sandbox', BrowsershotResolver::resolveNoSandbox() ? 'Aktif (true)' : 'Nonaktif (false)', 'Config', '—', 'OK'],
            ]
        );

        $this->newLine();

        // 5. Uji Render PDF Sementara
        if (empty($nodePath) || empty($chromePath)) {
            $this->error('✖ Uji render PDF dibatalkan karena Node.js atau Chrome tidak tersedia.');
            $renderOk = false;
        } else {
            $this->comment('Menjalankan uji render dokumen PDF sementara ("<h1>Tes</h1>")...');

            $testPdfFile = $tempDir.'/test-check-'.uniqid().'.pdf';
            $renderOk = false;
            $startTime = microtime(true);

            try {
                $browsershot = Browsershot::html('<h1>Tes</h1>');
                BrowsershotResolver::configure($browsershot);

                $browsershot->savePdf($testPdfFile);

                $elapsed = round(microtime(true) - $startTime, 2);

                if (file_exists($testPdfFile) && filesize($testPdfFile) > 0) {
                    $header = file_get_contents($testPdfFile, false, null, 0, 4);
                    if ($header === '%PDF') {
                        $size = filesize($testPdfFile);
                        $this->info("✓ Uji render PDF berhasil ({$size} byte dalam {$elapsed} detik).");
                        $renderOk = true;
                    } else {
                        $this->error('✖ Berkas PDF yang dihasilkan tidak valid (header %PDF tidak ditemukan).');
                    }
                } else {
                    $this->error('✖ Berkas PDF uji coba tidak terbentuk di direktori sementara.');
                }
            } catch (\Throwable $e) {
                $this->error('✖ Gagal merender PDF: '.$e->getMessage());

                // Periksa indikasi missing libraries di Linux
                $msg = $e->getMessage();
                if (str_contains($msg, 'error while loading shared libraries') || str_contains($msg, 'libnss3') || str_contains($msg, 'libatk') || str_contains($msg, 'libgbm')) {
                    $suggestions[] = 'Server Linux kekurangan library pendukung Chromium. Jalankan: "sudo apt install -y fonts-liberation libnss3 libatk1.0-0 libatk-bridge2.0-0 libcups2 libdrm2 libxcomposite1 libxdamage1 libxfixes3 libxrandr2 libgbm1 libasound2".';
                }

                if (str_contains($msg, 'puppeteer') || str_contains($msg, 'Cannot find module')) {
                    $suggestions[] = 'Modul puppeteer tidak ditemukan di node_modules. Jalankan: "npm install puppeteer" di folder proyek.';
                }
            } finally {
                // Selalu bersihkan file sementara, jangan sampai tertinggal
                if (file_exists($testPdfFile)) {
                    @unlink($testPdfFile);
                }
            }
        }

        $this->newLine();

        // 6. Ringkasan Status Akhir
        if ($allOk && $renderOk) {
            $this->info('================================================================');
            $this->info(' STATUS AKHIR: OK — Layanan PDF siap digunakan.');
            $this->info('================================================================');

            return self::SUCCESS;
        }

        $this->error('================================================================');
        $this->error(' STATUS AKHIR: GAGAL — Perlu tindakan perbaikan konfigurasi server.');
        $this->error('================================================================');

        if (! empty($suggestions)) {
            $this->newLine();
            $this->warn('Saran Perbaikan:');
            foreach (array_unique($suggestions) as $idx => $suggestion) {
                $num = $idx + 1;
                $this->line("  <comment>[{$num}]</comment> {$suggestion}");
            }
        }

        $this->newLine();
        $this->line('<fg=gray>Catatan: Pengguna tetap dapat mengunduh dokumen dengan membuka halaman Cetak SOP lalu memilih "Simpan sebagai PDF" di browser.</>');

        return self::FAILURE;
    }
}
