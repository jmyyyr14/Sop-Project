<?php

namespace Tests\Feature;

use App\Livewire\Admin\ManageTeams;
use App\Livewire\Dashboard;
use App\Livewire\Sop\SopIndex;
use App\Livewire\Sop\SopShow;
use App\Livewire\Sop\Wizard;
use App\Models\Sop;
use App\Models\Team;
use App\Models\User;
use App\Services\SopRevisionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SopTeamStructureTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $pegawai;

    protected Team $teamTeknis;

    protected Team $teamNonTeknis;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->pegawai = User::factory()->create([
            'role' => 'pegawai',
        ]);

        $this->teamTeknis = Team::create([
            'nama' => 'Tim Statistik Sosial',
            'jenis' => 'teknis',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $this->teamNonTeknis = Team::create([
            'nama' => 'Tim Subbagian Umum',
            'jenis' => 'non_teknis',
            'urutan' => 2,
            'aktif' => true,
        ]);
    }

    /**
     * a) Membuat SOP reguler tanpa tim ditolak; SOP inovasi tanpa tim diterima dan team_id null.
     */
    public function test_reguler_sop_requires_team_while_inovasi_sop_accepts_null_team(): void
    {
        // 1. Reguler tanpa tim ditolak
        $sopReguler = Sop::create([
            'user_id' => $this->admin->id,
            'status' => 'draft',
            'kategori' => 'reguler',
            'team_id' => null,
            'current_version' => 1,
            'nomor_sop' => 'SOP-001',
            'nama_sop' => 'SOP Reguler Tes',
        ]);

        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sopReguler])
            ->set('kategori', 'reguler')
            ->set('team_id', null)
            ->call('nextStep')
            ->assertHasErrors(['team_id'])
            ->assertSet('step', 1);

        // 2. SOP inovasi tanpa tim diterima & team_id null
        $sopInovasi = Sop::create([
            'user_id' => $this->admin->id,
            'status' => 'draft',
            'kategori' => 'inovasi',
            'team_id' => null,
            'current_version' => 1,
            'nomor_sop' => 'SOP-INOV-001',
            'nama_sop' => 'SOP Inovasi Tes',
            'bagian_tim_kerja' => 'Tim Inovasi Khusus',
        ]);

        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sopInovasi])
            ->set('kategori', 'inovasi')
            ->set('team_id', null)
            ->set('nomor_sop', 'SOP-INOV-001')
            ->set('nama_sop', 'SOP Inovasi Tes')
            ->set('bagian_tim_kerja', 'Tim Inovasi Khusus')
            ->set('tgl_pembuatan', '2026-10-19')
            ->set('tgl_revisi', '2026-10-19')
            ->set('tgl_efektif', '2026-11-01')
            ->set('pengesah_jabatan', 'Kepala BPS Kabupaten Bangka Barat')
            ->set('pengesah_nama', 'Budi Santoso, S.Si.')
            ->set('pengesah_nip', '198001012005011001')
            ->set('dasar_hukum', ['Perpres 86/2007'])
            ->set('kualifikasi_pelaksana', ['Pendidikan D3/S1'])
            ->set('keterkaitan', ['SOP Diseminasi Statistik'])
            ->set('peralatan', ['Komputer dan Jaringan'])
            ->set('peringatan', ['Pelayanan tertunda jika sistem offline'])
            ->set('pencatatan_pendataan', ['Logbook Pengunjung PST'])
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('step', 2);

        $sopInovasi->refresh();
        $this->assertEquals('inovasi', $sopInovasi->kategori);
        $this->assertNull($sopInovasi->team_id);
    }

    /**
     * b) Mengganti jenis dari reguler ke inovasi mengosongkan team_id.
     */
    public function test_switching_category_from_reguler_to_inovasi_clears_team_id(): void
    {
        $sop = Sop::create([
            'user_id' => $this->admin->id,
            'status' => 'draft',
            'kategori' => 'reguler',
            'team_id' => $this->teamTeknis->id,
            'current_version' => 1,
            'nomor_sop' => 'SOP-002',
            'nama_sop' => 'SOP Switch Kategori',
            'bagian_tim_kerja' => $this->teamTeknis->nama,
        ]);

        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop])
            ->assertSet('kategori', 'reguler')
            ->assertSet('team_id', $this->teamTeknis->id)
            ->set('kategori', 'inovasi')
            ->assertSet('team_id', null);
    }

    /**
     * c) Bagian/Tim Kerja terisi otomatis dari tim untuk reguler, manual untuk inovasi.
     */
    public function test_bagian_tim_kerja_auto_filled_for_reguler_and_manual_for_inovasi(): void
    {
        $sop = Sop::create([
            'user_id' => $this->admin->id,
            'status' => 'draft',
            'kategori' => 'reguler',
            'current_version' => 1,
            'nomor_sop' => 'SOP-003',
            'nama_sop' => 'SOP Auto Fill',
        ]);

        // Reguler: ganti tim otomatis isi bagian_tim_kerja (tanpa awalan Tim / SOP Tim)
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('kategori', 'reguler')
            ->set('team_id', $this->teamTeknis->id)
            ->assertSet('bagian_tim_kerja', 'Statistik Sosial')
            ->set('team_id', $this->teamNonTeknis->id)
            ->assertSet('bagian_tim_kerja', 'Subbagian Umum');

        // Inovasi: bagian_tim_kerja diisi manual
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('kategori', 'inovasi')
            ->set('bagian_tim_kerja', 'Inisiatif Pojok Statistik Mandiri')
            ->assertSet('bagian_tim_kerja', 'Inisiatif Pojok Statistik Mandiri');
    }

    /**
     * d) Dashboard menampilkan satu kartu per tim aktif; menambah tim baru di Pengaturan langsung menambah kartu;
     *    menonaktifkan tim menghilangkannya dari grid tetapi SOP lamanya tetap terbaca.
     */
    public function test_dashboard_displays_active_teams_and_reacts_to_team_changes(): void
    {
        // Buat tim ketiga yang nonaktif
        $inactiveTeam = Team::create([
            'nama' => 'Tim Nonaktif Lama',
            'jenis' => 'non_teknis',
            'urutan' => 3,
            'aktif' => false,
        ]);

        // Buat SOP untuk tim nonaktif
        $sopOld = Sop::create([
            'user_id' => $this->admin->id,
            'status' => 'final',
            'kategori' => 'reguler',
            'team_id' => $inactiveTeam->id,
            'current_version' => 1,
            'nomor_sop' => 'SOP-OLD-001',
            'nama_sop' => 'SOP Lama Tim Nonaktif',
            'bagian_tim_kerja' => $inactiveTeam->nama,
        ]);

        // 1. Dashboard menampilkan tim aktif dan tidak menampilkan tim nonaktif pada grid tim
        $dashboard = Livewire::actingAs($this->admin)->test(Dashboard::class);
        $dashboard->assertSee('Tim Statistik Sosial')
            ->assertSee('Tim Subbagian Umum')
            ->assertDontSee('Tim Nonaktif Lama');

        // Old SOP tetap terbaca di sistem (misal lewat SopShow)
        $this->actingAs($this->admin)
            ->get(route('sop.show', $sopOld))
            ->assertOk()
            ->assertSee('SOP Lama Tim Nonaktif');

        // 2. Tambah tim baru melalui Team::create (sebagaimana dilakukan di Pengaturan)
        Team::create([
            'nama' => 'Tim Humas & Protokol',
            'jenis' => 'non_teknis',
            'urutan' => 4,
            'aktif' => true,
        ]);

        // Dashboard langsung menampilkan kartu tim baru
        Livewire::actingAs($this->admin)
            ->test(Dashboard::class)
            ->assertSee('Tim Humas & Protokol');

        // 3. Menonaktifkan tim aktif menghilangkannya dari grid tim di dashboard
        $this->teamTeknis->update(['aktif' => false]);
        Livewire::actingAs($this->admin)
            ->test(Dashboard::class)
            ->assertDontSee('Tim Statistik Sosial');
    }

    /**
     * e) /sop?kategori=inovasi tidak menampilkan chip tim; /sop?tim={id} memfilter benar.
     */
    public function test_sop_index_tabs_and_filtering(): void
    {
        $sopTeknis = Sop::create([
            'user_id' => $this->admin->id,
            'status' => 'final',
            'kategori' => 'reguler',
            'team_id' => $this->teamTeknis->id,
            'current_version' => 1,
            'nomor_sop' => 'SOP-TEK-001',
            'nama_sop' => 'SOP Sosialisasi Survei',
            'bagian_tim_kerja' => $this->teamTeknis->nama,
        ]);

        $sopNonTeknis = Sop::create([
            'user_id' => $this->admin->id,
            'status' => 'draft',
            'kategori' => 'reguler',
            'team_id' => $this->teamNonTeknis->id,
            'current_version' => 1,
            'nomor_sop' => 'SOP-NON-002',
            'nama_sop' => 'SOP Pengadaan Perlengkapan',
            'bagian_tim_kerja' => $this->teamNonTeknis->nama,
        ]);

        $sopInovasi = Sop::create([
            'user_id' => $this->admin->id,
            'status' => 'final',
            'kategori' => 'inovasi',
            'team_id' => null,
            'current_version' => 1,
            'nomor_sop' => 'SOP-INOV-003',
            'nama_sop' => 'SOP Layanan Bot WhatsApp',
            'bagian_tim_kerja' => 'Tim Inovasi IT',
        ]);

        // Kategori Inovasi: tidak menampilkan chip tim
        Livewire::actingAs($this->admin)
            ->test(SopIndex::class, ['kategori' => 'inovasi'])
            ->assertDontSeeHtml('id="team-chips"')
            ->assertSee('SOP Layanan Bot WhatsApp')
            ->assertDontSee('SOP Sosialisasi Survei');

        // Filter per tim (?tim=id)
        Livewire::actingAs($this->admin)
            ->test(SopIndex::class, ['kategori' => 'reguler', 'tim' => (string) $this->teamTeknis->id])
            ->assertSee('SOP Sosialisasi Survei')
            ->assertDontSee('SOP Pengadaan Perlengkapan');
    }

    /**
     * f) Snapshot menyimpan team_id (null untuk inovasi) dan kategori;
     *    melihat versi lama dan memulihkan versi tetap benar; versi lama tanpa field baru tetap dirender.
     */
    public function test_snapshots_save_and_restore_team_id_and_kategori_and_handle_legacy(): void
    {
        // 1. Snapshot menyimpan team_id & kategori
        $sop = Sop::create([
            'user_id' => $this->admin->id,
            'status' => 'draft',
            'kategori' => 'reguler',
            'team_id' => $this->teamTeknis->id,
            'current_version' => 1,
            'nomor_sop' => 'SOP-SNAP-001',
            'nama_sop' => 'SOP Snapshot Test',
            'bagian_tim_kerja' => $this->teamTeknis->nama,
        ]);

        $rev1 = SopRevisionService::record($sop, 'finalized', 'Versi 1 dibuat', $this->admin);
        $this->assertEquals('reguler', $rev1->snapshot['sop']['kategori']);
        $this->assertEquals($this->teamTeknis->id, $rev1->snapshot['sop']['team_id']);

        // Update ke inovasi dan snapshot v2
        $sop->update([
            'kategori' => 'inovasi',
            'team_id' => null,
            'current_version' => 2,
            'nama_sop' => 'SOP Snapshot Diubah ke Inovasi',
        ]);
        $rev2 = SopRevisionService::record($sop, 'revised', 'Versi 2 diubah ke Inovasi', $this->admin);
        $this->assertEquals('inovasi', $rev2->snapshot['sop']['kategori']);
        $this->assertNull($rev2->snapshot['sop']['team_id']);

        // 2. Pulihkan (restore) ke Versi 1
        SopRevisionService::restoreToSop($sop, $rev1->snapshot);
        $sop->refresh();
        $this->assertEquals('reguler', $sop->kategori);
        $this->assertEquals($this->teamTeknis->id, $sop->team_id);

        // 3. Snapshot versi lama (legacy) tanpa kategori & team_id tetap dapat dihydrate & dirender
        $legacySnapshot = $rev1->snapshot;
        unset($legacySnapshot['sop']['kategori'], $legacySnapshot['sop']['team_id']);

        $hydratedSop = SopRevisionService::hydrateFromSnapshot($legacySnapshot, $sop);
        $this->assertEquals('reguler', $hydratedSop->kategori);
        $this->assertNull($hydratedSop->team_id);

        // Cek halaman melihat versi lama (SopShow version) dengan legacy snapshot
        $sop->revisions()->create([
            'user_id' => $this->admin->id,
            'action' => 'revised',
            'catatan' => 'Versi lama legacy',
            'version' => 99,
            'snapshot' => $legacySnapshot,
        ]);

        $this->actingAs($this->admin)
            ->get(route('sop.show.version', ['sop' => $sop, 'version' => 99]))
            ->assertOk()
            ->assertSee('SOP Snapshot Test');
    }

    /**
     * g) Hanya admin boleh membuka halaman Tim. Pegawai mendapat 403.
     */
    public function test_only_admin_can_access_manage_teams_page(): void
    {
        // Pegawai tidak diizinkan (403)
        $this->actingAs($this->pegawai)
            ->get(route('admin.teams'))
            ->assertForbidden();

        Livewire::actingAs($this->pegawai)
            ->test(ManageTeams::class)
            ->assertForbidden();

        // Admin diizinkan (200)
        $this->actingAs($this->admin)
            ->get(route('admin.teams'))
            ->assertOk();

        Livewire::actingAs($this->admin)
            ->test(ManageTeams::class)
            ->assertOk();
    }
}
