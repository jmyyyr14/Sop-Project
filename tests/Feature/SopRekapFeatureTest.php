<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\Sop\RekapIndex;
use App\Livewire\Sop\SopIndex;
use App\Models\Sop;
use App\Models\Team;
use App\Models\User;
use App\Services\SopRekapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SopRekapFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $pegawai;

    protected Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->pegawai = User::factory()->create([
            'role' => 'pegawai',
        ]);

        $this->team = Team::create([
            'nama' => 'Tim Statistik Sosial',
            'jenis' => 'teknis',
            'urutan' => 1,
            'aktif' => true,
        ]);

        SopRekapService::clearCache();
    }

    /**
     * Dashboard memuat kartu rekap, tautan /rekap, dan tautan /sop?tahun=...
     */
    public function test_dashboard_displays_rekap_card_and_year_links(): void
    {
        Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => $this->team->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'tgl_pembuatan' => '2026-05-01',
            'nama_sop' => 'SOP Dashboard 2026',
        ]);

        SopRekapService::clearCache();

        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('Rekap SOP per Tahun');
        $response->assertSee('Jumlah SOP berdasarkan tahun pembuatan');
        $response->assertSee(route('rekap'));
        $response->assertSee(route('sop.index', ['tahun' => 2026]));
        $response->assertSee('5 tahun terakhir');
        $response->assertSee('Semua tahun');
    }

    /**
     * /rekap 200 untuk admin dan pegawai.
     */
    public function test_rekap_page_accessible_by_admin_and_pegawai(): void
    {
        // Admin
        $resAdmin = $this->actingAs($this->admin)->get(route('rekap'));
        $resAdmin->assertOk();
        $resAdmin->assertSee('Rekap SOP');
        $resAdmin->assertSee('Matriks Tim');

        // Pegawai
        $resPegawai = $this->actingAs($this->pegawai)->get(route('rekap'));
        $resPegawai->assertOk();
        $resPegawai->assertSee('Rekap SOP');
        $resPegawai->assertSee('Matriks Tim');
    }

    /**
     * CSV berisi header dan baris yang benar dengan BOM dan titik koma.
     */
    public function test_csv_download_has_correct_headers_rows_bom_and_semicolon(): void
    {
        Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => $this->team->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'tgl_pembuatan' => '2026-03-15',
            'nama_sop' => 'SOP Sosial 2026',
        ]);

        Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => null,
            'kategori' => 'inovasi',
            'status' => 'draft',
            'tgl_pembuatan' => '2026-04-20',
            'nama_sop' => 'SOP Inovasi 2026',
        ]);

        SopRekapService::clearCache();

        $test = Livewire::actingAs($this->admin)
            ->test(RekapIndex::class)
            ->set('tahunMulai', 2025)
            ->set('tahunSampai', 2026)
            ->call('downloadCsv');

        $test->assertFileDownloaded('rekap-sop-2025-2026.csv');

        $downloadEffect = data_get($test->effects, 'download');
        $this->assertNotNull($downloadEffect);

        $rawContent = base64_decode($downloadEffect['content']);

        // Periksa BOM UTF-8 (\xEF\xBB\xBF)
        $this->assertTrue(str_starts_with($rawContent, "\xEF\xBB\xBF"), 'Harus diawali BOM UTF-8');
        // Periksa header dengan pemisah titik koma
        $this->assertStringContainsString('Tim;2025;2026;Jumlah', $rawContent);
        // Periksa baris data tim sosial
        $this->assertStringContainsString('Statistik Sosial', $rawContent);
        // Periksa baris inovasi
        $this->assertStringContainsString('Inovasi (tanpa tim)', $rawContent);
        // Periksa baris jumlah
        $this->assertStringContainsString('Jumlah', $rawContent);
    }

    /**
     * /sop?tahun=2026 hanya menampilkan SOP tahun itu, scopeTahun sama dengan service, dan Reset Filter menghapus tahun.
     */
    public function test_sop_index_year_filter_and_reset_filter(): void
    {
        $sop2025 = Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => $this->team->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'tgl_pembuatan' => '2025-06-01',
            'nama_sop' => 'SOP Tahun Dua Ribu Dua Puluh Lima',
        ]);

        $sop2026 = Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => $this->team->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'tgl_pembuatan' => '2026-07-01',
            'nama_sop' => 'SOP Tahun Dua Ribu Dua Puluh Enam',
        ]);

        // Uji scopeTahun pada model
        $scope2026Count = Sop::tahun(2026)->count();
        $this->assertEquals(1, $scope2026Count);
        $this->assertTrue(Sop::tahun(2026)->where('id', $sop2026->id)->exists());
        $this->assertFalse(Sop::tahun(2026)->where('id', $sop2025->id)->exists());

        // Uji Livewire SopIndex dengan ?tahun=2026
        Livewire::actingAs($this->admin)
            ->withQueryParams(['tahun' => '2026'])
            ->test(SopIndex::class)
            ->assertSet('tahun', '2026')
            ->assertSee('SOP Tahun Dua Ribu Dua Puluh Enam')
            ->assertDontSee('SOP Tahun Dua Ribu Dua Puluh Lima')
            ->assertSee('Tahun: 2026')
            ->call('resetFilter')
            ->assertSet('tahun', '')
            ->assertSee('SOP Tahun Dua Ribu Dua Puluh Enam')
            ->assertSee('SOP Tahun Dua Ribu Dua Puluh Lima')
            ->assertDontSee('Tahun: 2026');
    }
}
