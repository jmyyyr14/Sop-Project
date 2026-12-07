<?php

namespace Tests\Unit;

use App\Models\Sop;
use App\Models\SopRevision;
use App\Models\Team;
use App\Models\User;
use App\Services\SopRekapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SopRekapServiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Team $teamA;

    protected Team $teamB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'admin']);

        $this->teamA = Team::create([
            'nama' => 'Tim Statistik Sosial',
            'jenis' => 'teknis',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $this->teamB = Team::create([
            'nama' => 'Tim Statistik Produksi',
            'jenis' => 'teknis',
            'urutan' => 2,
            'aktif' => true,
        ]);

        SopRekapService::clearCache();
    }

    /**
     * (a) SOP bertanggal 2025 dan 2026 terhitung di tahun yang benar.
     */
    public function test_sop_counted_in_correct_year_based_on_tgl_pembuatan(): void
    {
        Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->teamA->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'tgl_pembuatan' => '2025-05-10',
            'nama_sop' => 'SOP 2025',
        ]);

        Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->teamA->id,
            'kategori' => 'reguler',
            'status' => 'draft',
            'tgl_pembuatan' => '2026-02-15',
            'nama_sop' => 'SOP 2026',
        ]);

        SopRekapService::clearCache();
        $rekap = collect(SopRekapService::perTahun(0));

        $item2025 = $rekap->firstWhere('tahun', 2025);
        $item2026 = $rekap->firstWhere('tahun', 2026);

        $this->assertNotNull($item2025);
        $this->assertEquals(1, $item2025['total']);
        $this->assertEquals(1, $item2025['final']);
        $this->assertEquals(0, $item2025['draft']);

        $this->assertNotNull($item2026);
        $this->assertEquals(1, $item2026['total']);
        $this->assertEquals(0, $item2026['final']);
        $this->assertEquals(1, $item2026['draft']);
    }

    /**
     * (b) Draft tanpa tgl_pembuatan memakai tahun created_at.
     */
    public function test_draft_without_tgl_pembuatan_uses_created_at_year(): void
    {
        $sop = Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->teamA->id,
            'kategori' => 'reguler',
            'status' => 'draft',
            'tgl_pembuatan' => null,
            'nama_sop' => 'SOP Draft Tanpa Tgl',
        ]);

        // Simulasikan created_at pada tahun 2023
        $sop->created_at = '2023-08-20 10:00:00';
        $sop->saveQuietly();

        SopRekapService::clearCache();
        $rekap = collect(SopRekapService::perTahun(0));

        $item2023 = $rekap->firstWhere('tahun', 2023);
        $this->assertNotNull($item2023);
        $this->assertEquals(1, $item2023['total']);
        $this->assertEquals(1, $item2023['draft']);
    }

    /**
     * (c) Tahun kosong di antara tahun terisi bernilai 0.
     */
    public function test_empty_year_between_active_years_has_zero_counts(): void
    {
        // SOP tahun 2023 dan 2025 (2024 kosong)
        Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->teamA->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'tgl_pembuatan' => '2023-01-01',
            'nama_sop' => 'SOP 2023',
        ]);

        Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->teamA->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'tgl_pembuatan' => '2025-01-01',
            'nama_sop' => 'SOP 2025',
        ]);

        SopRekapService::clearCache();
        $rekap = collect(SopRekapService::perTahun(0));

        $item2024 = $rekap->firstWhere('tahun', 2024);
        $this->assertNotNull($item2024, 'Tahun 2024 harus ada dalam deret');
        $this->assertEquals(0, $item2024['total']);
        $this->assertEquals(0, $item2024['final']);
        $this->assertEquals(0, $item2024['draft']);
        $this->assertEquals(0, $item2024['revisi']);
    }

    /**
     * (d) SOP terhapus (soft delete) tidak dihitung.
     */
    public function test_soft_deleted_sop_is_not_counted(): void
    {
        $sop = Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->teamA->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'tgl_pembuatan' => '2025-06-01',
            'nama_sop' => 'SOP Dihapus',
        ]);

        SopRekapService::clearCache();
        $this->assertEquals(1, collect(SopRekapService::perTahun(0))->firstWhere('tahun', 2025)['total']);

        // Hapus SOP
        $sop->delete();

        SopRekapService::clearCache();
        $this->assertEquals(0, collect(SopRekapService::perTahun(0))->firstWhere('tahun', 2025)['total'] ?? 0);
    }

    /**
     * (e) Revisi tidak menggandakan hitungan SOP tetapi masuk kolom Revisi.
     */
    public function test_revisions_do_not_duplicate_sop_count_but_counted_in_revisi(): void
    {
        $sop = Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->teamA->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'current_version' => 1,
            'tgl_pembuatan' => '2026-01-10',
            'nama_sop' => 'SOP dengan Revisi',
        ]);

        // Buat 2 baris revisi pada tahun 2026
        SopRevision::create([
            'sop_id' => $sop->id,
            'user_id' => $this->user->id,
            'version' => 2,
            'action' => 'revised',
            'catatan' => 'Perubahan minor',
            'created_at' => '2026-03-01 12:00:00',
        ]);

        SopRevision::create([
            'sop_id' => $sop->id,
            'user_id' => $this->user->id,
            'version' => 3,
            'action' => 'restored',
            'catatan' => 'Dipulihkan ke v1',
            'created_at' => '2026-04-01 12:00:00',
        ]);

        SopRekapService::clearCache();
        $rekap = collect(SopRekapService::perTahun(0));
        $item2026 = $rekap->firstWhere('tahun', 2026);

        $this->assertEquals(1, $item2026['total'], 'SOP harus tetap dihitung satu kali');
        $this->assertEquals(2, $item2026['revisi'], 'Jumlah revisi revised/restored harus 2');
    }

    /**
     * (f) Matriks tim × tahun: jumlah baris dan kolom sama dengan total; SOP inovasi di baris tersendiri.
     */
    public function test_matrix_team_and_year_sums_match_and_inovasi_in_own_row(): void
    {
        // 2 SOP tim A di 2025 dan 2026
        Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->teamA->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'tgl_pembuatan' => '2025-01-01',
            'nama_sop' => 'SOP A1',
        ]);
        Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->teamA->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'tgl_pembuatan' => '2026-01-01',
            'nama_sop' => 'SOP A2',
        ]);

        // 1 SOP tim B di 2026
        Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->teamB->id,
            'kategori' => 'reguler',
            'status' => 'draft',
            'tgl_pembuatan' => '2026-02-01',
            'nama_sop' => 'SOP B1',
        ]);

        // 1 SOP Inovasi di 2026
        Sop::create([
            'user_id' => $this->user->id,
            'team_id' => null,
            'kategori' => 'inovasi',
            'status' => 'final',
            'tgl_pembuatan' => '2026-03-01',
            'nama_sop' => 'SOP Inovasi 1',
        ]);

        SopRekapService::clearCache();
        $matrix = SopRekapService::matriksTimTahun(2025, 2026, 'semua');

        $this->assertCount(2, $matrix['years']);
        $this->assertEquals([2025, 2026], $matrix['years']);

        // Cari baris Inovasi
        $inovasiRow = collect($matrix['rows'])->firstWhere('id', 'inovasi');
        $this->assertNotNull($inovasiRow, 'Baris inovasi harus ada tersendiri');
        $this->assertEquals('SOP Inovasi (tanpa tim)', $inovasiRow['nama']);
        $this->assertEquals(0, $inovasiRow['counts'][2025]);
        $this->assertEquals(1, $inovasiRow['counts'][2026]);
        $this->assertEquals(1, $inovasiRow['total']);

        // Cari baris tim A & B
        $teamARow = collect($matrix['rows'])->firstWhere('id', $this->teamA->id);
        $teamBRow = collect($matrix['rows'])->firstWhere('id', $this->teamB->id);
        $this->assertEquals(1, $teamARow['counts'][2025]);
        $this->assertEquals(1, $teamARow['counts'][2026]);
        $this->assertEquals(2, $teamARow['total']);

        $this->assertEquals(0, $teamBRow['counts'][2025]);
        $this->assertEquals(1, $teamBRow['counts'][2026]);
        $this->assertEquals(1, $teamBRow['total']);

        // Verifikasi Total per Tahun
        $this->assertEquals(1, $matrix['totals_per_year'][2025]);
        $this->assertEquals(3, $matrix['totals_per_year'][2026]);
        $this->assertEquals(4, $matrix['grand_total']);

        // Verifikasi keselarasan: sum of row totals == grand_total
        $sumOfRows = collect($matrix['rows'])->sum('total');
        $this->assertEquals($matrix['grand_total'], $sumOfRows);
    }

    /**
     * (g) "5 tahun terakhir" selalu menghasilkan 5 tahun berurutan sampai tahun berjalan.
     */
    public function test_per_tahun_5_returns_strictly_5_sequential_years_ending_in_current_year(): void
    {
        $currentYear = (int) date('Y');
        $expectedYears = range($currentYear - 4, $currentYear);

        // Hanya ada 1 SOP di tahun berjalan
        Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->teamA->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'tgl_pembuatan' => "{$currentYear}-01-01",
            'nama_sop' => 'SOP Current Year',
        ]);

        SopRekapService::clearCache();
        $rekap = SopRekapService::perTahun(5);

        $this->assertCount(5, $rekap);
        $yearsReturned = array_column($rekap, 'tahun');
        $this->assertEquals($expectedYears, $yearsReturned);

        // Tahun pertama dalam rentang memiliki diff_prev null
        $this->assertNull($rekap[0]['diff_prev']);
    }

    /**
     * (h) diff_prev dihitung terhadap tahun sebelumnya dalam rentang terpilih.
     */
    public function test_diff_prev_calculated_against_previous_year_in_range(): void
    {
        $currentYear = (int) date('Y');
        $yPrev = $currentYear - 1;

        // 1 SOP di yPrev, 3 SOP di currentYear
        Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->teamA->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'tgl_pembuatan' => "{$yPrev}-06-01",
            'nama_sop' => 'SOP Prev',
        ]);

        for ($i = 1; $i <= 3; $i++) {
            Sop::create([
                'user_id' => $this->user->id,
                'team_id' => $this->teamA->id,
                'kategori' => 'reguler',
                'status' => 'final',
                'tgl_pembuatan' => "{$currentYear}-0{$i}-01",
                'nama_sop' => "SOP Curr {$i}",
            ]);
        }

        SopRekapService::clearCache();
        $rekap = SopRekapService::perRentangTahun($yPrev, $currentYear);

        $this->assertCount(2, $rekap);
        // Tahun pertama: diff_prev null
        $this->assertNull($rekap[0]['diff_prev']);
        // Tahun kedua: diff_prev = 3 - 1 = +2
        $this->assertEquals(2, $rekap[1]['diff_prev']);
    }
}
