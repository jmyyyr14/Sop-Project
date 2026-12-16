<?php

namespace Tests\Feature;

use App\Livewire\Admin\ManageUsers;
use App\Livewire\Sop\SopEdit;
use App\Livewire\Sop\Wizard;
use App\Models\Sop;
use App\Models\SopActivity;
use App\Models\SopExecutor;
use App\Models\Team;
use App\Models\User;
use App\Support\TemporaryPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

class ConcurrentLockAndManageUsersTest extends TestCase
{
    use RefreshDatabase;

    private Team $team;

    private Team $otherTeam;

    private User $admin;

    private User $pimpinan;

    private User $pegawaiA;

    private User $pegawaiB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->team = Team::create([
            'nama' => 'Tim Statistik Sosial',
            'kode' => '19032',
            'jenis' => 'teknis',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $this->otherTeam = Team::create([
            'nama' => 'Tim Statistik Produksi',
            'kode' => '19033',
            'jenis' => 'teknis',
            'urutan' => 2,
            'aktif' => true,
        ]);

        $this->admin = User::factory()->create([
            'name' => 'Admin Utama',
            'role' => 'admin',
            'aktif' => true,
        ]);

        $this->pimpinan = User::factory()->create([
            'name' => 'Kepala BPS',
            'role' => 'pimpinan',
            'aktif' => true,
        ]);

        $this->pegawaiA = User::factory()->create([
            'name' => 'Pegawai Satu',
            'role' => 'tim',
            'team_id' => $this->team->id,
            'aktif' => true,
        ]);

        $this->pegawaiB = User::factory()->create([
            'name' => 'Pegawai Dua',
            'role' => 'tim',
            'team_id' => $this->team->id,
            'aktif' => true,
        ]);
    }

    private function createDraftSop(): Sop
    {
        $sop = Sop::create([
            'user_id' => $this->pegawaiA->id,
            'team_id' => $this->team->id,
            'owner_team_id' => $this->team->id,
            'kategori' => 'reguler',
            'bagian_tim_kerja' => 'Statistik Sosial',
            'nama_sop' => 'Judul Awal SOP',
            'status' => 'draft',
            'current_version' => 1,
            'lock_version' => 1,
            'tgl_pembuatan' => '2026-02-01',
            'tgl_efektif' => '2026-02-05',
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'pengesah_nama' => 'Budi Santoso, S.Si.',
            'pengesah_nip' => '198001012005011001',
            'dasar_hukum' => ['UU No. 16 Tahun 1997'],
        ]);

        $exec = SopExecutor::create([
            'sop_id' => $sop->id,
            'nama' => 'Petugas',
            'urutan' => 1,
        ]);

        $act1 = SopActivity::create([
            'sop_id' => $sop->id,
            'executor_id' => $exec->id,
            'urutan' => 1,
            'uraian' => 'Mulai',
            'shape' => 'start',
        ]);

        $act2 = SopActivity::create([
            'sop_id' => $sop->id,
            'executor_id' => $exec->id,
            'urutan' => 2,
            'uraian' => 'Selesai',
            'shape' => 'end',
        ]);

        $act1->update(['next_activity_id' => $act2->id]);

        return $sop->fresh();
    }

    public function test_optimistic_locking_rejects_stale_save_and_prevents_overwrite(): void
    {
        $sop = $this->createDraftSop();

        // Pegawai A membuka Wizard (lock_version = 1)
        $this->actingAs($this->pegawaiA);
        $wizardA = Livewire::test(Wizard::class, ['sop' => $sop])
            ->assertSet('loadedLockVersion', 1);

        // Pegawai B membuka Wizard (lock_version = 1)
        $this->actingAs($this->pegawaiB);
        $wizardB = Livewire::test(Wizard::class, ['sop' => $sop->fresh()])
            ->assertSet('loadedLockVersion', 1);

        // Pegawai A menyimpan perubahan -> lock_version naik ke 2
        $this->actingAs($this->pegawaiA);
        $wizardA
            ->set('nama_sop', 'Judul Baru dari Pegawai A')
            ->call('saveDraft')
            ->assertSet('loadedLockVersion', 2)
            ->assertSet('showLockConflictModal', false);

        $this->assertSame(2, (int) $sop->fresh()->lock_version);
        $this->assertSame('Judul Baru dari Pegawai A', $sop->fresh()->nama_sop);

        // Pegawai B mencoba menyimpan dengan loadedLockVersion = 1 -> ditolak, data A tidak tertimpa
        $this->actingAs($this->pegawaiB);
        $wizardB
            ->set('nama_sop', 'Judul Menimpa dari Pegawai B')
            ->call('saveDraft')
            ->assertSet('showLockConflictModal', true)
            ->assertSet('lockConflictEditorName', 'Pegawai Satu')
            ->assertSee('Muat Ulang Halaman');

        $this->assertSame('Judul Baru dari Pegawai A', $sop->fresh()->nama_sop);
        $this->assertSame(2, (int) $sop->fresh()->lock_version);

        // Pegawai A menyimpan lagi setelahnya tetap berhasil karena loadedLockVersion ikut naik ke 2
        $this->actingAs($this->pegawaiA);
        $wizardA
            ->set('nama_sop', 'Judul Lanjutan dari Pegawai A')
            ->call('saveDraft')
            ->assertSet('loadedLockVersion', 3)
            ->assertSet('showLockConflictModal', false);

        $this->assertSame('Judul Lanjutan dari Pegawai A', $sop->fresh()->nama_sop);
        $this->assertSame(3, (int) $sop->fresh()->lock_version);
    }

    public function test_optimistic_locking_rejects_stale_start_revision_in_sop_edit(): void
    {
        $sop = $this->createDraftSop();
        $sop->update(['status' => 'final', 'nomor_sop' => 'SOP-0-01/19032/2026']);

        $this->actingAs($this->pegawaiA);
        $editA = Livewire::test(SopEdit::class, ['sop' => $sop->fresh()])
            ->assertSet('loadedLockVersion', 1);

        $this->actingAs($this->pegawaiB);
        $editB = Livewire::test(SopEdit::class, ['sop' => $sop->fresh()])
            ->assertSet('loadedLockVersion', 1);

        // Pegawai A memulai revisi -> lock_version = 2, status = draft
        $this->actingAs($this->pegawaiA);
        $editA->call('startRevision')->assertRedirect(route('sop.edit', $sop));
        $this->assertSame('draft', $sop->fresh()->status);
        $this->assertSame(2, (int) $sop->fresh()->lock_version);

        // Pegawai B mencoba startRevision dengan loadedLockVersion = 1
        // Note: di DB status sudah draft, tapi karena komponen B masih memegang state awal,
        // pastikan jika komponen B memanggil startRevision pada model final stale, konflik tertangkap.
        DB::table('sops')->where('id', $sop->id)->update(['status' => 'final', 'lock_version' => 2]);
        $this->actingAs($this->pegawaiB);
        $editB->call('startRevision')
            ->assertSet('showLockConflictModal', true)
            ->assertSee('Muat Ulang Halaman');
    }

    public function test_active_editor_soft_lock_warning_and_ttl_takeover_and_release_on_finalize(): void
    {
        $sop = $this->createDraftSop();

        // Pegawai A membuka Wizard -> mendapat soft lock
        $this->actingAs($this->pegawaiA);
        $wizardA = Livewire::test(Wizard::class, ['sop' => $sop])
            ->assertSet('activeEditorName', null);

        $this->assertSame($this->pegawaiA->id, (int) $sop->fresh()->editing_by);
        $this->assertNotNull($sop->fresh()->editing_at);

        // Pegawai B membuka Wizard < 5 menit -> melihat banner peringatan
        $this->actingAs($this->pegawaiB);
        Livewire::test(Wizard::class, ['sop' => $sop->fresh()])
            ->assertSet('activeEditorName', 'Pegawai Satu')
            ->assertSee('SOP ini sedang dibuka oleh')
            ->assertSee('Pegawai Satu');

        // Simulasikan editing_at lewat dari 5 menit -> Pegawai B bisa mengambil lock tanpa peringatan
        DB::table('sops')
            ->where('id', $sop->id)
            ->update(['editing_at' => now()->subMinutes(6)]);

        $this->actingAs($this->pegawaiB);
        Livewire::test(Wizard::class, ['sop' => $sop->fresh()])
            ->assertSet('activeEditorName', null);

        $this->assertSame($this->pegawaiB->id, (int) $sop->fresh()->editing_by);

        // Heartbeat memperbarui editing_at untuk pemegang lock aktif
        DB::table('sops')
            ->where('id', $sop->id)
            ->update(['editing_by' => $this->pegawaiA->id, 'editing_at' => now()->subMinutes(3)]);

        $this->actingAs($this->pegawaiA);
        $wizardA->call('refreshEditingLock')
            ->assertSet('activeEditorName', null);
        $this->assertTrue($sop->fresh()->editing_at->gt(now()->subMinute()));

        // Finalisasi mengosongkan editing_by & editing_at
        $wizardA->call('finalize')
            ->assertRedirect(route('sop.show', $sop));

        $freshAfterFinalize = $sop->fresh();
        $this->assertSame('final', $freshAfterFinalize->status);
        $this->assertNull($freshAfterFinalize->editing_by);
        $this->assertNull($freshAfterFinalize->editing_at);
    }

    public function test_kelola_akun_is_forbidden_for_pegawai_and_pimpinan(): void
    {
        $this->actingAs($this->pegawaiA)
            ->get(route('admin.users'))
            ->assertForbidden();

        $this->actingAs($this->pimpinan)
            ->get(route('admin.users'))
            ->assertForbidden();

        $this->actingAs($this->pegawaiA);
        Livewire::test(ManageUsers::class)->assertForbidden();

        $this->actingAs($this->pimpinan);
        Livewire::test(ManageUsers::class)->assertForbidden();
    }

    public function test_admin_can_create_edit_reset_password_and_toggle_active_accounts(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Kelola Akun');

        $this->actingAs($this->admin);

        // 1. Tambah akun Pegawai dengan 2 tim sekaligus
        $component = Livewire::test(ManageUsers::class)
            ->call('openCreateModal')
            ->set('createName', 'Pegawai Baru')
            ->set('createEmail', 'pegawaibaru@bps.go.id')
            ->set('createRole', 'tim')
            ->set('createTeamIds', [$this->team->id, $this->otherTeam->id])
            ->call('createUser')
            ->assertHasNoErrors()
            ->assertSet('showPasswordResultModal', true);

        $createdPassword = $component->get('generatedPassword');
        $this->assertSame(14, strlen($createdPassword));

        $newUser = User::where('email', 'pegawaibaru@bps.go.id')->firstOrFail();
        $this->assertSame('tim', $newUser->role);
        $this->assertSame($this->team->id, $newUser->team_id);
        $this->assertEqualsCanonicalizing([$this->team->id, $this->otherTeam->id], $newUser->teamIds());
        $this->assertTrue($newUser->aktif);
        $this->assertTrue($newUser->harus_ganti_password);
        $this->assertTrue(Hash::check($createdPassword, $newUser->password));

        // 2. Ubah akun menjadi pimpinan -> team_id otomatis null
        $component
            ->call('closePasswordResultModal')
            ->assertSet('generatedPassword', '')
            ->call('openEditModal', $newUser->id)
            ->set('editName', 'Pimpinan Baru')
            ->set('editRole', 'pimpinan')
            ->call('updateUser')
            ->assertHasNoErrors();

        $newUser->refresh();
        $this->assertSame('Pimpinan Baru', $newUser->name);
        $this->assertSame('pimpinan', $newUser->role);
        $this->assertNull($newUser->team_id);

        // 3. Reset kata sandi -> password baru 14 karakter & harus_ganti_password = true
        $newUser->forceFill(['harus_ganti_password' => false])->save();
        $component
            ->call('openResetPasswordModal', $newUser->id)
            ->call('confirmResetPassword')
            ->assertSet('showPasswordResultModal', true);

        $resetPassword = $component->get('generatedPassword');
        $this->assertSame(14, strlen($resetPassword));
        $newUser->refresh();
        $this->assertTrue($newUser->harus_ganti_password);
        $this->assertTrue(Hash::check($resetPassword, $newUser->password));

        // 4. Nonaktifkan dan aktifkan kembali akun lain
        $component
            ->call('closePasswordResultModal')
            ->call('openToggleActiveModal', $newUser->id)
            ->call('confirmToggleActive');
        $this->assertFalse($newUser->fresh()->aktif);

        $component
            ->call('openToggleActiveModal', $newUser->id)
            ->call('confirmToggleActive');
        $this->assertTrue($newUser->fresh()->aktif);
    }

    public function test_admin_guardrails_prevent_self_deactivation_and_removing_last_active_admin(): void
    {
        $this->actingAs($this->admin);

        // 1. Admin tidak boleh menonaktifkan dirinya sendiri
        Livewire::test(ManageUsers::class)
            ->call('openToggleActiveModal', $this->admin->id)
            ->call('confirmToggleActive');

        $this->assertTrue($this->admin->fresh()->aktif);

        // 2. Admin tunggal tidak boleh menurunkan perannya sendiri menjadi non-admin
        Livewire::test(ManageUsers::class)
            ->call('openEditModal', $this->admin->id)
            ->set('editRole', 'tim')
            ->set('editTeamIds', [$this->team->id])
            ->call('updateUser')
            ->assertHasErrors('editRole');

        $this->assertSame('admin', $this->admin->fresh()->role);

        // 3. Jika ada admin aktif kedua, admin pertama boleh menonaktifkan admin kedua
        $secondAdmin = User::factory()->create([
            'name' => 'Admin Kedua',
            'role' => 'admin',
            'aktif' => true,
        ]);

        Livewire::test(ManageUsers::class)
            ->call('openToggleActiveModal', $secondAdmin->id)
            ->call('confirmToggleActive');

        $this->assertFalse($secondAdmin->fresh()->aktif);

        // Admin kedua sudah nonaktif, jadi admin pertama tetap satu-satunya admin aktif -> tetap tidak boleh diturunkan
        Livewire::test(ManageUsers::class)
            ->call('openEditModal', $this->admin->id)
            ->set('editRole', 'pimpinan')
            ->call('updateUser')
            ->assertHasErrors('editRole');

        $this->assertSame('admin', $this->admin->fresh()->role);
    }

    public function test_temporary_password_generator_excludes_unsafe_and_ambiguous_characters(): void
    {
        for ($i = 0; $i < 25; $i++) {
            $pw = TemporaryPassword::generate(14);
            $this->assertSame(14, strlen($pw));
            $this->assertMatchesRegularExpression('/^[A-HJ-NP-Za-km-z2-9@#%+\-=]+$/', $pw);
            $this->assertDoesNotMatchRegularExpression('/["\'`*_\~<>&\\\\\s0O1lI]/', $pw);
        }
    }

    public function test_reset_password_end_to_end_login_with_trimmed_email_and_redirects_to_profile(): void
    {
        $this->actingAs($this->admin);

        $component = Livewire::test(ManageUsers::class)
            ->call('openResetPasswordModal', $this->pegawaiA->id)
            ->call('confirmResetPassword')
            ->assertSet('showPasswordResultModal', true);

        $tempPassword = $component->get('generatedPassword');
        $this->assertSame(14, strlen($tempPassword));

        // Logout admin, lalu pegawai mencoba login pakai password hasil reset (dengan spasi & huruf besar di email)
        $this->post('/logout');
        $this->assertGuest();

        Volt::test('pages.auth.login')
            ->set('form.email', '  '.strtoupper($this->pegawaiA->email).'  ')
            ->set('form.password', $tempPassword)
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($this->pegawaiA);

        // Karena harus_ganti_password = true, akses dashboard dialihkan ke /profile
        $this->get(route('dashboard'))
            ->assertRedirect(route('profile'));
    }

    public function test_login_shows_specific_error_for_unregistered_email_vs_wrong_password(): void
    {
        // 1. Email tidak terdaftar -> error di form.email
        Volt::test('pages.auth.login')
            ->set('form.email', 'tidakada@bps.go.id')
            ->set('form.password', 'sembarang123')
            ->call('login')
            ->assertHasErrors(['form.email'])
            ->assertHasNoErrors(['form.password'])
            ->assertSee('Email tidak terdaftar');

        // 2. Email terdaftar tapi kata sandi salah -> error di form.password
        Volt::test('pages.auth.login')
            ->set('form.email', $this->pegawaiA->email)
            ->set('form.password', 'password-yang-salah')
            ->call('login')
            ->assertHasErrors(['form.password'])
            ->assertHasNoErrors(['form.email'])
            ->assertSee('Kata sandi salah');
    }

    public function test_admin_can_delete_inactive_user_without_sops_only(): void
    {
        $this->actingAs($this->admin);

        // 1. Akun aktif tidak boleh langsung dihapus
        Livewire::test(ManageUsers::class)
            ->call('openDeleteModal', $this->pegawaiB->id)
            ->call('confirmDeleteUser');
        $this->assertDatabaseHas('users', ['id' => $this->pegawaiB->id]);

        // 2. Akun nonaktif tanpa SOP/riwayat boleh dihapus permanen
        $this->pegawaiB->forceFill(['aktif' => false])->save();
        Livewire::test(ManageUsers::class)
            ->call('openDeleteModal', $this->pegawaiB->id)
            ->call('confirmDeleteUser')
            ->assertSet('showDeleteModal', false);
        $this->assertDatabaseMissing('users', ['id' => $this->pegawaiB->id]);

        // 3. Akun nonaktif yang sudah memiliki SOP tidak boleh dihapus (arsip SOP terjaga)
        $sop = $this->createDraftSop();
        $this->pegawaiA->forceFill(['aktif' => false])->save();
        Livewire::test(ManageUsers::class)
            ->call('openDeleteModal', $this->pegawaiA->id)
            ->call('confirmDeleteUser');

        $this->assertDatabaseHas('users', ['id' => $this->pegawaiA->id]);
        $this->assertDatabaseHas('sops', ['id' => $sop->id]);
    }

    public function test_same_account_on_two_sessions_shows_warning_and_blocks_overwrite_on_same_sop(): void
    {
        $sop = $this->createDraftSop();
        $session1 = str_repeat('a', 40);
        $session2 = str_repeat('b', 40);

        // Sesi/perangkat 1 membuka Wizard dengan akun pegawaiA
        $this->actingAs($this->pegawaiA);
        session()->setId($session1);
        $wizardSesi1 = Livewire::test(Wizard::class, ['sop' => $sop])
            ->assertSet('activeEditorName', null)
            ->assertSet('editorSessionId', $session1);

        $this->assertSame($session1, $sop->fresh()->editing_session_id);

        // Sesi/perangkat 1 reload halaman yang sama -> tidak boleh ada peringatan palsu
        session()->setId($session1);
        Livewire::test(Wizard::class, ['sop' => $sop->fresh()])
            ->assertSet('activeEditorName', null);

        // Sesi/perangkat 2 membuka SOP yang sama dengan akun pegawaiA -> banner kuning muncul
        session()->setId($session2);
        $wizardSesi2 = Livewire::test(Wizard::class, ['sop' => $sop->fresh()])
            ->assertSet('activeEditorName', 'perangkat/sesi lain (Pegawai Satu)')
            ->assertSee('SOP ini sedang dibuka oleh')
            ->assertSee('perangkat/sesi lain (Pegawai Satu)');

        // Lock di DB tetap dipegang sesi 1
        $this->assertSame($session1, $sop->fresh()->editing_session_id);

        // Sesi 1 menyimpan perubahan -> berhasil, lock_version naik ke 2
        session()->setId($session1);
        $wizardSesi1
            ->set('nama_sop', 'Judul Disimpan Sesi 1')
            ->call('saveDraft')
            ->assertSet('loadedLockVersion', 2)
            ->assertSet('showLockConflictModal', false);

        // Sesi 2 mencoba menyimpan -> diblokir oleh optimistic locking, data sesi 1 aman
        session()->setId($session2);
        $wizardSesi2
            ->set('nama_sop', 'Judul Menimpa dari Sesi 2')
            ->call('saveDraft')
            ->assertSet('showLockConflictModal', true)
            ->assertSet('lockConflictEditorName', 'perangkat/sesi lain (Pegawai Satu)')
            ->assertSee('Muat Ulang Halaman');

        $this->assertSame('Judul Disimpan Sesi 1', $sop->fresh()->nama_sop);
        $this->assertSame(2, (int) $sop->fresh()->lock_version);

        // Setelah editing_at lewat 5 menit, Sesi 2 dapat mengambil alih lock tanpa peringatan
        DB::table('sops')
            ->where('id', $sop->id)
            ->update(['editing_at' => now()->subMinutes(6)]);

        session()->setId($session2);
        Livewire::test(Wizard::class, ['sop' => $sop->fresh()])
            ->assertSet('activeEditorName', null);

        $this->assertSame($session2, $sop->fresh()->editing_session_id);
    }

    public function test_same_account_on_two_sessions_editing_different_sops_has_no_conflict(): void
    {
        $sop1 = $this->createDraftSop();
        $sop2 = $this->createDraftSop();
        $session1 = str_repeat('c', 40);
        $session2 = str_repeat('d', 40);

        $this->actingAs($this->pegawaiA);

        session()->setId($session1);
        $wizard1 = Livewire::test(Wizard::class, ['sop' => $sop1])
            ->assertSet('activeEditorName', null);

        session()->setId($session2);
        $wizard2 = Livewire::test(Wizard::class, ['sop' => $sop2])
            ->assertSet('activeEditorName', null);

        session()->setId($session1);
        $wizard1
            ->set('nama_sop', 'Update SOP Satu')
            ->call('saveDraft')
            ->assertSet('showLockConflictModal', false);

        session()->setId($session2);
        $wizard2
            ->set('nama_sop', 'Update SOP Dua')
            ->call('saveDraft')
            ->assertSet('showLockConflictModal', false);

        $this->assertSame('Update SOP Satu', $sop1->fresh()->nama_sop);
        $this->assertSame('Update SOP Dua', $sop2->fresh()->nama_sop);
    }
}
