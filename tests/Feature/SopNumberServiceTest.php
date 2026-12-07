<?php

namespace Tests\Feature;

use App\Livewire\Sop\SopEdit;
use App\Livewire\Sop\SopShow;
use App\Livewire\Sop\Wizard;
use App\Models\Setting;
use App\Models\Sop;
use App\Models\SopActivity;
use App\Models\SopExecutor;
use App\Models\Team;
use App\Models\User;
use App\Services\SopNumberService;
use App\Services\SopRevisionService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class SopNumberServiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Team $teamSosial;

    protected Team $teamProduksi;

    protected Team $teamTanpaKode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->teamSosial = Team::updateOrCreate(
            ['nama' => 'Tim Statistik Sosial'],
            [
                'kode' => '19032',
                'jenis' => 'teknis',
                'urutan' => 2,
                'aktif' => true,
            ]
        );

        $this->teamProduksi = Team::updateOrCreate(
            ['nama' => 'Tim Statistik Produksi'],
            [
                'kode' => '19033',
                'jenis' => 'teknis',
                'urutan' => 3,
                'aktif' => true,
            ]
        );

        $this->teamTanpaKode = Team::updateOrCreate(
            ['nama' => 'Tim Humas & Protokol'],
            [
                'kode' => null,
                'jenis' => 'non_teknis',
                'urutan' => 9,
                'aktif' => true,
            ]
        );

        Setting::set('sop_kode_satker', '1903');
    }

    protected function createValidDraftSop(
        ?Team $team = null,
        string $tglPembuatan = '2026-03-10',
        string $kategori = 'reguler',
        ?string $manualNomor = null,
        int $revisiDasar = 0
    ): Sop {
        $selectedTeam = $kategori === 'reguler' ? ($team ?? $this->teamSosial) : null;

        $sop = Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => $selectedTeam?->id,
            'status' => 'draft',
            'kategori' => $kategori,
            'current_version' => 1,
            'revisi_dasar' => $revisiDasar,
            'bagian_tim_kerja' => $selectedTeam ? $selectedTeam->nama : 'Inovasi Pelayanan',
            'nomor_sop' => $manualNomor,
            'nama_sop' => 'SOP Pengujian Penomoran Per Tim',
            'tgl_pembuatan' => $tglPembuatan,
            'tgl_revisi' => $tglPembuatan,
            'tgl_efektif' => $tglPembuatan,
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'pengesah_nama' => 'M. Hendy Saputra, S.ST., M.M.',
            'pengesah_nip' => '198701192009121002',
            'dasar_hukum' => ['UU Nomor 16 Tahun 1997 tentang Statistik'],
            'kualifikasi_pelaksana' => ['Memahami prosedur kerja'],
            'keterkaitan' => ['SOP Terkait'],
            'peralatan' => ['Komputer'],
            'peringatan' => ['Peringatan keterlambatan'],
            'pencatatan_pendataan' => ['Arsip laporan'],
        ]);

        $exec = SopExecutor::create([
            'sop_id' => $sop->id,
            'nama' => 'Pelaksana Statistik',
            'urutan' => 1,
        ]);

        $act1 = SopActivity::create([
            'sop_id' => $sop->id,
            'executor_id' => $exec->id,
            'urutan' => 1,
            'uraian' => 'Mulai kegiatan',
            'shape' => 'start',
        ]);

        $act2 = SopActivity::create([
            'sop_id' => $sop->id,
            'executor_id' => $exec->id,
            'urutan' => 2,
            'uraian' => 'Selesai kegiatan',
            'shape' => 'end',
        ]);

        $act1->update(['next_activity_id' => $act2->id]);

        return $sop->refresh();
    }

    /**
     * (a) Tim Statistik Sosial: SOP pertama tahun 2026 -> "SOP-0-01/19032/2026",
     * SOP kedua tim yang sama -> "SOP-0-02/19032/2026";
     * SOP pertama Tim Produksi -> "SOP-0-01/19033/2026" (urutan tidak bercampur antar tim).
     */
    public function test_a_urutan_per_tim_tidak_bercampur_antar_tim(): void
    {
        $sopSosial1 = $this->createValidDraftSop($this->teamSosial, '2026-04-10');
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sopSosial1])
            ->set('step', 4)
            ->call('finalize')
            ->assertRedirect(route('sop.show', $sopSosial1));

        $sopSosial1->refresh();
        $this->assertSame('SOP-0-01/19032/2026', $sopSosial1->nomor_sop);
        $this->assertSame(1, $sopSosial1->nomor_urut);
        $this->assertSame('19032', $sopSosial1->nomor_kode);
        $this->assertSame(2026, $sopSosial1->nomor_tahun);

        $sopSosial2 = $this->createValidDraftSop($this->teamSosial, '2026-05-12');
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sopSosial2])
            ->set('step', 4)
            ->call('finalize');

        $sopSosial2->refresh();
        $this->assertSame('SOP-0-02/19032/2026', $sopSosial2->nomor_sop);

        // Tim Produksi memulai urutannya sendiri dari 01
        $sopProduksi1 = $this->createValidDraftSop($this->teamProduksi, '2026-06-01');
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sopProduksi1])
            ->set('step', 4)
            ->call('finalize');

        $sopProduksi1->refresh();
        $this->assertSame('SOP-0-01/19033/2026', $sopProduksi1->nomor_sop);
    }

    /**
     * (b) Tahun diganti 2025 -> urut 2025 dihitung terpisah, mulai 01;
     * tahun mengikuti Tgl Pembuatan sampai diedit manual.
     */
    public function test_b_tahun_mengikuti_tgl_pembuatan_sampai_diedit_manual_dan_urut_terpisah(): void
    {
        $sop2026 = $this->createValidDraftSop($this->teamSosial, '2026-03-10');
        SopNumberService::assignIfNeeded($sop2026);
        $this->assertSame('SOP-0-01/19032/2026', $sop2026->nomor_sop);

        $sop = $this->createValidDraftSop($this->teamSosial, '2026-04-01');
        $component = Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop]);

        // Awalnya nomor_tahun = 2026 dari tgl_pembuatan
        $component->assertSet('nomor_tahun', 2026)
            ->assertSee('SOP-0-XX/19032/2026');

        // Ubah tgl_pembuatan ke 2024 -> nomor_tahun otomatis ikut berubah ke 2024
        $component->set('tgl_pembuatan', '2024-08-17')
            ->assertSet('nomor_tahun', 2024)
            ->assertSee('SOP-0-XX/19032/2024');

        // Edit nomor_tahun secara manual ke 2025 -> terkunci dari perubahan tgl_pembuatan berikutnya
        $component->set('nomor_tahun', 2025)
            ->assertSee('SOP-0-XX/19032/2025')
            ->set('tgl_pembuatan', '2026-09-01')
            ->assertSet('nomor_tahun', 2025)
            ->assertSee('SOP-0-XX/19032/2025');

        // Finalisasi -> mendapatkan urut 01 untuk tahun 2025
        $component->set('step', 4)
            ->call('finalize');

        $sop->refresh();
        $this->assertSame(2025, $sop->nomor_tahun);
        $this->assertSame(1, $sop->nomor_urut);
        $this->assertSame('SOP-0-01/19032/2025', $sop->nomor_sop);
    }

    /**
     * (c) revisi_dasar 2: nomor awal "SOP-2-..."; setelah direvisi "SOP-3-...".
     */
    public function test_c_revisi_dasar_2_menghasilkan_sop_2_dan_setelah_revisi_sop_3(): void
    {
        $sop = $this->createValidDraftSop($this->teamSosial, '2026-03-10');

        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop])
            ->call('selectPernahRevisi', 'sudah')
            ->set('revisi_dasar', 2)
            ->assertSee('SOP-2-XX/19032/2026')
            ->set('step', 4)
            ->call('finalize');

        $sop->refresh();
        $this->assertSame(2, $sop->revisi_dasar);
        $this->assertSame('SOP-2-01/19032/2026', $sop->nomor_sop);

        // Masuk mode revisi dan selesaikan menjadi v2 -> revisi = 2 + (2 - 1) = 3
        Livewire::actingAs($this->admin)
            ->test(SopEdit::class, ['sop' => $sop])
            ->call('startRevision');

        $sop->refresh();
        $this->assertSame('SOP-3-01/19032/2026', SopNumberService::format($sop));

        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('step', 4)
            ->call('finalize')
            ->set('catatanRevisi', 'Pembaruan revisi ke-3')
            ->call('confirmFinalizeRevision');

        $sop->refresh();
        $this->assertSame(2, $sop->current_version);
        $this->assertSame('SOP-3-01/19032/2026', $sop->nomor_sop);

        // Versi lama v1 tetap menampilkan SOP-2-01/19032/2026
        Livewire::actingAs($this->admin)
            ->test(SopShow::class, ['sop' => $sop, 'version' => 1])
            ->assertSee('SOP-2-01/19032/2026');
    }

    /**
     * (d) SOP inovasi dan tim tanpa kode memakai kode bawaan; draft tanpa tim reguler menampilkan "XXXXX".
     */
    public function test_d_inovasi_dan_tim_tanpa_kode_memakai_kode_bawaan_serta_draft_tanpa_tim_menampilkan_xxxxx(): void
    {
        // Draft reguler belum pilih tim -> menampilkan XXXXX
        $draftNoTeam = Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => null,
            'status' => 'draft',
            'kategori' => 'reguler',
            'current_version' => 1,
            'tgl_pembuatan' => '2026-03-10',
        ]);
        $this->assertSame('SOP-0-XX/XXXXX/2026', SopNumberService::format($draftNoTeam));

        // Tim tanpa kode -> peringatan kuning tampil di wizard dan memakai kode bawaan 1903
        $sopNoCode = $this->createValidDraftSop($this->teamTanpaKode, '2026-03-10');
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sopNoCode])
            ->assertSee('Kode tim belum diatur. Nomor memakai kode bawaan 1903. Hubungi admin.')
            ->assertSee('SOP-0-XX/1903/2026')
            ->set('step', 4)
            ->call('finalize');

        $sopNoCode->refresh();
        $this->assertSame('SOP-0-01/1903/2026', $sopNoCode->nomor_sop);

        // SOP Inovasi -> memakai kode bawaan 1903 (melanjutkan urutan 1903 menjadi 02)
        $sopInovasi = $this->createValidDraftSop(null, '2026-03-15', 'inovasi');
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sopInovasi])
            ->set('step', 4)
            ->call('finalize');

        $sopInovasi->refresh();
        $this->assertSame('SOP-0-02/1903/2026', $sopInovasi->nomor_sop);
    }

    /**
     * (e) Inisialisasi penghitung memperhitungkan nomor yang sudah ada (MAX) untuk kombinasi tahun+kode.
     */
    public function test_e_inisialisasi_counter_memperhitungkan_max_nomor_urut_yang_sudah_ada(): void
    {
        // Sisipkan SOP yang sudah punya nomor_urut = 7 pada (2026, 19032) tanpa baris di sop_nomor_urut
        Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => $this->teamSosial->id,
            'status' => 'final',
            'kategori' => 'reguler',
            'current_version' => 1,
            'nomor_tahun' => 2026,
            'nomor_kode' => '19032',
            'nomor_urut' => 7,
            'nomor_sop' => 'SOP-0-07/19032/2026',
        ]);

        $this->assertSame(0, DB::table('sop_nomor_urut')->where('tahun', 2026)->where('kode', '19032')->count());

        // Finalisasi SOP baru pada (2026, 19032) -> harus mendapat nomor_urut = 8
        $nextSop = $this->createValidDraftSop($this->teamSosial, '2026-05-01');
        SopNumberService::assignIfNeeded($nextSop);

        $this->assertSame(8, $nextSop->nomor_urut);
        $this->assertSame('SOP-0-08/19032/2026', $nextSop->nomor_sop);
    }

    /**
     * (f) Draft tidak mengonsumsi nomor; SOP terhapus tidak membuat nomor dipakai ulang; duplikat tidak membawa nomor.
     */
    public function test_f_draft_tidak_mengonsumsi_nomor_hapus_tidak_dipakai_ulang_dan_duplikat_reset(): void
    {
        $draft = $this->createValidDraftSop($this->teamSosial, '2026-05-01', 'reguler', null, 3);
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $draft])
            ->call('saveDraft', false);

        $draft->refresh();
        $this->assertNull($draft->nomor_urut);
        $this->assertNull($draft->nomor_sop);
        $this->assertSame(0, DB::table('sop_nomor_urut')->where('tahun', 2026)->where('kode', '19032')->count());

        // Finalkan draft -> urut 01
        SopNumberService::assignIfNeeded($draft);
        $this->assertSame('SOP-3-01/19032/2026', $draft->nomor_sop);

        // Duplikat dari SOP ini -> nomor dan revisi_dasar di-reset
        $dup = SopRevisionService::duplicate($draft, $this->admin);
        $this->assertNull($dup->nomor_sop);
        $this->assertNull($dup->nomor_urut);
        $this->assertNull($dup->nomor_tahun);
        $this->assertNull($dup->nomor_kode);
        $this->assertSame(0, (int) $dup->revisi_dasar);

        // Soft delete lalu force delete SOP pertama -> SOP berikutnya tetap urut 02
        $draft->delete();
        $draft->forceDelete();

        $sop2 = $this->createValidDraftSop($this->teamSosial, '2026-05-10');
        SopNumberService::assignIfNeeded($sop2);
        $this->assertSame('SOP-0-02/19032/2026', $sop2->nomor_sop);
    }

    /**
     * (g) Nomor SOP lama (kode 1903) tidak berubah;
     * unique index baru mencegah duplikat (tahun, kode, urut) tetapi memperbolehkan urut sama pada kode berbeda.
     */
    public function test_g_nomor_lama_tidak_berubah_dan_unique_index_baru_per_tahun_kode_urut(): void
    {
        // SOP lama yang sudah ditetapkan dengan kode 1903
        $oldSop = $this->createValidDraftSop($this->teamSosial, '2026-01-10');
        $oldSop->update([
            'status' => 'final',
            'nomor_tahun' => 2026,
            'nomor_kode' => '1903',
            'nomor_urut' => 1,
            'nomor_sop' => 'SOP-0-01/1903/2026',
        ]);

        // AssignIfNeeded tidak mengubah nomor_kode 1903 yang sudah ditetapkan
        SopNumberService::assignIfNeeded($oldSop);
        $this->assertSame('1903', $oldSop->nomor_kode);
        $this->assertSame('SOP-0-01/1903/2026', $oldSop->nomor_sop);

        // Urut 1 pada tahun 2026 tetapi dengan kode berbeda (19032) DIPERBOLEHKAN oleh unique index baru
        $newTeamSop = Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => $this->teamSosial->id,
            'status' => 'final',
            'kategori' => 'reguler',
            'nomor_tahun' => 2026,
            'nomor_kode' => '19032',
            'nomor_urut' => 1,
            'nomor_sop' => 'SOP-0-01/19032/2026',
        ]);
        $this->assertNotNull($newTeamSop->id);

        // Duplikat (tahun=2026, kode=19032, urut=1) DITOLAK oleh unique index baru
        $this->expectException(QueryException::class);
        Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => $this->teamSosial->id,
            'status' => 'final',
            'kategori' => 'reguler',
            'nomor_tahun' => 2026,
            'nomor_kode' => '19032',
            'nomor_urut' => 1,
            'nomor_sop' => 'SOP-0-01/19032/2026',
        ]);
    }

    /**
     * (h) Tim, revisi_dasar, dan tahun terkunci setelah final (aksi ubah ditolak di server, bukan hanya disembunyikan).
     */
    public function test_h_tim_revisi_dasar_dan_tahun_terkunci_di_server_setelah_final(): void
    {
        $sop = $this->createValidDraftSop($this->teamSosial, '2026-03-10');
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('step', 4)
            ->call('finalize');

        $sop->refresh();
        $this->assertSame('SOP-0-01/19032/2026', $sop->nomor_sop);

        // Masuk mode revisi
        Livewire::actingAs($this->admin)
            ->test(SopEdit::class, ['sop' => $sop])
            ->call('startRevision');

        $sop->refresh();

        // Coba ubah team_id, revisi_dasar, dan nomor_tahun di server -> harus ditolak dan nilai tetap
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop])
            ->assertSee('Terkunci karena nomor SOP sudah ditetapkan. Bila keliru, duplikat SOP lalu perbaiki.')
            ->set('team_id', $this->teamProduksi->id)
            ->assertHasErrors(['team_id'])
            ->assertSet('team_id', $this->teamSosial->id)
            ->set('revisi_dasar', 5)
            ->assertHasErrors(['revisi_dasar'])
            ->assertSet('revisi_dasar', 0)
            ->set('nomor_tahun', 2024)
            ->assertHasErrors(['nomor_tahun'])
            ->assertSet('nomor_tahun', 2026)
            ->call('saveDraft', false);

        $sop->refresh();
        $this->assertSame($this->teamSosial->id, $sop->team_id);
        $this->assertSame(0, $sop->revisi_dasar);
        $this->assertSame(2026, $sop->nomor_tahun);
        $this->assertSame('19032', $sop->nomor_kode);
    }

    /**
     * (i) Tgl Revisi kosong lolos validasi dan sel cover kosong tanpa titik.
     */
    public function test_i_tgl_revisi_kosong_lolos_validasi_dan_sel_cover_kosong_tanpa_titik(): void
    {
        $sop = $this->createValidDraftSop($this->teamSosial, '2026-03-10');
        $sop->update(['tgl_revisi' => null]);

        $component = Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop->refresh()])
            ->set('tgl_revisi', null)
            ->call('nextStep')
            ->assertHasNoErrors(['tgl_revisi'])
            ->assertSet('step', 2);

        // Render cover -> sel TGL. REVISI benar-benar kosong tanpa titik-titik
        $coverHtml = view('sop.partials.cover', ['data' => $sop->refresh()])->render();
        $this->assertMatchesRegularExpression(
            '/<div class="sop-meta-label">TGL\. REVISI<\/div>\s*<div class="sop-meta-sep">:<\/div>\s*<div class="sop-meta-val"><\/div>/',
            $coverHtml
        );
    }

    /**
     * (j) Migration idempotent: dijalankan pada data uji berisi tim lama memberi kode dan nama sesuai daftar;
     * tim yang tidak ada tidak menimbulkan error.
     */
    public function test_j_migration_idempotent_memperbarui_kode_dan_nama_tim_lama(): void
    {
        // Buat data tim lama tanpa kode, termasuk nama lama "Tim Pengembangan Teknologi Informasi"
        // (dan sengaja tidak membuat beberapa tim lain untuk menguji ketahanan terhadap tim yang tidak ada)
        DB::table('teams')->delete();

        DB::table('teams')->insert([
            [
                'nama' => 'Tim Subbagian Umum',
                'kode' => null,
                'jenis' => 'non_teknis',
                'urutan' => 1,
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nama' => 'Tim Pengembangan Teknologi Informasi',
                'kode' => null,
                'jenis' => 'teknis',
                'urutan' => 5,
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nama' => 'Tim Reformasi Birokrasi',
                'kode' => null,
                'jenis' => 'non_teknis',
                'urutan' => 10,
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $migration = include database_path('migrations/2026_11_23_091500_add_team_kode_revisi_dasar_and_sop_nomor_urut_table.php');
        // Jalankan dua kali untuk membuktikan idempotensi
        $migration->up();
        $migration->up();

        $this->assertDatabaseHas('teams', [
            'nama' => 'Tim Subbagian Umum',
            'kode' => '19031',
        ]);
        $this->assertDatabaseHas('teams', [
            'nama' => 'Tim Sistem Informasi Statistik (SIS)',
            'kode' => '19036',
        ]);
        $this->assertDatabaseMissing('teams', [
            'nama' => 'Tim Pengembangan Teknologi Informasi',
        ]);
        $this->assertDatabaseHas('teams', [
            'nama' => 'Kepala BPS',
            'kode' => '19030',
            'jenis' => 'non_teknis',
            'urutan' => 0,
        ]);
        $this->assertDatabaseHas('teams', [
            'nama' => 'Tim Reformasi Birokrasi',
            'kode' => null,
        ]);
    }

    /**
     * (k) Form menolak revisi_dasar di luar 1-99 saat "Sudah pernah".
     */
    public function test_k_form_menolak_revisi_dasar_di_luar_1_sampai_99_saat_sudah_pernah(): void
    {
        $sop = $this->createValidDraftSop($this->teamSosial, '2026-03-10');

        // Nilai 0 saat "Sudah pernah" -> ditolak
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('pernah_revisi', 'sudah')
            ->set('revisi_dasar', 0)
            ->call('nextStep')
            ->assertHasErrors(['revisi_dasar']);

        // Nilai 100 saat "Sudah pernah" -> ditolak
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('pernah_revisi', 'sudah')
            ->set('revisi_dasar', 100)
            ->call('nextStep')
            ->assertHasErrors(['revisi_dasar']);

        // Nilai 2 saat "Sudah pernah" -> lolos
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('pernah_revisi', 'sudah')
            ->set('revisi_dasar', 2)
            ->call('nextStep')
            ->assertHasNoErrors(['revisi_dasar'])
            ->assertSet('step', 2);
    }

    /**
     * (l) Langkah 1: SOP reguler hanya merender SATU label "Tim Kerja", memilih tim mengisi bagian_tim_kerja
     * tanpa awalan "Tim", mengubah teks lewat "Ubah" menjaga nilai saat tim yang sama dipilih ulang,
     * dan "Kembalikan otomatis" mengembalikan nilai otomatis.
     */
    public function test_l_langkah_1_reguler_satu_label_tim_kerja_dan_ubah_teks_cover(): void
    {
        $sop = $this->createValidDraftSop($this->teamSosial, '2026-03-10');

        $component = Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop]);

        $html = $component->html();
        // Hanya boleh ada SATU label "Tim Kerja" di HTML langkah 1
        $this->assertSame(1, preg_match_all('/<label\b[^>]*>\s*<span>Tim Kerja<\/span>/i', $html));
        $component->assertSee('TIM KERJA Statistik Sosial')
            ->assertSee('Ubah')
            ->assertDontSee('Teks di cover');

        // Klik "Ubah" untuk membuka collapse isian "Teks di cover"
        $component->call('toggleEditCoverTim')
            ->assertSet('showEditCoverTim', true)
            ->assertSee('Teks di cover')
            ->assertSee('Kembalikan otomatis');

        // Ubah teks cover secara manual
        $component->set('bagian_tim_kerja', 'Statistik Sosial & Kesejahteraan')
            ->assertSet('bagianTimKerjaEditedManually', true)
            ->assertSee('TIM KERJA Statistik Sosial & Kesejahteraan');

        // Pilih ulang tim yang sama -> nilai manual tidak tertimpa
        $component->set('team_id', $this->teamSosial->id)
            ->assertSet('bagian_tim_kerja', 'Statistik Sosial & Kesejahteraan');

        // Klik "Kembalikan otomatis" -> kembali ke nama tanpa awalan Tim
        $component->call('resetBagianTimKerjaOtomatis')
            ->assertSet('bagian_tim_kerja', 'Statistik Sosial')
            ->assertSet('bagianTimKerjaEditedManually', false);
    }

    /**
     * (m) Langkah 1: SOP inovasi menampilkan satu isian teks "Tim Kerja" dan menyembunyikan pilihan tim.
     */
    public function test_m_langkah_1_inovasi_satu_isian_teks_tim_kerja_tanpa_dropdown_tim(): void
    {
        $sop = $this->createValidDraftSop(null, '2026-03-10', 'inovasi');

        $component = Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop]);

        $html = $component->html();
        $this->assertSame(1, preg_match_all('/<label\b[^>]*>\s*<span>Tim Kerja<\/span>/i', $html));
        $this->assertStringNotContainsString('id="select-team-id"', $html);
        $this->assertStringContainsString('id="input-tim-kerja-inovasi"', $html);
        $this->assertStringContainsString('Contoh: Humas & Protokol', $html);
    }

    /**
     * (n) Urutan HTML langkah 1: "Identitas SOP" -> "Tanggal" -> "Nomor SOP",
     * dan "Nomor SOP (otomatis)" berada SETELAH pertanyaan revisi dan Tahun.
     */
    public function test_n_urutan_html_kartu_langkah_1_dan_posisi_nomor_sop_otomatis_di_bawah(): void
    {
        $sop = $this->createValidDraftSop($this->teamSosial, '2026-03-10');

        $html = Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop])
            ->html();

        $posIdentitas = strpos($html, '<span>Identitas SOP</span>');
        $posTanggal = strpos($html, '<span>Tanggal</span>');
        $posNomorCard = strpos($html, '<span>Nomor SOP</span>');
        $posPertanyaanRevisi = strpos($html, 'Apakah SOP ini sudah pernah direvisi sebelumnya?');
        $posTahunNomor = strpos($html, 'Tahun pada nomor SOP');
        $posNomorOtomatis = strpos($html, 'Nomor SOP (otomatis)');

        $this->assertNotFalse($posIdentitas);
        $this->assertNotFalse($posTanggal);
        $this->assertNotFalse($posNomorCard);
        $this->assertNotFalse($posPertanyaanRevisi);
        $this->assertNotFalse($posTahunNomor);
        $this->assertNotFalse($posNomorOtomatis);

        $this->assertLessThan($posTanggal, $posIdentitas);
        $this->assertLessThan($posNomorCard, $posTanggal);
        $this->assertLessThan($posTahunNomor, $posPertanyaanRevisi);
        $this->assertLessThan($posNomorOtomatis, $posTahunNomor);
    }

    /**
     * (o) Tahun bawaan saat Tgl Pembuatan kosong adalah tahun berjalan (Asia/Jakarta), bukan 2024;
     * tautan "Ikuti tanggal lagi" mengembalikan tahun mengikuti Tgl Pembuatan;
     * serta label pilihan revisi "Belum pernah" dan "Sudah pernah" tanpa "(revisi 0)" di dalam tombol.
     */
    public function test_o_tahun_bawaan_saat_tgl_pembuatan_kosong_dan_ikuti_tanggal_lagi_serta_segmented_revisi(): void
    {
        $currentYear = (int) now('Asia/Jakarta')->format('Y');

        // Bahkan jika draft lama terlanjur memiliki nomor_tahun = 2024 saat tgl_pembuatan kosong,
        // mount harus menampilkan tahun berjalan (bukan 2024)
        $sop = $this->createValidDraftSop($this->teamSosial, '2026-03-10');
        $sop->update([
            'tgl_pembuatan' => null,
            'nomor_tahun' => 2024,
        ]);

        $component = Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop->refresh()]);

        $component->assertSet('nomor_tahun', $currentYear)
            ->assertSet('nomorTahunEditedManually', false)
            ->assertSee("SOP-0-XX/19032/{$currentYear}");

        // Label tombol segmented harus "Belum pernah" dan "Sudah pernah", tidak ada "(revisi 0)"
        $component->assertSee('Belum pernah')
            ->assertSee('Sudah pernah')
            ->assertDontSee('Belum pernah (revisi 0)')
            ->assertSee("Pilih 'Belum pernah' untuk SOP baru (nomor revisi 0).");

        // Isi Tgl Pembuatan = 2025-05-10 -> tahun ikut 2025
        $component->set('tgl_pembuatan', '2025-05-10')
            ->assertSet('nomor_tahun', 2025);

        // Ubah tahun manual ke 2024 -> tombol "Ikuti tanggal lagi" muncul dan perubahan tanggal tidak menimpa
        $component->set('nomor_tahun', 2024)
            ->assertSet('nomorTahunEditedManually', true)
            ->assertSee('Ikuti tanggal lagi')
            ->set('tgl_pembuatan', '2026-07-01')
            ->assertSet('nomor_tahun', 2024);

        // Klik "Ikuti tanggal lagi" -> nomor_tahun kembali mengikuti tgl_pembuatan (2026)
        $component->call('resetNomorTahunToDate')
            ->assertSet('nomorTahunEditedManually', false)
            ->assertSet('nomor_tahun', 2026)
            ->assertSee('SOP-0-XX/19032/2026');
    }
}
