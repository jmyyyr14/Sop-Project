<?php

namespace Tests\Feature;

use App\Livewire\Sop\Wizard;
use App\Models\Setting;
use App\Models\Sop;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SopPolishTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $pegawai;

    protected Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->team = Team::create([
            'nama' => 'Tim Statistik Sosial',
            'jenis' => 'teknis',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $this->admin = User::factory()->create([
            'name' => 'Admin Penguji',
            'email' => 'admin.test@bps.go.id',
            'role' => 'admin',
        ]);

        $this->pegawai = User::factory()->create([
            'name' => 'Pegawai Penguji',
            'email' => 'pegawai.test@bps.go.id',
            'role' => 'pegawai',
            'team_id' => $this->team->id,
        ]);
    }

    public function test_help_page_is_accessible_by_authenticated_users(): void
    {
        $response = $this->actingAs($this->pegawai)->get('/bantuan');

        $response->assertStatus(200);
        $response->assertSee('Bantuan & Panduan');
        $response->assertSee('Membuat SOP Baru');
        $response->assertSee('Mengisi Cover Dokumen SOP');
        $response->assertSee('Membuat Flowchart');
        $response->assertSee('Konektor: Lingkaran Huruf A, B, C');
        $response->assertSee('Cara membaca garis yang berlanjut ke halaman lain.');
        $response->assertSee('Garis dan Panah');
        $response->assertSee('Cara membaca arah alur pada flowchart.');
        $response->assertSee('Garis menuju segilima berhuruf');
        $response->assertSee('id="konektor"', false);
        $response->assertSee('id="garis-panah"', false);
    }

    public function test_settings_page_accessible_by_admin(): void
    {
        $response = $this->actingAs($this->admin)->get('/pengaturan');

        $response->assertStatus(200);
        $response->assertSee('Pengaturan Sistem');
        $response->assertSee('Format Nomor SOP');
    }

    public function test_settings_page_forbidden_for_pegawai_and_guest(): void
    {
        // Tamu (guest) diarahkan ke login
        $guestResponse = $this->get('/pengaturan');
        $guestResponse->assertRedirect('/login');

        // Pegawai ditolak dengan kode 403
        $pegawaiResponse = $this->actingAs($this->pegawai)->get('/pengaturan');
        $pegawaiResponse->assertStatus(403);
    }

    public function test_settings_are_applied_when_new_sop_is_created(): void
    {
        Setting::set('pengesah_jabatan', 'Plt. Kepala BPS Bangka Barat');
        Setting::set('pengesah_nama', 'Siti Rahma, S.Stat.');
        Setting::set('pengesah_nip', '198801012010012001');

        $response = $this->actingAs($this->admin)->get('/sop/create');

        $createdSop = Sop::latest()->first();
        $this->assertNotNull($createdSop);
        $this->assertEquals('Plt. Kepala BPS Bangka Barat', $createdSop->pengesah_jabatan);
        $this->assertEquals('Siti Rahma, S.Stat.', $createdSop->pengesah_nama);
        $this->assertEquals('198801012010012001', $createdSop->pengesah_nip);

        $response->assertRedirect(route('sop.edit', $createdSop));
    }

    public function test_user_create_artisan_command(): void
    {
        $this->artisan('sop:user-create', [
            'name' => 'Staf Baru BPS',
            'email' => 'staf.baru@bps.go.id',
            '--password' => 'BpsBabar2026New!',
            '--role' => 'pegawai',
            '--tim' => (string) $this->team->id,
        ])
            ->expectsOutputToContain('Akun pengguna berhasil dibuat')
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'email' => 'staf.baru@bps.go.id',
            'role' => 'tim',
            'team_id' => $this->team->id,
        ]);
    }

    public function test_friendly_404_error_page(): void
    {
        $response = $this->actingAs($this->pegawai)->get('/halaman-acak-yang-tidak-ada-12345');

        $response->assertStatus(404);
        $response->assertSee('Halaman Tidak Ditemukan');
        $response->assertSee('Kembali ke Dashboard');
    }

    public function test_wizard_step_3_and_4_help_quick_links_and_connector_hint(): void
    {
        $sop = Sop::create([
            'user_id' => $this->pegawai->id,
            'kategori' => 'inovasi',
            'nomor_sop' => 'SOP/01/BPS/2026',
            'nama_sop' => 'Pengajuan Cuti Pegawai',
            'status' => 'draft',
            'current_version' => 1,
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'pengesah_nama' => 'Budi Santoso, S.Si.',
            'pengesah_nip' => '198001012005011001',
            'tgl_pembuatan' => '2026-01-05',
            'tgl_revisi' => '2026-01-08',
            'tgl_efektif' => '2026-01-10',
            'dasar_hukum' => ['UU No. 5 Tahun 2014'],
            'kualifikasi_pelaksana' => ['Memahami hak cuti'],
            'keterkaitan' => ['SOP Presensi'],
            'peralatan' => ['Komputer'],
            'peringatan' => ['Pengajuan tepat waktu'],
            'pencatatan_pendataan' => ['Buku registrasi'],
        ]);
        $ex = $sop->executors()->create(['nama' => 'Pelaksana 1', 'urutan' => 1]);
        $sop->activities()->create([
            'urutan' => 1,
            'uraian' => 'Aktivitas Pertama',
            'executor_id' => $ex->id,
            'shape' => 'start',
        ]);

        // Step 3 pada SOP 1 halaman (tanpa konektor): tautan cepat muncul, teks bantu konektor TIDAK muncul
        Livewire::actingAs($this->pegawai)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('step', 3)
            ->assertSee('Apa arti huruf A/B di flowchart?')
            ->assertSee('Arti garis dan panah')
            ->assertSee('#konektor', false)
            ->assertSee('#garis-panah', false)
            ->assertDontSee('Huruf di segilima (A, B, …) menandakan alur berlanjut ke halaman lain.')
            ->set('step', 4)
            ->assertSee('Apa arti huruf A/B di flowchart?')
            ->assertSee('Arti garis dan panah');

        // Tambahkan aktivitas hingga >1 halaman sehingga muncul konektor antar halaman
        for ($i = 2; $i <= 12; $i++) {
            $sop->activities()->create([
                'urutan' => $i,
                'uraian' => "Aktivitas ke-{$i}",
                'executor_id' => $ex->id,
                'shape' => ($i === 12) ? 'end' : 'process',
            ]);
        }
        $sop->forceFill(['updated_at' => now()->addMinute()])->save();

        Livewire::actingAs($this->pegawai)
            ->test(Wizard::class, ['sop' => $sop->fresh()])
            ->set('step', 3)
            ->assertSee('Huruf di segilima (A, B, …) menandakan alur berlanjut ke halaman lain.')
            ->assertSee('Pelajari');
    }

    public function test_sopacak_branding_on_screen_and_excluded_from_print_documents(): void
    {
        $this->assertSame('SOPACAK', config('sopacak.nama'));
        $this->assertSame('Sistem Optimalisasi Prosedural dan Cara Alur Kerja', config('sopacak.kepanjangan'));
        $this->assertSame('SOP Tertata, Alur Kerja Terjaga, Kinerja Optimal.', config('sopacak.tagline'));
        $this->assertSame('BPS Kabupaten Bangka Barat', config('sopacak.instansi'));

        // Login page
        $loginResponse = $this->get('/login');
        $loginResponse->assertStatus(200);
        $loginResponse->assertSee('<title>Masuk | SOPACAK</title>', false);
        $loginResponse->assertSee('Sistem Optimalisasi Prosedural dan Cara Alur Kerja');
        $loginResponse->assertSee('SOP Tertata, Alur Kerja Terjaga, Kinerja Optimal.');
        $loginResponse->assertSee('Masuk ke SOPACAK');

        // Dashboard & Sidebar
        $dashboardResponse = $this->actingAs($this->pegawai)->get('/dashboard');
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('<title>Dashboard | SOPACAK</title>', false);
        $dashboardResponse->assertSee('<span class="font-extrabold">SOP</span><span class="font-medium">ACAK</span>', false);
        $dashboardResponse->assertDontSee('SOP Builder');
        $dashboardResponse->assertDontSee('Aplikasi SOP');

        // Help page
        $helpResponse = $this->actingAs($this->pegawai)->get('/bantuan');
        $helpResponse->assertStatus(200);
        $helpResponse->assertSee('<title>Bantuan &amp; Panduan Penggunaan | SOPACAK</title>', false);
        $helpResponse->assertSee('Panduan SOPACAK');
        $helpResponse->assertSee('Sistem Optimalisasi Prosedural dan Cara Alur Kerja');
        $helpResponse->assertSee('SOPACAK membantu Anda menyusun SOP');

        // Print & PDF views MUST NOT contain SOPACAK
        $sop = Sop::create([
            'user_id' => $this->pegawai->id,
            'kategori' => 'inovasi',
            'nomor_sop' => 'SOP/99/BPS/2026',
            'nama_sop' => 'SOP Uji Cetak',
            'status' => 'final',
            'current_version' => 1,
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'pengesah_nama' => 'Budi Santoso, S.Si.',
            'pengesah_nip' => '198001012005011001',
            'tgl_pembuatan' => '2026-01-05',
            'tgl_revisi' => '2026-01-08',
            'tgl_efektif' => '2026-01-10',
            'dasar_hukum' => ['UU No. 5 Tahun 2014'],
            'kualifikasi_pelaksana' => ['Memahami prosedur'],
            'keterkaitan' => ['SOP Terkait'],
            'peralatan' => ['Komputer'],
            'peringatan' => ['Tepat waktu'],
            'pencatatan_pendataan' => ['Arsip elektronik'],
        ]);
        $ex = $sop->executors()->create(['nama' => 'Pelaksana 1', 'urutan' => 1]);
        $sop->activities()->create([
            'urutan' => 1,
            'uraian' => 'Aktivitas Pertama',
            'executor_id' => $ex->id,
            'shape' => 'start',
        ]);

        $sopPrintResponse = $this->actingAs($this->pegawai)->get(route('sop.print', $sop));
        $sopPrintResponse->assertStatus(200);
        $sopPrintResponse->assertDontSee('SOPACAK');

        $rekapPrintResponse = $this->actingAs($this->pegawai)->get(route('rekap.print'));
        $rekapPrintResponse->assertStatus(200);
        $rekapPrintResponse->assertDontSee('SOPACAK');
    }
}
