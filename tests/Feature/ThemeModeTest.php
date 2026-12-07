<?php

namespace Tests\Feature;

use App\Models\Sop;
use App\Models\SopActivity;
use App\Models\SopExecutor;
use App\Models\Team;
use App\Models\User;
use App\Services\SopRevisionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeModeTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Team $team;

    protected Sop $sop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->team = Team::create([
            'nama' => 'Tim Statistik Sosial',
            'kode' => '19031',
            'jenis' => 'teknis',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $this->sop = Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->team->id,
            'kategori' => 'reguler',
            'bagian_tim_kerja' => 'Tim Statistik Sosial',
            'nomor_sop' => 'SOP-0-01/19031/2026',
            'nama_sop' => 'SOP Uji Tema',
            'status' => 'final',
            'current_version' => 1,
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'pengesah_nama' => 'Budi Santoso, S.Si.',
            'pengesah_nip' => '198001012005011001',
            'tgl_pembuatan' => '2026-01-10',
            'tgl_revisi' => '2026-01-10',
            'tgl_efektif' => '2026-01-15',
            'dasar_hukum' => ['UU No. 16 Tahun 1997 tentang Statistik'],
            'kualifikasi_pelaksana' => ['Memahami metodologi statistik'],
            'keterkaitan' => ['SOP Pengolahan Data'],
            'peralatan' => ['Komputer dan Jaringan'],
            'peringatan' => ['Data terlambat rilis'],
            'pencatatan_pendataan' => ['Dokumen arsip survei'],
        ]);

        $exec = SopExecutor::create([
            'sop_id' => $this->sop->id,
            'nama' => 'Petugas Statistik',
            'urutan' => 1,
        ]);

        $act1 = SopActivity::create([
            'sop_id' => $this->sop->id,
            'executor_id' => $exec->id,
            'urutan' => 1,
            'uraian' => 'Mengumpulkan data lapangan',
            'shape' => 'start',
            'input' => 'Kuesioner',
            'waktu' => '1 hari',
            'output' => 'Data terkumpul',
        ]);

        $act2 = SopActivity::create([
            'sop_id' => $this->sop->id,
            'executor_id' => $exec->id,
            'urutan' => 2,
            'uraian' => 'Menyusun laporan akhir',
            'shape' => 'end',
            'input' => 'Data terkumpul',
            'waktu' => '1 hari',
            'output' => 'Laporan statistik',
        ]);

        $act1->update(['next_activity_id' => $act2->id]);

        SopRevisionService::record($this->sop, 'finalized', 'SOP difinalkan', $this->user);
    }

    /**
     * Layout app dan guest memuat skrip tema inline sebelum <link> CSS dan komponen theme-switcher.
     */
    public function test_app_and_guest_layouts_include_inline_theme_script_before_css_and_theme_switcher(): void
    {
        // 1. Guest layout (/login)
        $guestResponse = $this->get(route('login'));
        $guestResponse->assertOk();
        $guestHtml = $guestResponse->getContent();

        $this->assertStringContainsString("localStorage.getItem('sopacak-theme')", $guestHtml);
        $this->assertStringContainsString("setAttribute('data-theme'", $guestHtml);
        $this->assertStringContainsString("setAttribute('data-theme-pref'", $guestHtml);
        $this->assertStringContainsString('id="guest-theme-switcher"', $guestHtml);
        $this->assertStringContainsString('Terang', $guestHtml);
        $this->assertStringContainsString('Gelap', $guestHtml);
        $this->assertStringContainsString('Ikuti perangkat', $guestHtml);

        $guestScriptPos = strpos($guestHtml, "localStorage.getItem('sopacak-theme')");
        $guestCssPos = strpos($guestHtml, '<link rel="stylesheet"');
        if ($guestCssPos === false) {
            $guestCssPos = strpos($guestHtml, 'app.css');
        }
        $this->assertNotFalse($guestScriptPos);
        $this->assertNotFalse($guestCssPos);
        $this->assertLessThan($guestCssPos, $guestScriptPos, 'Skrip tema inline di guest layout harus muncul sebelum CSS');

        // 2. App layout (/dashboard)
        $appResponse = $this->actingAs($this->user)->get(route('dashboard'));
        $appResponse->assertOk();
        $appHtml = $appResponse->getContent();

        $this->assertStringContainsString("localStorage.getItem('sopacak-theme')", $appHtml);
        $this->assertStringContainsString("setAttribute('data-theme'", $appHtml);
        $this->assertStringContainsString("setAttribute('data-theme-pref'", $appHtml);
        $this->assertStringContainsString('id="topbar-theme-switcher"', $appHtml);
        $this->assertStringContainsString('Terang', $appHtml);
        $this->assertStringContainsString('Gelap', $appHtml);
        $this->assertStringContainsString('Ikuti perangkat', $appHtml);

        $appScriptPos = strpos($appHtml, "localStorage.getItem('sopacak-theme')");
        $appCssPos = strpos($appHtml, '<link rel="stylesheet"');
        if ($appCssPos === false) {
            $appCssPos = strpos($appHtml, 'app.css');
        }
        $this->assertNotFalse($appScriptPos);
        $this->assertNotFalse($appCssPos);
        $this->assertLessThan($appCssPos, $appScriptPos, 'Skrip tema inline di app layout harus muncul sebelum CSS');
    }

    /**
     * Layout cetak (SOP, versi lama, Rekap) tidak memuat skrip tema, 'data-theme', maupun theme-switcher;
     * HTML cover/table/rekap print tidak memuat kelas dark: maupun token tema; footer/header PDF tidak berubah.
     */
    public function test_print_layouts_and_document_partials_remain_strictly_light_without_theme_scripts_or_tokens(): void
    {
        // 1. SOP Print
        $sopPrint = $this->actingAs($this->user)->get(route('sop.print', $this->sop));
        $sopPrint->assertOk();
        $sopPrintHtml = $sopPrint->getContent();

        $this->assertStringNotContainsString('sopacak-theme', $sopPrintHtml);
        $this->assertStringNotContainsString('data-theme', $sopPrintHtml);
        $this->assertStringNotContainsString('theme-switcher', $sopPrintHtml);
        $this->assertStringNotContainsString('dark:', $sopPrintHtml);
        $this->assertStringNotContainsString('var(--surface', $sopPrintHtml);
        $this->assertStringNotContainsString('var(--page', $sopPrintHtml);
        $this->assertStringContainsString('color-scheme: light', $sopPrintHtml);

        // 2. SOP Old Version Print
        $versionPrint = $this->actingAs($this->user)->get(route('sop.version.print', ['sop' => $this->sop, 'version' => 1]));
        $versionPrint->assertOk();
        $versionPrintHtml = $versionPrint->getContent();

        $this->assertStringNotContainsString('sopacak-theme', $versionPrintHtml);
        $this->assertStringNotContainsString('data-theme', $versionPrintHtml);
        $this->assertStringNotContainsString('theme-switcher', $versionPrintHtml);
        $this->assertStringNotContainsString('dark:', $versionPrintHtml);

        // 3. Rekap Print
        $rekapPrint = $this->actingAs($this->user)->get(route('rekap.print'));
        $rekapPrint->assertOk();
        $rekapPrintHtml = $rekapPrint->getContent();

        $this->assertStringNotContainsString('sopacak-theme', $rekapPrintHtml);
        $this->assertStringNotContainsString('data-theme', $rekapPrintHtml);
        $this->assertStringNotContainsString('theme-switcher', $rekapPrintHtml);
        $this->assertStringNotContainsString('dark:', $rekapPrintHtml);
        $this->assertStringNotContainsString('var(--surface', $rekapPrintHtml);
        $this->assertStringNotContainsString('var(--chart-', $rekapPrintHtml);
        $this->assertStringContainsString('color-scheme: light', $rekapPrintHtml);

        // 4. Partial Cover & Table langsung
        $coverHtml = view('sop.partials.cover', ['data' => $this->sop])->render();
        $this->assertStringNotContainsString('dark:', $coverHtml);
        $this->assertStringNotContainsString('var(--surface', $coverHtml);
        $this->assertStringNotContainsString('var(--text', $coverHtml);

        $tableHtml = view('sop.partials.table', [
            'sop' => $this->sop,
            'executors' => $this->sop->executors()->orderBy('urutan')->get(),
            'activities' => $this->sop->activities()->orderBy('urutan')->get(),
        ])->render();
        $this->assertStringNotContainsString('dark:', $tableHtml);
        $this->assertStringNotContainsString('var(--surface', $tableHtml);
        $this->assertStringNotContainsString('var(--text', $tableHtml);

        // 5. PDF Header & Footer di SopRekapPrintController tidak berubah
        $controllerSource = (string) file_get_contents(app_path('Http/Controllers/SopRekapPrintController.php'));
        $this->assertStringContainsString('Aplikasi SOP BPS Kabupaten Bangka Barat | Dicetak ', $controllerSource);
        $this->assertStringContainsString('Halaman <span class="pageNumber"></span> dari <span class="totalPages"></span>', $controllerSource);
    }

    /**
     * Kontras teks-latar untuk pasangan inti (text/surface, text-2/surface, accent-text/surface,
     * putih/accent, status badge) >= 4.5:1 pada kedua mode (WCAG AA), dan border-strong >= 3.0:1.
     */
    public function test_theme_tokens_meet_wcag_contrast_ratios_in_both_light_and_dark_modes(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        $lightBlock = $this->extractCssBlock($css, ':root');
        $darkBlock = $this->extractCssBlock($css, '[data-theme="dark"]');

        $lightTokens = $this->parseCssVariables($lightBlock);
        $darkTokens = $this->parseCssVariables($darkBlock);

        foreach (['light' => $lightTokens, 'dark' => $darkTokens] as $mode => $tokens) {
            // Pasangan teks utama >= 4.5:1
            $this->assertGreaterThanOrEqual(
                4.5,
                $this->wcagContrast($tokens['--text'], $tokens['--surface']),
                "Kontras --text di atas --surface pada mode {$mode} kurang dari 4.5:1"
            );
            $this->assertGreaterThanOrEqual(
                4.5,
                $this->wcagContrast($tokens['--text'], $tokens['--surface-2']),
                "Kontras --text di atas --surface-2 pada mode {$mode} kurang dari 4.5:1"
            );
            $this->assertGreaterThanOrEqual(
                4.5,
                $this->wcagContrast($tokens['--text'], $tokens['--page']),
                "Kontras --text di atas --page pada mode {$mode} kurang dari 4.5:1"
            );

            // Pasangan teks sekunder (--text-2) >= 4.5:1
            $this->assertGreaterThanOrEqual(
                4.5,
                $this->wcagContrast($tokens['--text-2'], $tokens['--surface']),
                "Kontras --text-2 di atas --surface pada mode {$mode} kurang dari 4.5:1"
            );
            $this->assertGreaterThanOrEqual(
                4.5,
                $this->wcagContrast($tokens['--text-2'], $tokens['--surface-2']),
                "Kontras --text-2 di atas --surface-2 pada mode {$mode} kurang dari 4.5:1"
            );

            // Pasangan accent-text di atas surface >= 4.5:1
            $this->assertGreaterThanOrEqual(
                4.5,
                $this->wcagContrast($tokens['--accent-text'], $tokens['--surface']),
                "Kontras --accent-text di atas --surface pada mode {$mode} kurang dari 4.5:1"
            );

            // Putih (--on-accent) di atas --accent >= 4.5:1
            $this->assertGreaterThanOrEqual(
                4.5,
                $this->wcagContrast($tokens['--on-accent'], $tokens['--accent']),
                "Kontras --on-accent di atas --accent pada mode {$mode} kurang dari 4.5:1"
            );

            // Segmented control aktif: --accent-text di atas --accent-muted >= 4.5:1
            $this->assertGreaterThanOrEqual(
                4.5,
                $this->wcagContrast($tokens['--accent-text'], $tokens['--accent-muted']),
                "Kontras --accent-text di atas --accent-muted pada mode {$mode} kurang dari 4.5:1"
            );

            // Badge tim: --team-badge-text di atas --team-badge-bg >= 4.5:1
            $this->assertGreaterThanOrEqual(
                4.5,
                $this->wcagContrast($tokens['--team-badge-text'], $tokens['--team-badge-bg']),
                "Kontras badge tim pada mode {$mode} kurang dari 4.5:1"
            );

            // Badge purple (Dipulihkan / Selesai): --purple-text di atas --purple-bg >= 4.5:1
            $this->assertGreaterThanOrEqual(
                4.5,
                $this->wcagContrast($tokens['--purple-text'], $tokens['--purple-bg']),
                "Kontras badge purple pada mode {$mode} kurang dari 4.5:1"
            );

            // Label sumbu grafik (--chart-label / --text-2) di atas --surface >= 4.5:1
            $this->assertGreaterThanOrEqual(
                4.5,
                $this->wcagContrast($tokens['--chart-label'], $tokens['--surface']),
                "Kontras label sumbu grafik di atas --surface pada mode {$mode} kurang dari 4.5:1"
            );

            // Status badges (success, warning, danger) >= 4.5:1
            $this->assertGreaterThanOrEqual(
                4.5,
                $this->wcagContrast($tokens['--success-text'], $tokens['--success-bg']),
                "Kontras badge success pada mode {$mode} kurang dari 4.5:1"
            );
            $this->assertGreaterThanOrEqual(
                4.5,
                $this->wcagContrast($tokens['--warning-text'], $tokens['--warning-bg']),
                "Kontras badge warning / kotak peringatan pada mode {$mode} kurang dari 4.5:1"
            );
            $this->assertGreaterThanOrEqual(
                4.5,
                $this->wcagContrast($tokens['--danger-text'], $tokens['--danger-bg']),
                "Kontras badge danger pada mode {$mode} kurang dari 4.5:1"
            );

            // Batas kontrol / ikon (--border-strong) di atas --surface >= 3.0:1
            $this->assertGreaterThanOrEqual(
                3.0,
                $this->wcagContrast($tokens['--border-strong'], $tokens['--surface']),
                "Kontras --border-strong di atas --surface pada mode {$mode} kurang dari 3.0:1"
            );
        }
    }

    /**
     * Memindai resources/views dan memastikan tidak ada kelas bg-white, bg-slate-*, text-slate-*,
     * border-slate-*, divide-slate-*, atau warna hex tetap pada elemen layar di luar allowlist dokumen,
     * serta tidak ada sisa TODO putaran 2 di app.css.
     */
    public function test_views_have_no_hardcoded_light_or_slate_or_hex_classes_outside_allowlist(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));
        $this->assertStringNotContainsString('TODO putaran 2', $css, 'Blok pengaman sementara TODO putaran 2 harus sudah dihapus dari app.css');

        // Allowlist eksplisit untuk dokumen yang wajib selalu terang & elemen sidebar navy tetap
        $allowedDocumentViews = [
            'sop/partials/cover.blade.php',
            'sop/partials/table.blade.php',
            'sop/print.blade.php',
            'sop/pdf-error.blade.php',
            'rekap/print.blade.php',
            'rekap/pdf-error.blade.php',
        ];

        $viewsRoot = str_replace('\\', '/', resource_path('views'));
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($viewsRoot, \FilesystemIterator::SKIP_DOTS)
        );

        $violations = [];

        foreach ($iterator as $fileInfo) {
            if (! $fileInfo->isFile() || ! str_ends_with($fileInfo->getFilename(), '.blade.php')) {
                continue;
            }

            $fullPath = str_replace('\\', '/', $fileInfo->getPathname());
            $relPath = ltrim(substr($fullPath, strlen($viewsRoot)), '/');

            if (in_array($relPath, $allowedDocumentViews, true)) {
                continue;
            }

            $content = (string) file_get_contents($fullPath);

            // Pada komponen rekap-chart, kecualikan cabang khusus mode cetak ($isPrint)
            if ($relPath === 'components/rekap-chart.blade.php') {
                $content = (string) preg_replace('/\{\{--\s*Mode Cetak[\s\S]*?@endif\s*@endforeach/', '@endforeach', $content);
                $content = (string) preg_replace('/\{\{--\s*Legenda Mode Cetak[\s\S]*?@endif/', '', $content);
                $content = (string) preg_replace('/@if\s*\(\$isPrint\)[\s\S]*?@endif/', '', $content);
                $content = (string) preg_replace('/\$isPrint\s*\?\s*\'#[0-9A-Fa-f]+\'\s*:/', '', $content);
            }

            // Pada layout app.blade.php, sidebar (#app-sidebar) selalu navy gelap di kedua mode
            if ($relPath === 'layouts/app.blade.php') {
                $content = (string) preg_replace('/<aside\s+id="app-sidebar"[\s\S]*?<\/aside>/', '', $content);
            }

            $lines = preg_split('/\r?\n/', $content) ?: [];

            foreach ($lines as $idx => $line) {
                // Allowlist: pembungkus lembar kertas pratinjau (.sop-page, .sop-cover-sheet, .sop-paper-sheet) tetap putih
                if (
                    str_contains($line, 'sop-paper-sheet')
                    || str_contains($line, 'sop-page')
                    || str_contains($line, 'sop-cover-sheet')
                ) {
                    continue;
                }

                if (preg_match_all(
                    '/(\bbg-white\b|\bbg-slate-[a-z0-9\/-]+|\btext-slate-[a-z0-9\/-]+|\bborder-slate-[a-z0-9\/-]+|\bdivide-slate-[a-z0-9\/-]+|\b(?:bg|text|border|from|to|via|ring)-\[#[0-9A-Fa-f]{3,8}\]|(?:fill|stroke)="#[0-9A-Fa-f]{3,8}")/',
                    $line,
                    $matches
                )) {
                    $lineNum = $idx + 1;
                    $violations[] = "{$relPath}:{$lineNum} -> " . implode(', ', $matches[0]);
                }
            }
        }

        $this->assertEmpty(
            $violations,
            "Ditemukan kelas warna tetap di luar allowlist:\n" . implode("\n", $violations)
        );
    }

    /**
     * Halaman Daftar SOP merender nomor SOP 19 karakter utuh tanpa kelas truncate/ellipsis pada selnya.
     */
    public function test_sop_index_renders_full_19_char_sop_number_without_truncate_or_ellipsis(): void
    {
        $sop19 = Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->team->id,
            'kategori' => 'reguler',
            'bagian_tim_kerja' => 'Tim Statistik Sosial',
            'nomor_sop' => 'SOP-0-01/19035/2026',
            'nama_sop' => 'SOP Uji Nomor Panjang Utuh',
            'status' => 'final',
            'current_version' => 1,
            'tgl_pembuatan' => '2026-02-01',
            'tgl_efektif' => '2026-02-05',
        ]);

        $response = $this->actingAs($this->user)->get(route('sop.index'));
        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('SOP-0-01/19035/2026', $html);
        $this->assertStringContainsString('min-w-[190px]', $html);

        // Pastikan span yang membungkus nomor SOP tidak memakai kelas truncate atau text-ellipsis
        $pattern = '/<td[^>]*>[\s\S]*?' . preg_quote($sop19->nomor_sop, '/') . '[\s\S]*?<\/td>/';
        $this->assertMatchesRegularExpression($pattern, $html);
        preg_match($pattern, $html, $cellMatch);
        $cellHtml = $cellMatch[0] ?? '';

        $this->assertStringNotContainsString('truncate', $cellHtml, 'Sel Nomor SOP tidak boleh memakai kelas truncate');
        $this->assertStringNotContainsString('text-ellipsis', $cellHtml, 'Sel Nomor SOP tidak boleh memakai kelas text-ellipsis');
        $this->assertStringContainsString('whitespace-nowrap', $cellHtml, 'Sel Nomor SOP wajib memakai whitespace-nowrap');
    }

    private function extractCssBlock(string $css, string $selector): string
    {
        $pos = strpos($css, $selector);
        $this->assertNotFalse($pos, "Selector {$selector} tidak ditemukan di app.css");
        $openBrace = strpos($css, '{', $pos);
        $closeBrace = strpos($css, '}', (int) $openBrace);

        return substr($css, (int) $openBrace + 1, (int) $closeBrace - (int) $openBrace - 1);
    }

    /**
     * @return array<string, string>
     */
    private function parseCssVariables(string $block): array
    {
        preg_match_all('/(--[a-zA-Z0-9-]+)\s*:\s*(#[0-9a-fA-F]{6})\s*;/', $block, $matches, PREG_SET_ORDER);
        $vars = [];
        foreach ($matches as $m) {
            $vars[$m[1]] = strtoupper($m[2]);
        }

        return $vars;
    }

    private function wcagContrast(string $hex1, string $hex2): float
    {
        $l1 = $this->relativeLuminance($hex1);
        $l2 = $this->relativeLuminance($hex2);

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    private function relativeLuminance(string $hex): float
    {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex, 0, 2)) / 255;
        $g = hexdec(substr($hex, 2, 2)) / 255;
        $b = hexdec(substr($hex, 4, 2)) / 255;

        $rLin = $r <= 0.03928 ? $r / 12.92 : pow(($r + 0.055) / 1.055, 2.4);
        $gLin = $g <= 0.03928 ? $g / 12.92 : pow(($g + 0.055) / 1.055, 2.4);
        $bLin = $b <= 0.03928 ? $b / 12.92 : pow(($b + 0.055) / 1.055, 2.4);

        return 0.2126 * $rLin + 0.7152 * $gLin + 0.0722 * $bLin;
    }
}
