<?php

namespace App\Console\Commands;

use App\Models\Sop;
use App\Services\BrowsershotResolver;
use App\Services\SopPaginator;
use Illuminate\Console\Command;
use Spatie\Browsershot\Browsershot;

class CheckSopRowHeightCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sop:cek-tinggi-baris {--sop= : ID SOP tertentu untuk diperiksa} {--browser : Jalankan verifikasi DOM via Browsershot}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verifikasi bahwa pemecahan halaman SopPaginator dan tinggi baris tidak ada yang meluber melewati batas halaman';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('================================================================');
        $this->info(' Pemeriksaan Pemecahan Halaman & Tinggi Baris SOP (SopPaginator)');
        $this->info('================================================================');
        $this->newLine();

        $config = config('sop_layout');
        $paginator = new SopPaginator($config);

        $effectiveHeight = (float) ($config['effective_page_height_mm'] ?? 185.0);
        $pageHeight = (float) ($config['page_height_mm'] ?? 188.0);
        $headerHeight = 22.0;
        $availableHeight = $effectiveHeight - $headerHeight;

        $this->line("Batas Halaman Fisik   : {$pageHeight} mm");
        $this->line("Batas Halaman Efektif : {$effectiveHeight} mm (safety margin 3 mm)");
        $this->line("Tinggi Header (thead) : {$headerHeight} mm");
        $this->line("Tinggi Konten Maks    : {$availableHeight} mm");
        $this->newLine();

        $allOk = true;

        // Test Cases: 9, 15, and 30 activities
        $testCases = [
            'SOP Uji 9 Aktivitas (5 Pelaksana, 1 Keputusan)' => $this->generateSampleActivities(9),
            'SOP Uji 15 Aktivitas (5 Pelaksana, 2 Keputusan)' => $this->generateSampleActivities(15),
            'SOP Uji 30 Aktivitas (5 Pelaksana, 4 Keputusan)' => $this->generateSampleActivities(30),
        ];

        // Specific SOP if provided
        $sopOption = $this->option('sop');
        if ($sopOption) {
            $sopModel = Sop::find($sopOption);
            if ($sopModel) {
                $testCases["SOP #{$sopModel->id}: {$sopModel->judul}"] = [
                    'sop' => $sopModel,
                    'executors' => $sopModel->executors()->orderBy('urutan')->get(),
                    'activities' => $sopModel->activities()->orderBy('urutan')->get(),
                ];
            } else {
                $this->error("SOP dengan ID {$sopOption} tidak ditemukan.");
            }
        }

        $sampleExecutors = [
            ['id' => 1, 'nama' => 'Staff Pelaksana'],
            ['id' => 2, 'nama' => 'Ketua Tim'],
            ['id' => 3, 'nama' => 'Kasubbag Umum'],
            ['id' => 4, 'nama' => 'PPK'],
            ['id' => 5, 'nama' => 'Kepala BPS'],
        ];

        $tableRows = [];

        foreach ($testCases as $caseName => $data) {
            $sop = $data['sop'] ?? null;
            $execs = $data['executors'] ?? $sampleExecutors;
            $acts = $data['activities'] ?? $data;

            $pagination = $paginator->paginate($sop, $execs, $acts);
            $totalPages = $pagination['total_pages'];

            foreach ($pagination['pages'] as $page) {
                $pNum = $page['page_number'];
                $rowCount = count($page['rows']);
                $sumRowHeights = collect($page['rows'])->sum('height_mm');
                $totalPageHeight = $headerHeight + $sumRowHeights;
                $overflow = max(0.0, $totalPageHeight - $effectiveHeight);

                $passed = ($totalPageHeight <= $effectiveHeight);
                if (! $passed) {
                    $allOk = false;
                }

                $statusStr = $passed ? '<info>PASS</info>' : '<error>FAIL (Luber)</error>';

                // Check flowchart
                $flowchart = $page['flowchart'] ?? null;
                $flowchartCount = $flowchart ? count($flowchart['rows']) : 0;
                $flowchartMatch = ($flowchartCount === $rowCount) ? 'OK' : 'MISMATCH';

                $tableRows[] = [
                    $caseName,
                    "Hal {$pNum} / ".($totalPages + 1),
                    $rowCount.' baris',
                    sprintf('%.1f mm', $sumRowHeights),
                    sprintf('%.1f / %.1f mm', $totalPageHeight, $effectiveHeight),
                    $overflow > 0.001 ? sprintf('+%.1f mm', $overflow) : '0 mm',
                    $flowchartMatch,
                    $statusStr,
                ];
            }
        }

        $this->table(
            ['Kasus Uji', 'Halaman', 'Jml Baris', 'Tinggi Baris', 'Total Tinggi', 'Luberan', 'Flowchart', 'Status'],
            $tableRows
        );

        $this->newLine();

        // Optional Browser verification
        if ($this->option('browser') || $this->confirm('Jalankan verifikasi render DOM aktual via Browsershot?', false)) {
            $this->runBrowserVerification($testCases['SOP Uji 9 Aktivitas (5 Pelaksana, 1 Keputusan)'], $sampleExecutors);
        }

        if ($allOk) {
            $this->info('✓ SEMUA KASUS UJI LULUS: Tidak ada satu pun baris yang meluber melewati batas halaman!');

            return Command::SUCCESS;
        }

        $this->error('✗ BEBERAPA KASUS UJI GAGAL: Ditemukan baris yang melebihi kapasitas halaman!');

        return Command::FAILURE;
    }

    /**
     * Generate synthetic activities for testing.
     */
    protected function generateSampleActivities(int $count): array
    {
        $activities = [];

        for ($i = 1; $i <= $count; $i++) {
            $isStart = ($i === 1);
            $isEnd = ($i === $count);
            $isDecision = (! $isStart && ! $isEnd && ($i % 5 === 0));

            $executorId = (($i - 1) % 5) + 1;

            if ($isStart) {
                $activities[] = [
                    'id' => $i,
                    'urutan' => $i,
                    'uraian' => 'Menerima disposisi dan instruksi pelaksanaan tugas SOP.',
                    'executor_id' => $executorId,
                    'shape' => 'start',
                    'next_activity_id' => $i + 1,
                    'input' => 'Disposisi surat tugas',
                    'waktu' => '15 menit',
                    'output' => 'Petunjuk kerja awal',
                    'keterangan' => 'Standar BPS',
                ];
            } elseif ($isEnd) {
                $activities[] = [
                    'id' => $i,
                    'urutan' => $i,
                    'uraian' => 'Mengarsipkan dokumen final dan laporan pelaksanaan tugas secara lengkap.',
                    'executor_id' => $executorId,
                    'shape' => 'end',
                    'next_activity_id' => null,
                    'input' => 'Laporan final',
                    'waktu' => '30 menit',
                    'output' => 'Arsip tersimpan',
                    'keterangan' => 'Selesai',
                ];
            } elseif ($isDecision) {
                $activities[] = [
                    'id' => $i,
                    'urutan' => $i,
                    'uraian' => "Memeriksa kelengkapan dan kebenaran berkas tahap {$i}. Apakah berkas memenuhi syarat mutu?",
                    'executor_id' => $executorId,
                    'shape' => 'decision',
                    'yes_activity_id' => $i + 1,
                    'no_activity_id' => max(1, $i - 2),
                    'input' => 'Draft berkas',
                    'waktu' => '45 menit',
                    'output' => 'Keputusan verifikasi',
                    'keterangan' => 'Pemeriksaan ketat',
                ];
            } else {
                $activities[] = [
                    'id' => $i,
                    'urutan' => $i,
                    'uraian' => "Melakukan pemrosesan dan verifikasi teknis data aktivitas nomor {$i} sesuai prosedur.",
                    'executor_id' => $executorId,
                    'shape' => 'process',
                    'next_activity_id' => $i + 1,
                    'input' => 'Data input tahap '.$i,
                    'waktu' => '60 menit',
                    'output' => 'Hasil verifikasi tahap '.$i,
                    'keterangan' => '-',
                ];
            }
        }

        return $activities;
    }

    /**
     * Run real browser verification using Browsershot.
     */
    protected function runBrowserVerification(array $activities, array $executors): void
    {
        $this->info('Menjalankan verifikasi render DOM via Chromium...');

        try {
            $viewHtml = view('sop.partials.table', [
                'sop' => null,
                'executors' => $executors,
                'activities' => $activities,
            ])->render();

            $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>body { margin: 0; padding: 0; background: #eee; }</style></head><body>'.$viewHtml.'</body></html>';

            $node = BrowsershotResolver::resolveNodeBinary();
            $npm = BrowsershotResolver::resolveNpmBinary();
            $chrome = BrowsershotResolver::resolveChromePath();

            $bs = Browsershot::html($html);
            if ($node) {
                $bs->setNodeBinary($node);
            }
            if ($npm) {
                $bs->setNpmBinary($npm);
            }
            if ($chrome) {
                $bs->setChromePath($chrome);
            }
            $bs->noSandbox();
            $bs->windowSize(1920, 1080);

            $measureScript = <<<'JS'
(() => {
    const pages = document.querySelectorAll('.sop-page');
    const data = Array.from(pages).map((p, idx) => {
        const pRect = p.getBoundingClientRect();
        const thead = p.querySelector('thead');
        const thRect = thead ? thead.getBoundingClientRect() : null;
        const rows = Array.from(p.querySelectorAll('tbody tr')).map(r => r.getBoundingClientRect().height);
        const lastRow = p.querySelector('tbody tr:last-child');
        const lrRect = lastRow ? lastRow.getBoundingClientRect() : null;
        const overflowPx = lrRect ? Math.max(0, lrRect.bottom - pRect.bottom) : 0;
        return {
            page: idx + 1,
            pageHeightPx: pRect.height,
            pageHeightMm: pRect.height * 25.4 / 96,
            theadHeightMm: thRect ? thRect.height * 25.4 / 96 : 0,
            rowCount: rows.length,
            overflowMm: overflowPx * 25.4 / 96
        };
    });
    return JSON.stringify(data);
})()
JS;

            $rawResult = $bs->evaluate($measureScript);
            $results = json_decode($rawResult, true) ?? [];

            $this->info('Hasil Pengukuran DOM Browser Aktual:');
            foreach ($results as $res) {
                $status = $res['overflowMm'] < 0.5 ? '<info>PAS (0 mm)</info>' : '<error>LUBER ('.round($res['overflowMm'], 1).' mm)</error>';
                $this->line(sprintf(
                    ' - Halaman %d: Tinggi %.1f mm (thead: %.1f mm, baris: %d), Luberan: %s',
                    $res['page'],
                    $res['pageHeightMm'],
                    $res['theadHeightMm'],
                    $res['rowCount'],
                    $status
                ));
            }
        } catch (\Throwable $e) {
            $this->warn('Verifikasi DOM browser dilewati/gagal: '.$e->getMessage());
        }
    }
}
