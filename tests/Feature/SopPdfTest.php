<?php

namespace Tests\Feature;

use App\Models\Sop;
use App\Models\SopActivity;
use App\Models\SopExecutor;
use App\Models\User;
use App\Services\BrowsershotResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class SopPdfTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Sop $sop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->sop = Sop::create([
            'user_id' => $this->user->id,
            'nomor_sop' => 'SOP/01/BPS/2026',
            'nama_sop' => 'Pengajuan Cuti Pegawai',
            'status' => 'draft',
            'current_version' => 1,
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'tanggal_pembuatan' => '2026-01-05',
            'tanggal_berlaku' => '2026-01-10',
            'dasar_hukum' => ['UU No. 5 Tahun 2014'],
            'kualifikasi_pelaksana' => ['Memahami hak cuti'],
            'keterkaitan' => ['SOP Presensi'],
            'peralatan' => ['Komputer', 'Koneksi Internet'],
            'peringatan' => ['Pengajuan minimal 3 hari sebelumnya'],
            'pencatatan_pendataan' => ['Buku registrasi cuti'],
        ]);

        $exec1 = SopExecutor::create([
            'sop_id' => $this->sop->id,
            'nama' => 'Pegawai Pemohon',
            'urutan' => 1,
        ]);

        $exec2 = SopExecutor::create([
            'sop_id' => $this->sop->id,
            'nama' => 'Kepala BPS',
            'urutan' => 2,
        ]);

        SopActivity::create([
            'sop_id' => $this->sop->id,
            'executor_id' => $exec1->id,
            'urutan' => 1,
            'uraian' => 'Mengisi form cuti',
            'shape' => 'start',
            'input' => 'Form cuti',
            'waktu' => '15 menit',
            'output' => 'Form terisi',
        ]);

        SopActivity::create([
            'sop_id' => $this->sop->id,
            'executor_id' => $exec2->id,
            'urutan' => 2,
            'uraian' => 'Menyetujui cuti',
            'shape' => 'end',
            'input' => 'Form cuti terisi',
            'waktu' => '1 hari',
            'output' => 'Surat izin cuti',
        ]);
    }

    protected function tearDown(): void
    {
        BrowsershotResolver::fakeAvailable(null);

        parent::tearDown();
    }

    public function test_sop_print_route_returns_200_and_supports_auto_print(): void
    {
        // Without auto
        $response = $this->actingAs($this->user)->get(route('sop.print', $this->sop));
        $response->assertStatus(200);
        $response->assertSee('Pengajuan Cuti Pegawai');
        $response->assertDontSee("window.addEventListener('load'", false);

        // With auto=1
        $responseAuto = $this->actingAs($this->user)->get(route('sop.print', ['sop' => $this->sop, 'auto' => 1]));
        $responseAuto->assertStatus(200);
        $responseAuto->assertSee("window.addEventListener('load'", false);
    }

    public function test_sop_pdf_route_returns_friendly_message_and_disabled_button_when_browsershot_unavailable(): void
    {
        Config::set('services.browsershot.chrome', null);
        Config::set('services.browsershot.auto_detect', false);

        // 1. Kunjungi rute unduh PDF saat tidak ada Chrome
        $response = $this->actingAs($this->user)->get(route('sop.pdf', $this->sop));
        $response->assertStatus(200);
        $response->assertSee('PDF otomatis tidak tersedia di server ini. Gunakan Cetak lalu Simpan sebagai PDF.');
        $response->assertSee(route('sop.print', $this->sop));

        // 2. Kunjungi halaman detail SOP: tombol unduh PDF harus tampil disabled dengan tooltip
        $responseShow = $this->actingAs($this->user)->get(route('sop.show', $this->sop));
        $responseShow->assertStatus(200);
        $responseShow->assertSee('disabled', false);
        $responseShow->assertSee('title="PDF otomatis tidak tersedia di server ini. Gunakan Cetak lalu Simpan sebagai PDF."', false);
    }

    public function test_sop_pdf_route_returns_pdf_when_browsershot_available(): void
    {
        if (! BrowsershotResolver::isAvailable()) {
            $this->markTestSkipped('Puppeteer / Chrome binary not available in this environment.');
        }

        $response = $this->actingAs($this->user)->get(route('sop.pdf', $this->sop));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('SOP-sop01bps2026-v1.pdf', $response->headers->get('Content-Disposition') ?? '');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_sop_pdf_route_handles_runtime_failure_gracefully_without_500(): void
    {
        Log::shouldReceive('error')->atLeast()->once();

        // Fake available true so controller proceeds to try rendering, but force execution failure
        BrowsershotResolver::fakeAvailable(true);
        Config::set('services.browsershot.chrome', 'C:/non_existent_chrome_binary_xyz.exe');

        $response = $this->actingAs($this->user)->get(route('sop.pdf', $this->sop));

        $response->assertStatus(200);
        $response->assertSee('PDF gagal dibuat. Silakan gunakan tombol Cetak lalu pilih Simpan sebagai PDF.');
        $response->assertSee('Buka Dialog Cetak');
    }

    public function test_sop_pdf_check_command_runs_successfully(): void
    {
        if (! BrowsershotResolver::isAvailable()) {
            $this->markTestSkipped('Puppeteer / Chrome binary not available in this environment.');
        }

        $this->artisan('sop:pdf-check')
            ->expectsOutputToContain('STATUS AKHIR: OK')
            ->assertExitCode(0);
    }

    public function test_sop_pdf_check_command_fails_gracefully_when_dependencies_missing(): void
    {
        Config::set('services.browsershot.chrome', null);
        Config::set('services.browsershot.auto_detect', false);

        $this->artisan('sop:pdf-check')
            ->expectsOutputToContain('STATUS AKHIR: GAGAL')
            ->assertExitCode(1);
    }
}
