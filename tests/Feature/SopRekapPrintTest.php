<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\Sop;
use App\Models\Team;
use App\Models\User;
use App\Services\BrowsershotResolver;
use App\Services\SopRekapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class SopRekapPrintTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->team = Team::create([
            'nama' => 'Tim Statistik Sosial',
            'jenis' => 'teknis',
            'urutan' => 1,
            'aktif' => true,
        ]);

        Setting::set('pengesah_jabatan', 'Kepala BPS Kabupaten Bangka Barat');
        Setting::set('pengesah_nama', 'Budi Santoso, S.Si.');
        Setting::set('pengesah_nip', '198001012005011001');

        SopRekapService::clearCache();
    }

    protected function tearDown(): void
    {
        BrowsershotResolver::fakeAvailable(null);

        parent::tearDown();
    }

    /**
     * Tamu harus diarahkan ke halaman login.
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $resPrint = $this->get(route('rekap.print'));
        $resPrint->assertRedirect(route('login'));

        $resPdf = $this->get(route('rekap.pdf'));
        $resPdf->assertRedirect(route('login'));
    }

    /**
     * Rute /rekap/cetak mengembalikan 200 dan memuat seluruh elemen dokumen resmi.
     */
    public function test_rekap_cetak_returns_official_document_view(): void
    {
        $currentYear = (int) date('Y');

        Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->team->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'tgl_pembuatan' => "{$currentYear}-05-01",
            'nama_sop' => 'SOP Sosial 1',
        ]);

        SopRekapService::clearCache();

        $response = $this->actingAs($this->user)->get(route('rekap.print'));
        $response->assertOk();

        // 1. Kop BPS
        $response->assertSee('BADAN PUSAT STATISTIK');
        $response->assertSee('BPS KABUPATEN BANGKA BARAT');

        // 2. Judul Dokumen
        $response->assertSee('REKAPITULASI STANDAR OPERASIONAL PROSEDUR');
        $response->assertSee('Periode Tahun');
        $response->assertSee('Kategori: Semua Kategori');

        // 3. Tabel Ringkasan
        $response->assertSee('Total SOP');
        $response->assertSee('SOP Final');
        $response->assertSee('SOP Draft');
        $response->assertSee('Revisi Dicatat');

        // 4. Dua Tabel Rekapitulasi
        $response->assertSee('I. Rekapitulasi per Tahun');
        $response->assertSee('II. Rekapitulasi per Tim dan Tahun');
        $response->assertSee('Tim Statistik Sosial');
        $response->assertSee('Selisih thd');
        $response->assertSee('Tahun Lalu');

        // 5. Catatan Kaki
        $response->assertSee('Tahun dihitung dari Tgl Pembuatan pada cover SOP');

        // 6. Blok Tanda Tangan (default aktif)
        $response->assertSee('Mengetahui,');
        $response->assertSee('Kepala BPS Kabupaten Bangka Barat');
        $response->assertSee('Budi Santoso, S.Si.');
        $response->assertSee('198001012005011001');

        // Pastikan blok tanda tangan hanya muncul satu kali
        $this->assertEquals(1, substr_count($response->getContent(), 'Mengetahui,'));

        // 7. Latar belakang putih bersih
        $response->assertSee('background: #FFFFFF !important', false);

        // 8. TIDAK memuat penanda "INI", "(berjalan)", atau legenda "Tahun berjalan" pada dokumen cetak
        $response->assertDontSee('>INI<', false);
        $response->assertDontSee('(berjalan)');
        $response->assertDontSee('Tahun Berjalan');

        // Default tanpa auto print
        $response->assertDontSee("window.addEventListener('load'", false);
    }

    /**
     * Dokumen cetak tidak memuat penanda layar "INI", "(berjalan)", maupun legenda "Tahun Berjalan".
     */
    public function test_rekap_cetak_does_not_contain_screen_markers(): void
    {
        $response = $this->actingAs($this->user)->get(route('rekap.print'));
        $response->assertOk();

        $response->assertDontSee('>INI<', false);
        $response->assertDontSee('(berjalan)');
        $response->assertDontSee('Tahun Berjalan');
        $response->assertSee('SOP Final');
        $response->assertSee('SOP Draft');
    }

    /**
     * Dengan 25 tim, blok tanda tangan tidak berdiri sendirian di halaman baru.
     */
    public function test_matrix_with_25_teams_ensures_signature_is_not_orphaned(): void
    {
        // Buat tim tambahan sehingga total menjadi 25 tim
        for ($i = 2; $i <= 25; $i++) {
            Team::create([
                'nama' => "Tim Kerja Bidang {$i}",
                'jenis' => 'teknis',
                'urutan' => $i,
                'aktif' => true,
            ]);
        }

        SopRekapService::clearCache();

        $response = $this->actingAs($this->user)->get(route('rekap.print'));
        $response->assertOk();

        $content = $response->getContent();

        // Pastikan disisipkan pemisah halaman sebelum baris akhir agar halaman terakhir memuat beberapa baris tim bersama TTD
        $this->assertStringContainsString('page-break-before: always; break-before: page;', $content);
        // Blok tanda tangan tetap ada tepat satu kali
        $this->assertEquals(1, substr_count($content, 'Mengetahui,'));
    }

    /**
     * Parameter auto=1 memicu skrip window.print() otomatis.
     */
    public function test_rekap_cetak_supports_auto_print(): void
    {
        $response = $this->actingAs($this->user)->get(route('rekap.print', ['auto' => 1]));
        $response->assertOk();
        $response->assertSee("window.addEventListener('load'", false);
    }

    /**
     * Parameter ttd=0 menonaktifkan blok tanda tangan.
     */
    public function test_rekap_cetak_can_exclude_signature_block(): void
    {
        $response = $this->actingAs($this->user)->get(route('rekap.print', ['ttd' => 0]));
        $response->assertOk();
        $response->assertDontSee('Mengetahui,');
        $response->assertDontSee('Budi Santoso, S.Si.');
    }

    /**
     * Parameter tahun terbalik (dari > sampai) otomatis dinormalisasi.
     */
    public function test_rekap_cetak_normalizes_inverted_year_range(): void
    {
        $response = $this->actingAs($this->user)->get(route('rekap.print', [
            'dari' => 2026,
            'sampai' => 2022,
        ]));

        $response->assertOk();
        $response->assertSee('Periode Tahun 2022 &ndash; 2026', false);
    }

    /**
     * Parameter kategori tidak valid dinormalisasi ke 'semua'.
     */
    public function test_rekap_cetak_whitelists_category(): void
    {
        $response = $this->actingAs($this->user)->get(route('rekap.print', [
            'kategori' => 'kategori_ilegal',
        ]));

        $response->assertOk();
        $response->assertSee('Kategori: Semua Kategori');
    }

    /**
     * /rekap/pdf menampilkan fallback ramah saat Browsershot tidak tersedia.
     */
    public function test_rekap_pdf_returns_friendly_error_page_when_browsershot_unavailable(): void
    {
        BrowsershotResolver::fakeAvailable(false);

        $response = $this->actingAs($this->user)->get(route('rekap.pdf'));

        $response->assertOk();
        $response->assertSee('Unduh PDF Belum Tersedia');
        $response->assertSee(route('rekap.print'));
    }

    /**
     * /rekap/pdf mengembalikan unduhan PDF saat Browsershot tersedia.
     */
    public function test_rekap_pdf_returns_pdf_attachment_when_browsershot_available(): void
    {
        if (! BrowsershotResolver::isAvailable()) {
            $this->markTestSkipped('Puppeteer / Chrome binary tidak tersedia di environment ini.');
        }

        $response = $this->actingAs($this->user)->get(route('rekap.pdf', [
            'dari' => 2025,
            'sampai' => 2026,
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('Rekap-SOP-2025-2026.pdf', $response->headers->get('Content-Disposition') ?? '');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    /**
     * /rekap/pdf menangani kegagalan runtime dengan aman tanpa error 500.
     */
    public function test_rekap_pdf_handles_runtime_failure_gracefully_without_500(): void
    {
        Log::shouldReceive('error')->atLeast()->once();

        BrowsershotResolver::fakeAvailable(true);
        Config::set('services.browsershot.chrome', 'C:/non_existent_chrome_xyz.exe');

        $response = $this->actingAs($this->user)->get(route('rekap.pdf'));

        $response->assertOk();
        $response->assertSee('PDF gagal dibuat. Silakan gunakan tombol Cetak lalu pilih Simpan sebagai PDF.');
        $response->assertSee('Buka Dialog Cetak Dokumen');
    }

    /**
     * Halaman /rekap memuat tombol Cetak, Unduh PDF, dan teks bantu.
     */
    public function test_rekap_page_displays_official_print_and_pdf_buttons(): void
    {
        $response = $this->actingAs($this->user)->get(route('rekap'));
        $response->assertOk();

        // Tombol Cetak menuju /rekap/cetak
        $response->assertSee(route('rekap.print', [
            'dari' => (int) date('Y') - 4,
            'sampai' => (int) date('Y'),
            'kategori' => 'semua',
            'ttd' => 1,
            'auto' => 1,
        ]));

        // Teks bantu
        $response->assertSee('Untuk hasil terbaik gunakan');
        $response->assertSee('Unduh PDF');
        $response->assertSee('Sertakan tanda tangan');
    }
}
