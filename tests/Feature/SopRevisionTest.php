<?php

namespace Tests\Feature;

use App\Livewire\Sop\SopEdit;
use App\Livewire\Sop\SopHistory;
use App\Livewire\Sop\SopShow;
use App\Livewire\Sop\Wizard;
use App\Models\Sop;
use App\Models\SopActivity;
use App\Models\SopExecutor;
use App\Models\SopRevision;
use App\Models\Team;
use App\Models\User;
use App\Services\SopRevisionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SopRevisionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $pegawai;

    protected Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@bps.go.id',
            'role' => 'admin',
        ]);

        $this->team = Team::create([
            'nama' => 'Subbagian Umum',
            'jenis' => 'non_teknis',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $this->pegawai = User::factory()->create([
            'name' => 'Pegawai User',
            'email' => 'pegawai@bps.go.id',
            'role' => 'pegawai',
            'team_id' => $this->team->id,
        ]);
    }

    /**
     * (a) Buat SOP, isi cover lengkap, finalkan → snapshot v1 mengandung semua field cover dan jumlah executors/activities benar.
     */
    public function test_buat_sop_baru_dan_finalkan_menjadi_v1_final(): void
    {
        $response = $this->actingAs($this->admin)->get(route('sop.create'));
        $response->assertRedirect();

        $sop = Sop::where('user_id', $this->admin->id)->latest()->first();
        $this->assertNotNull($sop);
        $this->assertEquals('draft', $sop->status);
        $this->assertEquals(1, $sop->current_version);

        // Peristiwa 'created' dicatat tanpa snapshot sah (snapshot null)
        $createdRev = SopRevision::where('sop_id', $sop->id)->where('action', 'created')->first();
        $this->assertNotNull($createdRev);
        $this->assertNull($createdRev->snapshot);

        // Isi cover lengkap
        $sop->update([
            'team_id' => $this->team->id,
            'kategori' => 'reguler',
            'bagian_tim_kerja' => 'Subbagian Umum',
            'nomor_sop' => 'SOP/01/BPS/2026',
            'nama_sop' => 'Prosedur Cuti Pegawai',
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'pengesah_nama' => 'Pimpinan BPS',
            'pengesah_nip' => '198001012005011001',
            'tgl_pembuatan' => '2026-01-01',
            'tgl_revisi' => '2026-01-02',
            'tgl_efektif' => '2026-01-03',
            'dasar_hukum' => ['UU No. 5 Tahun 2014'],
            'kualifikasi_pelaksana' => ['Memahami hak cuti'],
            'keterkaitan' => ['SOP Presensi'],
            'peralatan' => ['Komputer'],
            'peringatan' => ['Pengajuan minimal 3 hari sebelumnya'],
            'pencatatan_pendataan' => ['Buku registrasi cuti'],
        ]);

        // Tambah data pelaksana dan 2 aktivitas (start & end)
        $exec = SopExecutor::create([
            'sop_id' => $sop->id,
            'nama' => 'Staff Pengolah',
            'urutan' => 1,
        ]);

        $act1 = SopActivity::create([
            'sop_id' => $sop->id,
            'executor_id' => $exec->id,
            'urutan' => 1,
            'uraian' => 'Mulai memproses berkas',
            'shape' => 'start',
            'input' => 'Berkas masuk',
            'waktu' => '10 menit',
            'output' => 'Berkas diproses',
            'keterangan' => '-',
        ]);

        $act2 = SopActivity::create([
            'sop_id' => $sop->id,
            'executor_id' => $exec->id,
            'urutan' => 2,
            'uraian' => 'Selesai memproses berkas',
            'shape' => 'end',
            'input' => 'Berkas diproses',
            'waktu' => '5 menit',
            'output' => 'Berkas selesai',
            'keterangan' => '-',
        ]);

        $act1->update(['next_activity_id' => $act2->id]);

        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('step', 4)
            ->call('finalize')
            ->assertRedirect(route('sop.show', $sop));

        $sop->refresh();
        $this->assertEquals('final', $sop->status);
        $this->assertEquals(1, $sop->current_version);

        // Cek record finalized v1 memiliki snapshot lengkap dari database
        $finalizedRev = SopRevision::where('sop_id', $sop->id)->where('action', 'finalized')->first();
        $this->assertNotNull($finalizedRev);
        $this->assertEquals(1, $finalizedRev->version);
        $this->assertNotNull($finalizedRev->snapshot);

        $snap = $finalizedRev->snapshot;
        $this->assertEquals('Subbagian Umum', $snap['bagian_tim_kerja']);
        $this->assertEquals('SOP/01/BPS/2026', $snap['nomor_sop']);
        $this->assertEquals('Prosedur Cuti Pegawai', $snap['nama_sop']);
        $this->assertEquals('2026-01-01', $snap['tgl_pembuatan']);
        $this->assertEquals('2026-01-02', $snap['tgl_revisi']);
        $this->assertEquals('2026-01-03', $snap['tgl_efektif']);
        $this->assertEquals('Pimpinan BPS', $snap['pengesah_nama']);
        $this->assertEquals(['UU No. 5 Tahun 2014'], $snap['dasar_hukum']);
        $this->assertEquals(['Memahami hak cuti'], $snap['kualifikasi_pelaksana']);
        $this->assertCount(1, $snap['executors']);
        $this->assertCount(2, $snap['activities']);
    }

    /**
     * (b) Edit final → revisi → ubah nama_sop, tambah aktivitas, simpan dengan catatan → lihat v1: cover, daftar JSON, aktivitas sama persis dengan sebelum revisi; v2 berisi perubahan.
     */
    public function test_edit_final_mode_revisi_simpan_dengan_catatan_menjadi_v2(): void
    {
        $sop = $this->createFinalSopWithData($this->admin, 1, 'SOP Awal');
        $exec = $sop->executors()->first();

        // Edit final SOP -> panggil startRevision di SopEdit
        Livewire::actingAs($this->admin)
            ->test(SopEdit::class, ['sop' => $sop])
            ->call('startRevision')
            ->assertRedirect(route('sop.edit', $sop));

        $sop->refresh();
        $this->assertEquals('draft', $sop->status);
        $this->assertEquals(1, $sop->revising_from_version);
        $this->assertTrue($sop->isRevising());

        // Di Wizard mode revisi: ubah nama_sop dan tambah aktivitas ke-3
        $sop->update(['nama_sop' => 'SOP Hasil Revisi v2']);

        $act3 = SopActivity::create([
            'sop_id' => $sop->id,
            'executor_id' => $exec->id,
            'urutan' => 3,
            'uraian' => 'Aktivitas Tambahan v2',
            'shape' => 'end',
            'input' => '-',
            'waktu' => '2 menit',
            'output' => 'Output v2',
            'keterangan' => '-',
        ]);

        // Hubungkan aktivitas 2 ke 3, dan ubah bentuk aktivitas 2 ke process
        $act2 = SopActivity::where('sop_id', $sop->id)->where('urutan', 2)->first();
        $act2->update(['shape' => 'process', 'next_activity_id' => $act3->id]);

        $component = Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('step', 4)
            ->call('finalize')
            ->assertSet('showRevisionModal', true);

        // Submit catatan revisi valid (min 5 char)
        $component->set('catatanRevisi', 'Perubahan alur persetujuan cuti')
            ->call('confirmFinalizeRevision')
            ->assertRedirect(route('sop.show', $sop));

        $sop->refresh();
        $this->assertEquals('final', $sop->status);
        $this->assertEquals(2, $sop->current_version);
        $this->assertNull($sop->revising_from_version);

        // Cek record revised
        $revised = SopRevision::where('sop_id', $sop->id)->where('version', 2)->first();
        $this->assertNotNull($revised);
        $this->assertEquals('revised', $revised->action);
        $this->assertEquals('Perubahan alur persetujuan cuti', $revised->catatan);

        // Lihat versi 1 via SopShow: data cover dan jumlah aktivitas sama persis dengan v1 sebelum revisi
        Livewire::actingAs($this->admin)
            ->test(SopShow::class, ['sop' => $sop, 'version' => 1])
            ->assertSet('isOldVersion', true)
            ->assertSee('SOP Awal')
            ->assertDontSee('SOP Hasil Revisi v2')
            ->assertDontSee('Aktivitas Tambahan v2');

        // Lihat versi 2 (aktif): data berisi nama_sop baru dan aktivitas tambahan
        Livewire::actingAs($this->admin)
            ->test(SopShow::class, ['sop' => $sop])
            ->assertSet('isOldVersion', false)
            ->assertSee('SOP Hasil Revisi v2')
            ->assertSee('Aktivitas Tambahan v2');
    }

    /**
     * (c) Duplikat SOP, isi cover, finalkan → v1 berisi cover terisi (bukan kosong).
     */
    public function test_duplikat_sop_isi_cover_dan_finalkan_v1_berisi_cover_terisi(): void
    {
        $originalSop = $this->createFinalSopWithData($this->admin, 1, 'SOP Induk');

        // Duplikat SOP
        $newSop = SopRevisionService::duplicate($originalSop, $this->admin);

        // Peristiwa duplicated dicatat dengan snapshot null
        $dupRev = SopRevision::where('sop_id', $newSop->id)->where('action', 'duplicated')->first();
        $this->assertNotNull($dupRev);
        $this->assertNull($dupRev->snapshot);

        // Isi cover pada salinan
        $newSop->update([
            'nomor_sop' => 'SOP/SALINAN/2026',
            'tgl_pembuatan' => '2026-02-01',
            'tgl_revisi' => '2026-02-02',
            'tgl_efektif' => '2026-02-03',
        ]);

        // Finalkan SOP salinan via Wizard
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $newSop])
            ->set('step', 4)
            ->call('finalize')
            ->assertRedirect(route('sop.show', $newSop));

        $newSop->refresh();
        $this->assertEquals('final', $newSop->status);
        $this->assertEquals(1, $newSop->current_version);

        // Cek snapshot v1 finalized terisi penuh (bukan null, bukan titik-titik)
        $finalRev = SopRevision::where('sop_id', $newSop->id)->where('action', 'finalized')->first();
        $this->assertNotNull($finalRev);
        $this->assertNotNull($finalRev->snapshot);
        $this->assertEquals('SOP/SALINAN/2026', $finalRev->snapshot['nomor_sop']);
        $this->assertEquals('2026-02-01', $finalRev->snapshot['tgl_pembuatan']);

        // Kunjungi v1 via show.version: nomor_sop terisi
        $response = $this->actingAs($this->admin)->get(route('sop.show.version', ['sop' => $newSop, 'version' => 1]));
        $response->assertStatus(200);
        $response->assertSee('SOP/SALINAN/2026');
        $response->assertDontSee('........................................');
    }

    /**
     * (d) Riwayat: tepat satu "Versi Aktif".
     */
    public function test_riwayat_tepat_satu_versi_aktif(): void
    {
        $sop = $this->createFinalSopWithData($this->admin, 1, 'SOP Multi-Versi');

        // Revisi ke v2
        $sop->update(['current_version' => 2, 'nama_sop' => 'SOP Multi-Versi v2']);
        SopRevisionService::record($sop, 'revised', 'Revisi ke versi 2', $this->admin);

        // Kunjungi riwayat
        $test = Livewire::actingAs($this->admin)
            ->test(SopHistory::class, ['sop' => $sop]);

        // Cek activeRevisionId merujuk ke revisi v2 (revisi terbaru sah)
        $v2Rev = SopRevision::where('sop_id', $sop->id)->where('version', 2)->first();
        $test->assertSet('activeRevisionId', $v2Rev->id);

        // Pastikan badge "Versi Aktif" hanya muncul tepat 1 kali di halaman
        $html = $test->html();
        $countActiveBadges = substr_count($html, 'Versi Aktif');
        $this->assertEquals(1, $countActiveBadges);
    }

    /**
     * (e) Pulihkan v1 → v3 identik dengan v1.
     */
    public function test_pulihkan_v1_menjadi_v3_identik_dengan_v1(): void
    {
        $sop = $this->createFinalSopWithData($this->admin, 1, 'Data Asli Versi 1');

        // Bikin v2
        $sop->update(['current_version' => 2, 'nama_sop' => 'Data Baru Versi 2']);
        SopRevisionService::record($sop, 'revised', 'Revisi ke v2', $this->admin);

        $sop->refresh();
        $this->assertEquals(2, $sop->current_version);

        $v1Revision = SopRevision::where('sop_id', $sop->id)->where('version', 1)->firstOrFail();

        // Pulihkan v1 di SopHistory
        Livewire::actingAs($this->admin)
            ->test(SopHistory::class, ['sop' => $sop])
            ->call('openRestoreModal', $v1Revision->id, 1)
            ->assertSet('showRestoreModal', true)
            ->assertSet('selectedVersion', 1)
            ->set('catatanRestore', 'Memulihkan kembali ketentuan versi 1')
            ->call('confirmRestore');

        $sop->refresh();
        $this->assertEquals(3, $sop->current_version);
        $this->assertEquals('final', $sop->status);
        $this->assertEquals('Data Asli Versi 1', $sop->nama_sop);

        // Cek record restored
        $restoreRev = SopRevision::where('sop_id', $sop->id)->where('version', 3)->first();
        $this->assertNotNull($restoreRev);
        $this->assertEquals('restored', $restoreRev->action);
        $this->assertEquals('Data Asli Versi 1', $restoreRev->snapshot['nama_sop']);
    }

    /**
     * Batalkan revisi mengembalikan data versi sebelumnya
     */
    public function test_batalkan_revisi_mengembalikan_data_versi_sebelumnya(): void
    {
        $sop = $this->createFinalSopWithData($this->admin, 1, 'Judul v1 Asli');

        // Masuk mode revisi
        Livewire::actingAs($this->admin)
            ->test(SopEdit::class, ['sop' => $sop])
            ->call('startRevision');

        $sop->refresh();
        $this->assertEquals('draft', $sop->status);
        $this->assertEquals(1, $sop->revising_from_version);

        // Ubah nama di draft
        $sop->update(['nama_sop' => 'Judul Berubah Sementara']);

        // Batalkan revisi
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop])
            ->call('cancelRevision')
            ->assertRedirect(route('sop.show', $sop));

        $sop->refresh();
        $this->assertEquals('final', $sop->status);
        $this->assertNull($sop->revising_from_version);
        $this->assertEquals('Judul v1 Asli', $sop->nama_sop);
    }

    /**
     * Policy hapus: admin boleh hapus semua; pegawai hanya SOP buatannya sendiri yang berstatus draft
     */
    public function test_policy_hapus_sop(): void
    {
        $adminFinalSop = $this->createFinalSopWithData($this->admin, 1, 'Final Admin SOP');
        $pegawaiDraftSop = Sop::create([
            'user_id' => $this->pegawai->id,
            'team_id' => $this->team->id,
            'owner_team_id' => $this->team->id,
            'nama_sop' => 'Draft Pegawai',
            'status' => 'draft',
            'current_version' => 1,
        ]);
        $otherTeam = Team::create([
            'nama' => 'Tim Lain',
            'jenis' => 'teknis',
            'urutan' => 2,
            'aktif' => true,
        ]);
        $otherTeamUser = User::factory()->create([
            'role' => 'tim',
            'team_id' => $otherTeam->id,
        ]);
        $otherTeamFinalSop = $this->createFinalSopWithData($otherTeamUser, 1, 'Final Tim Lain SOP');
        $otherTeamFinalSop->update(['team_id' => $otherTeam->id, 'owner_team_id' => $otherTeam->id]);
        $pegawaiFinalSop = $this->createFinalSopWithData($this->pegawai, 1, 'Final Pegawai SOP');

        // Admin boleh hapus SOP siapapun (draft maupun final)
        $this->assertTrue($this->admin->can('delete', $adminFinalSop));
        $this->assertTrue($this->admin->can('delete', $pegawaiDraftSop));
        $this->assertTrue($this->admin->can('delete', $pegawaiFinalSop));

        // Pegawai hanya boleh hapus draft milik timnya
        $this->assertTrue($this->pegawai->can('delete', $pegawaiDraftSop));

        // Pegawai TIDAK boleh hapus final milik timnya
        $this->assertFalse($this->pegawai->can('delete', $pegawaiFinalSop));

        // Pegawai TIDAK boleh hapus SOP tim lain
        $this->assertFalse($this->pegawai->can('delete', $otherTeamFinalSop));
    }

    private function createFinalSopWithData(User $user, int $version = 1, string $nama = 'SOP Dummy'): Sop
    {
        $sop = Sop::create([
            'user_id' => $user->id,
            'team_id' => $this->team->id,
            'kategori' => 'reguler',
            'bagian_tim_kerja' => 'Subbagian Umum',
            'nomor_sop' => 'SOP/01/BPS/'.$version,
            'nama_sop' => $nama,
            'status' => 'final',
            'current_version' => $version,
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'pengesah_nama' => 'Pimpinan BPS',
            'pengesah_nip' => '198001012005011001',
            'tgl_pembuatan' => '2026-01-01',
            'tgl_revisi' => '2026-01-02',
            'tgl_efektif' => '2026-01-03',
            'dasar_hukum' => ['UU No. 5 Tahun 2014'],
            'kualifikasi_pelaksana' => ['Memahami hak cuti'],
            'keterkaitan' => ['SOP Presensi'],
            'peralatan' => ['Komputer'],
            'peringatan' => ['Pengajuan minimal 3 hari sebelumnya'],
            'pencatatan_pendataan' => ['Buku registrasi cuti'],
        ]);

        $exec = SopExecutor::create([
            'sop_id' => $sop->id,
            'nama' => 'Staff Pengolah',
            'urutan' => 1,
        ]);

        $act1 = SopActivity::create([
            'sop_id' => $sop->id,
            'executor_id' => $exec->id,
            'urutan' => 1,
            'uraian' => 'Langkah satu',
            'shape' => 'start',
            'input' => '-',
            'waktu' => '5 menit',
            'output' => 'Output 1',
            'keterangan' => '-',
        ]);

        $act2 = SopActivity::create([
            'sop_id' => $sop->id,
            'executor_id' => $exec->id,
            'urutan' => 2,
            'uraian' => 'Langkah selesai',
            'shape' => 'end',
            'input' => 'Output 1',
            'waktu' => '5 menit',
            'output' => 'Selesai',
            'keterangan' => '-',
        ]);

        $act1->update(['next_activity_id' => $act2->id]);

        SopRevisionService::record($sop, 'finalized', 'SOP difinalkan', $user);

        return $sop;
    }
}
