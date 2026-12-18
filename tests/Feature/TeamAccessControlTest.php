<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\Sop\RekapIndex;
use App\Livewire\Sop\SopEdit;
use App\Livewire\Sop\SopHistory;
use App\Livewire\Sop\SopIndex;
use App\Livewire\Sop\SopTrash;
use App\Livewire\Sop\Wizard;
use App\Models\Sop;
use App\Models\Team;
use App\Models\User;
use App\Services\SopNumberService;
use App\Services\SopRekapService;
use App\Services\SopRevisionService;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

class TeamAccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected Team $teamA;

    protected Team $teamB;

    protected User $admin;

    protected User $pimpinan;

    protected User $userTimA;

    protected User $coworkerTimA;

    protected User $userTimB;

    protected User $userUnassigned;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teamA = Team::create([
            'nama' => 'Tim Statistik Sosial',
            'kode' => 'SOS',
            'jenis' => 'teknis',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $this->teamB = Team::create([
            'nama' => 'Tim Statistik Produksi',
            'kode' => 'PRD',
            'jenis' => 'teknis',
            'urutan' => 2,
            'aktif' => true,
        ]);

        $this->admin = User::factory()->create([
            'name' => 'Admin Utama',
            'role' => 'admin',
            'team_id' => null,
        ]);

        $this->pimpinan = User::factory()->create([
            'name' => 'Kepala BPS',
            'role' => 'pimpinan',
            'team_id' => null,
        ]);

        $this->userTimA = User::factory()->create([
            'name' => 'Budi Santoso',
            'role' => 'tim',
            'team_id' => $this->teamA->id,
        ]);

        $this->coworkerTimA = User::factory()->create([
            'name' => 'Siti Rahma',
            'role' => 'tim',
            'team_id' => $this->teamA->id,
        ]);

        $this->userTimB = User::factory()->create([
            'name' => 'Andi Wijaya',
            'role' => 'tim',
            'team_id' => $this->teamB->id,
        ]);

        $this->userUnassigned = User::factory()->create([
            'name' => 'Akun Belum Dialokasikan',
            'role' => 'tim',
            'team_id' => null,
        ]);
    }

    protected function createSopForTeam(Team $team, User $owner, string $status = 'final', string $kategori = 'reguler', ?string $nama = null): Sop
    {
        $sop = Sop::create([
            'user_id' => $owner->id,
            'team_id' => $kategori === 'inovasi' ? null : $team->id,
            'owner_team_id' => $team->id,
            'kategori' => $kategori,
            'bagian_tim_kerja' => $team->nama,
            'nama_sop' => $nama ?? "SOP {$team->kode} {$status}",
            'status' => $status,
            'current_version' => 1,
            'tgl_pembuatan' => '2026-06-01',
            'tgl_efektif' => '2026-06-02',
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'pengesah_nama' => 'Pejabat Pengesah',
            'pengesah_nip' => '198001012005011001',
            'dasar_hukum' => ['UU No. 16 Tahun 1997'],
        ]);

        if ($status === 'final') {
            SopNumberService::assignIfNeeded($sop);
            SopRevisionService::record($sop->refresh(), 'finalized', 'Final awal', $owner);
        } else {
            SopRevisionService::record($sop, 'created', 'Draft awal', $owner);
        }

        return $sop->refresh();
    }

    public function test_default_flag_true_allows_read_only_final_cross_team_and_forbids_write_while_draft_is_404(): void
    {
        $this->assertTrue((bool) config('sopacak.tim_lihat_final_tim_lain'));

        $sopBFinal = $this->createSopForTeam($this->teamB, $this->userTimB, 'final', 'reguler', 'SOP Final Produksi');
        $sopBDraft = $this->createSopForTeam($this->teamB, $this->userTimB, 'draft', 'reguler', 'SOP Draft Produksi');
        $sopBInovasiFinal = $this->createSopForTeam($this->teamB, $this->userTimB, 'final', 'inovasi', 'Inovasi Final Produksi');
        $sopBInovasiDraft = $this->createSopForTeam($this->teamB, $this->userTimB, 'draft', 'inovasi', 'Inovasi Draft Produksi');

        // Pegawai A dapat melihat, mencetak, mengunduh PDF, membuka riwayat & versi lama SOP final Tim B (200)
        $this->actingAs($this->userTimA)->get(route('sop.show', $sopBFinal))
            ->assertOk()
            ->assertSeeText('SOP milik Tim Statistik Produksi. Baca saja.')
            ->assertDontSee('Edit SOP');
        $this->actingAs($this->userTimA)->get(route('sop.print', $sopBFinal))
            ->assertOk()
            ->assertDontSee('SOPACAK');
        $pdfResponse = $this->actingAs($this->userTimA)->get(route('sop.pdf', $sopBFinal));
        $this->assertContains($pdfResponse->getStatusCode(), [200, 302]);
        $this->actingAs($this->userTimA)->get(route('sop.show.history', $sopBFinal))
            ->assertOk()
            ->assertDontSee('Pulihkan versi ini');
        $this->actingAs($this->userTimA)->get(route('sop.show.version', ['sop' => $sopBFinal, 'version' => 1]))->assertOk();
        $this->actingAs($this->userTimA)->get(route('sop.show', $sopBInovasiFinal))->assertOk();

        // Aksi tulis pada SOP final Tim B ditolak (403)
        $this->actingAs($this->userTimA)->get(route('sop.edit', $sopBFinal))->assertForbidden();
        $this->assertFalse($this->userTimA->can('update', $sopBFinal));
        $this->assertFalse($this->userTimA->can('startRevision', $sopBFinal));
        $this->assertFalse($this->userTimA->can('duplicate', $sopBFinal));
        $this->assertFalse($this->userTimA->can('delete', $sopBFinal));
        $this->assertFalse($this->userTimA->can('restore', $sopBFinal));
        $this->assertFalse($this->userTimA->can('restoreVersion', $sopBFinal));

        // Panggilan Livewire langsung untuk edit/startRevision/duplicate/restoreVersion ditolak 403
        Livewire::actingAs($this->userTimA)->test(Wizard::class, ['sop' => $sopBFinal])->assertForbidden();
        Livewire::actingAs($this->userTimA)->test(SopEdit::class, ['sop' => $sopBFinal])->assertForbidden();
        Livewire::actingAs($this->userTimA)->test(SopIndex::class)->call('duplicate', $sopBFinal->id)->assertForbidden();
        $revB = $sopBFinal->revisions()->first();
        Livewire::actingAs($this->userTimA)->test(SopHistory::class, ['sop' => $sopBFinal])
            ->call('openRestoreModal', $revB->id, 1)
            ->assertForbidden();

        // Draft Tim B (reguler & inovasi) tetap 404
        $this->actingAs($this->userTimA)->get(route('sop.show', $sopBDraft))->assertNotFound();
        $this->actingAs($this->userTimA)->get(route('sop.edit', $sopBDraft))->assertNotFound();
        $this->actingAs($this->userTimA)->get(route('sop.show', $sopBInovasiDraft))->assertNotFound();

        // Rekan satu tim A dapat melihat dan mengubah draft milik tim A yang dibuat rekan lain
        $sopADraftByBudi = $this->createSopForTeam($this->teamA, $this->userTimA, 'draft', 'reguler', 'Draft Budi Sosial');
        $this->actingAs($this->coworkerTimA)->get(route('sop.show', $sopADraftByBudi))->assertOk();
        $this->actingAs($this->coworkerTimA)->get(route('sop.edit', $sopADraftByBudi))->assertOk();
    }

    public function test_flag_false_restores_strict_team_isolation_with_404_for_other_team_final(): void
    {
        config(['sopacak.tim_lihat_final_tim_lain' => false]);

        $sopBFinal = $this->createSopForTeam($this->teamB, $this->userTimB, 'final', 'reguler', 'SOP Final Produksi');
        $sopAFinal = $this->createSopForTeam($this->teamA, $this->userTimA, 'final', 'reguler', 'SOP Final Sosial');

        $this->actingAs($this->userTimA)->get(route('sop.show', $sopBFinal))->assertNotFound();
        $this->actingAs($this->userTimA)->get(route('sop.print', $sopBFinal))->assertNotFound();
        $this->actingAs($this->userTimA)->get(route('sop.show.history', $sopBFinal))->assertNotFound();
        $this->actingAs($this->userTimA)->get(route('sop.show', $sopAFinal))->assertOk();
    }

    public function test_pimpinan_is_read_only_across_all_teams_including_draft_and_admin_has_full_access(): void
    {
        $sopA = $this->createSopForTeam($this->teamA, $this->userTimA, 'final', 'reguler', 'SOP Sosial Final');
        $sopB = $this->createSopForTeam($this->teamB, $this->userTimB, 'draft', 'reguler', 'SOP Produksi Draft');

        // Pimpinan bisa melihat & mencetak semua SOP (termasuk draft), riwayat, rekap
        $this->actingAs($this->pimpinan)->get(route('sop.show', $sopA))->assertOk();
        $this->actingAs($this->pimpinan)->get(route('sop.show', $sopB))->assertOk();
        $this->actingAs($this->pimpinan)->get(route('sop.print', $sopA))->assertOk();
        $this->actingAs($this->pimpinan)->get(route('sop.show.history', $sopA))->assertOk();
        $this->actingAs($this->pimpinan)->get(route('rekap'))->assertOk();
        $this->actingAs($this->pimpinan)->get(route('rekap.print'))->assertOk();

        // Pimpinan bisa membuat SOP baru & mengedit SOP miliknya sendiri, namun tetap 403 untuk SOP tim lain & halaman admin
        $this->actingAs($this->pimpinan)->get(route('dashboard'))->assertSee('Buat SOP Baru');
        $createResponse = $this->actingAs($this->pimpinan)->get(route('sop.create'));
        $createResponse->assertRedirect();
        $ownSop = Sop::withoutGlobalScopes()->where('user_id', $this->pimpinan->id)->latest('id')->firstOrFail();
        $this->actingAs($this->pimpinan)->get(route('sop.edit', $ownSop))->assertOk();
        $this->actingAs($this->pimpinan)->get(route('sop.trash'))->assertOk();

        // Pimpinan tetap ditolak 403 untuk mengedit SOP tim lain & halaman admin
        $this->actingAs($this->pimpinan)->get(route('sop.edit', $sopA))->assertForbidden();
        $this->actingAs($this->pimpinan)->get(route('admin.teams'))->assertForbidden();
        $this->actingAs($this->pimpinan)->get(route('settings'))->assertForbidden();

        $this->actingAs($this->pimpinan)->get(route('sop.show', $sopA))->assertDontSee('Edit SOP');

        // Admin penuh
        $this->actingAs($this->admin)->get(route('sop.edit', $sopA))->assertOk();
        $this->actingAs($this->admin)->get(route('sop.edit', $sopB))->assertOk();
        $this->actingAs($this->admin)->get(route('sop.trash'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.teams'))->assertOk();
        $this->actingAs($this->admin)->get(route('settings'))->assertOk();
    }

    public function test_dashboard_rekap_history_trash_and_index_pandangan_saya_vs_lain(): void
    {
        $this->createSopForTeam($this->teamA, $this->userTimA, 'final', 'reguler', 'SOP Eksklusif Sosial');
        $this->createSopForTeam($this->teamA, $this->coworkerTimA, 'draft', 'reguler', 'Draft Rekan Sosial');
        $this->createSopForTeam($this->teamA, $this->userTimA, 'draft', 'inovasi', 'Inovasi Eksklusif Sosial');
        $this->createSopForTeam($this->teamB, $this->userTimB, 'final', 'reguler', 'SOP Eksklusif Produksi');
        $this->createSopForTeam($this->teamB, $this->userTimB, 'draft', 'reguler', 'Draft Rahasia Produksi');
        $sopBTrash = $this->createSopForTeam($this->teamB, $this->userTimB, 'draft', 'reguler', 'Sampah Rahasia Produksi');
        $sopBTrash->delete();

        // Dashboard Pegawai A: sapaan nama depan, topbar tim + Pegawai, draft seluruh tim (termasuk rekan Siti Rahma), tidak bocor Tim B
        $dashResponse = $this->actingAs($this->userTimA)->get(route('dashboard'));
        $dashResponse->assertOk()
            ->assertSee('Budi')
            ->assertSee('Statistik Sosial · Pegawai')
            ->assertSee('SOP Tim Anda')
            ->assertSee('Draft Rekan Sosial')
            ->assertSee('Siti Rahma')
            ->assertSee('Lihat SOP tim lain')
            ->assertDontSee('SOP Eksklusif Produksi');

        // Daftar SOP pandangan=saya: ?tim=teamB diabaikan, hanya tim A
        Livewire::actingAs($this->userTimA)
            ->withQueryParams(['pandangan' => 'saya', 'tim' => (string) $this->teamB->id])
            ->test(SopIndex::class)
            ->assertSee('SOP Eksklusif Sosial')
            ->assertSee('Draft Rekan Sosial')
            ->assertDontSee('SOP Eksklusif Produksi');

        // Daftar SOP pandangan=lain: hanya final tim selain A, lencana Baca saja, tanpa draft tim B atau tim A
        Livewire::actingAs($this->userTimA)
            ->withQueryParams(['pandangan' => 'lain'])
            ->test(SopIndex::class)
            ->assertSee('SOP Eksklusif Produksi')
            ->assertSee('Baca saja')
            ->assertDontSee('Draft Rahasia Produksi')
            ->assertDontSee('SOP Eksklusif Sosial');

        // Riwayat global Pegawai A hanya ownTeam
        Livewire::actingAs($this->userTimA)
            ->test(SopHistory::class)
            ->assertSee('SOP Eksklusif Sosial')
            ->assertDontSee('SOP Eksklusif Produksi');

        // Kotak sampah Pegawai A tidak melihat sampah Tim B
        Livewire::actingAs($this->userTimA)
            ->test(SopTrash::class)
            ->assertDontSee('Sampah Rahasia Produksi');

        // Rekap Pegawai A hanya ownTeam (3 SOP tim A: 1 final reguler, 1 draft reguler, 1 draft inovasi)
        SopRekapService::clearCache();
        $rekapA = SopRekapService::ringkasan(2026, 2026, 'semua', $this->userTimA);
        $this->assertSame(3, $rekapA['total']);
        $this->assertSame(1, $rekapA['final']);
        $this->assertSame(2, $rekapA['draft']);

        $matrixA = SopRekapService::matriksTimTahun(2026, 2026, 'semua', $this->userTimA);
        $this->assertSame(3, $matrixA['grand_total']);
        $this->assertCount(2, $matrixA['rows']); // baris Tim Sosial + baris Inovasi Sosial

        // Rekap admin lengkap
        $rekapAdmin = SopRekapService::ringkasan(2026, 2026, 'semua', $this->admin);
        $this->assertSame(5, $rekapAdmin['total']);

        $this->actingAs($this->userTimA)->get(route('rekap.print'))
            ->assertOk()
            ->assertSee('Statistik Sosial')
            ->assertDontSee('Statistik Produksi')
            ->assertDontSee('SOPACAK');

        Livewire::actingAs($this->userTimA)
            ->test(RekapIndex::class)
            ->call('downloadCsv')
            ->assertFileDownloaded();
    }

    public function test_account_security_force_password_change_and_inactive_account(): void
    {
        // 1. harus_ganti_password = true mengalihkan semua rute lain ke /profile
        $this->userTimA->forceFill(['harus_ganti_password' => true])->save();

        $this->actingAs($this->userTimA)
            ->get(route('dashboard'))
            ->assertRedirect(route('profile'));

        $this->actingAs($this->userTimA)
            ->get(route('sop.index'))
            ->assertRedirect(route('profile'));

        $this->actingAs($this->userTimA)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('Demi keamanan, silakan buat kata sandi baru Anda');

        // Kata sandi baru harus >= 12 karakter dan berbeda dari lama
        Volt::actingAs($this->userTimA)
            ->test('profile.update-password-form')
            ->set('current_password', 'password')
            ->set('password', 'pendek123')
            ->set('password_confirmation', 'pendek123')
            ->call('updatePassword')
            ->assertHasErrors(['password']);

        Volt::actingAs($this->userTimA)
            ->test('profile.update-password-form')
            ->set('current_password', 'password')
            ->set('password', 'password')
            ->set('password_confirmation', 'password')
            ->call('updatePassword')
            ->assertHasErrors(['password']);

        // Berhasil ganti password -> harus_ganti_password menjadi false
        Volt::actingAs($this->userTimA)
            ->test('profile.update-password-form')
            ->set('current_password', 'password')
            ->set('password', 'KataSandiBaru2026!')
            ->set('password_confirmation', 'KataSandiBaru2026!')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertFalse($this->userTimA->fresh()->harus_ganti_password);
        $this->actingAs($this->userTimA->fresh())->get(route('dashboard'))->assertOk();

        // 2. aktif = false ditolak saat login dan memutus sesi berjalan
        $this->userTimB->forceFill(['aktif' => false])->save();

        $this->actingAs($this->userTimB)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        Volt::test('pages.auth.login')
            ->set('form.email', $this->userTimB->email)
            ->set('form.password', 'password')
            ->call('login')
            ->assertHasErrors(['form.email']);
    }

    public function test_artisan_user_import_password_and_aktif_commands(): void
    {
        $csvPath = storage_path('app/test-import-users.csv');
        if (! is_dir(dirname($csvPath))) {
            mkdir(dirname($csvPath), 0755, true);
        }

        file_put_contents($csvPath, implode("\n", [
            'nama,email,peran,tim',
            'Pegawai Baru 1,baru1@bps.go.id,tim,SOS',
            'Pimpinan Baru,pimpinan.baru@bps.go.id,pimpinan,',
            "Sudah Ada,{$this->userTimA->email},tim,SOS",
            '',
        ]));

        // Dry run tidak menulis ke DB
        $this->artisan('sop:user-import', ['file' => $csvPath])
            ->expectsOutputToContain('MODE DRY-RUN')
            ->assertExitCode(0);
        $this->assertDatabaseMissing('users', ['email' => 'baru1@bps.go.id']);

        // --jalankan membuat akun baru & melewati email yang sudah ada
        $this->artisan('sop:user-import', ['file' => $csvPath, '--jalankan' => true])
            ->expectsOutputToContain('Impor selesai: 2 akun berhasil dibuat')
            ->assertExitCode(0);

        $imported = User::where('email', 'baru1@bps.go.id')->first();
        $this->assertNotNull($imported);
        $this->assertSame('tim', $imported->role);
        $this->assertSame($this->teamA->id, (int) $imported->team_id);
        $this->assertTrue($imported->aktif);
        $this->assertTrue($imported->harus_ganti_password);

        // Kode tim tidak ada -> gagal
        $badCsvPath = storage_path('app/test-import-bad.csv');
        file_put_contents($badCsvPath, "nama,email,peran,tim\nSalah Tim,salah@bps.go.id,tim,TIDAKADA\n");
        $this->artisan('sop:user-import', ['file' => $badCsvPath, '--jalankan' => true])
            ->assertExitCode(1);

        @unlink($csvPath);
        @unlink($badCsvPath);

        // sop:user-password & sop:user-aktif
        $this->artisan('sop:user-password', ['email' => $this->userTimA->email])
            ->expectsOutputToContain('berhasil direset')
            ->assertExitCode(0);
        $this->assertTrue($this->userTimA->fresh()->harus_ganti_password);
        $this->assertFalse(Hash::check('password', $this->userTimA->fresh()->password));

        $this->artisan('sop:user-aktif', ['email' => $this->userTimA->email, 'status' => '0'])
            ->assertExitCode(0);
        $this->assertFalse($this->userTimA->fresh()->aktif);

        $this->artisan('sop:user-aktif', ['email' => $this->userTimA->email, 'status' => '1'])
            ->assertExitCode(0);
        $this->assertTrue($this->userTimA->fresh()->aktif);
    }

    public function test_unassigned_tim_user_sees_friendly_banner_and_zero_sops(): void
    {
        $this->createSopForTeam($this->teamA, $this->userTimA, 'final', 'reguler', 'SOP Sosial');

        $this->actingAs($this->userUnassigned)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Akun Anda belum dihubungkan ke tim kerja. Hubungi admin.')
            ->assertDontSee('SOP Sosial');

        $this->actingAs($this->userUnassigned)
            ->get(route('sop.index'))
            ->assertOk()
            ->assertDontSee('SOP Sosial');
    }

    public function test_login_records_terakhir_masuk_and_sop_number_counter_is_unaffected(): void
    {
        $this->assertNull($this->userTimA->terakhir_masuk);
        event(new Login('web', $this->userTimA, false));
        $this->assertNotNull($this->userTimA->fresh()->terakhir_masuk);

        $sopB = $this->createSopForTeam($this->teamB, $this->userTimB, 'final', 'reguler', 'SOP Produksi 1');
        $this->assertSame('SOP-0-01/PRD/2026', $sopB->nomor_sop);

        $this->actingAs($this->userTimA);
        $sopA1 = $this->createSopForTeam($this->teamA, $this->userTimA, 'final', 'reguler', 'SOP Sosial 1');
        $this->assertSame('SOP-0-01/SOS/2026', $sopA1->nomor_sop);
        $this->assertSame(1, (int) DB::table('sop_nomor_urut')->where('kode', 'PRD')->where('tahun', 2026)->value('terakhir'));
    }

    public function test_pegawai_with_multiple_teams_can_access_and_edit_all_assigned_teams_only(): void
    {
        $teamC = Team::create([
            'nama' => 'Tim Statistik Distribusi',
            'kode' => 'DIS',
            'jenis' => 'teknis',
            'urutan' => 3,
            'aktif' => true,
        ]);

        $multiUser = User::factory()->create([
            'name' => 'Pegawai Dua Tim',
            'role' => 'tim',
            'team_id' => $this->teamA->id,
            'aktif' => true,
        ]);
        $multiUser->syncTeams([$this->teamA->id, $this->teamB->id]);

        $sopADraft = $this->createSopForTeam($this->teamA, $this->userTimA, 'draft', 'reguler', 'Draft Sosial Multi');
        $sopBDraft = $this->createSopForTeam($this->teamB, $this->userTimB, 'draft', 'reguler', 'Draft Produksi Multi');
        $sopCFinal = $this->createSopForTeam($teamC, $this->admin, 'final', 'reguler', 'Final Distribusi Lain');
        $sopCDraft = $this->createSopForTeam($teamC, $this->admin, 'draft', 'reguler', 'Draft Distribusi Rahasia');

        // Boleh edit & lihat SOP kedua timnya (termasuk draft)
        $this->actingAs($multiUser)->get(route('sop.edit', $sopADraft))->assertOk();
        $this->actingAs($multiUser)->get(route('sop.edit', $sopBDraft))->assertOk();

        // Tim ke-3: Final baca saja (lihat 200, edit 403); Draft 404
        $this->actingAs($multiUser)->get(route('sop.show', $sopCFinal))->assertOk()->assertSee('Baca saja');
        $this->actingAs($multiUser)->get(route('sop.edit', $sopCFinal))->assertForbidden();
        $this->actingAs($multiUser)->get(route('sop.show', $sopCDraft))->assertNotFound();

        // Daftar SOP pandangan "saya" menampilkan kedua timnya, tidak menampilkan tim ke-3
        $this->actingAs($multiUser)->get(route('sop.index'))
            ->assertOk()
            ->assertSee('Draft Sosial Multi')
            ->assertSee('Draft Produksi Multi')
            ->assertDontSee('Final Distribusi Lain')
            ->assertDontSee('Draft Distribusi Rahasia');

        // Daftar SOP pandangan "lain" menampilkan Final tim ke-3, bukan timnya sendiri
        $this->actingAs($multiUser)->get(route('sop.index', ['pandangan' => 'lain']))
            ->assertOk()
            ->assertSee('Final Distribusi Lain')
            ->assertDontSee('Draft Sosial Multi');

        // Wizard: multi-tim pegawai tidak terkunci ke 1 tim, tapi tidak bisa memilih tim ke-3
        $this->actingAs($multiUser);
        Livewire::test(Wizard::class, ['sop' => $sopADraft])
            ->assertSet('isTeamLocked', false)
            ->set('team_id', $this->teamB->id)
            ->call('saveDraft')
            ->assertSet('team_id', $this->teamB->id)
            ->set('team_id', $teamC->id)
            ->assertHasErrors('team_id')
            ->assertSet('team_id', $this->teamA->id);
    }
}
