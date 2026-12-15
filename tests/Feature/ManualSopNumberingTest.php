<?php

namespace Tests\Feature;

use App\Livewire\Sop\SopShow;
use App\Livewire\Sop\Wizard;
use App\Models\Sop;
use App\Models\SopActivity;
use App\Models\SopExecutor;
use App\Models\Team;
use App\Models\User;
use App\Services\SopRevisionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class ManualSopNumberingTest extends TestCase
{
    use RefreshDatabase;

    private Team $team;

    private User $admin;

    private User $pegawai;

    private User $pimpinan;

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

        $this->admin = User::factory()->create([
            'name' => 'Admin SOP',
            'role' => 'admin',
            'aktif' => true,
        ]);

        $this->pegawai = User::factory()->create([
            'name' => 'Pegawai Sosial',
            'role' => 'tim',
            'team_id' => $this->team->id,
            'aktif' => true,
        ]);

        $this->pimpinan = User::factory()->create([
            'name' => 'Kepala BPS',
            'role' => 'pimpinan',
            'aktif' => true,
        ]);
    }

    private function createValidDraft(?User $creator = null, string $nama = 'SOP Uji Manual'): Sop
    {
        $owner = $creator ?? $this->pegawai;

        $sop = Sop::create([
            'user_id' => $owner->id,
            'team_id' => $this->team->id,
            'owner_team_id' => $this->team->id,
            'kategori' => 'reguler',
            'bagian_tim_kerja' => 'Statistik Sosial',
            'nama_sop' => $nama,
            'status' => 'draft',
            'current_version' => 1,
            'lock_version' => 1,
            'tgl_pembuatan' => '2026-03-15',
            'tgl_efektif' => '2026-03-20',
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

    public function test_manual_nomor_urut_stays_unlocked_in_draft_and_syncs_auto_counter_on_finalize(): void
    {
        $sopManual = $this->createValidDraft($this->pegawai, 'SOP Manual Nomor 5');

        $this->actingAs($this->pegawai);

        // Isi nomor urut manual = 5 dan simpan draft -> masih bisa diubah selama draft
        $wizard = Livewire::test(Wizard::class, ['sop' => $sopManual])
            ->call('selectModeNomorUrut', 'manual')
            ->set('nomor_urut', 5)
            ->call('saveDraft')
            ->assertHasNoErrors();

        $this->assertSame(5, (int) $sopManual->fresh()->nomor_urut);
        $this->assertFalse($wizard->get('isNumberLocked'));

        // Ubah nomor urut manual di draft dari 5 ke 15 sebelum finalisasi
        $wizard
            ->set('nomor_urut', 15)
            ->call('saveDraft')
            ->assertHasNoErrors()
            ->call('finalize')
            ->assertRedirect(route('sop.show', $sopManual));

        $sopManual->refresh();
        $this->assertSame('final', $sopManual->status);
        $this->assertSame(15, (int) $sopManual->nomor_urut);
        $this->assertSame('SOP-0-15/19032/2026', $sopManual->nomor_sop);

        // SOP berikutnya dengan mode otomatis harus mendapat 16 (tidak bentrok dengan 15)
        $sopAuto = $this->createValidDraft($this->pegawai, 'SOP Otomatis Setelah 15');
        Livewire::test(Wizard::class, ['sop' => $sopAuto])
            ->call('finalize')
            ->assertRedirect(route('sop.show', $sopAuto));

        $sopAuto->refresh();
        $this->assertSame(16, (int) $sopAuto->nomor_urut);
        $this->assertSame('SOP-0-16/19032/2026', $sopAuto->nomor_sop);

        // SOP lama yang nomor arsipnya lebih kecil (mis. 03) tetap bisa diisi manual di celah kosong
        $sopGap = $this->createValidDraft($this->pegawai, 'SOP Lama Nomor 3');
        Livewire::test(Wizard::class, ['sop' => $sopGap])
            ->call('selectModeNomorUrut', 'manual')
            ->set('nomor_urut', 3)
            ->call('finalize')
            ->assertRedirect(route('sop.show', $sopGap));

        $this->assertSame('SOP-0-03/19032/2026', $sopGap->fresh()->nomor_sop);

        // Counter tetap >= 16 (tidak mundur ke 3)
        $counter = DB::table('sop_nomor_urut')
            ->where('tahun', 2026)
            ->where('kode', '19032')
            ->first();
        $this->assertGreaterThanOrEqual(16, (int) $counter->terakhir);
    }

    public function test_duplicate_manual_nomor_urut_is_rejected_including_trashed_sops(): void
    {
        $sopAktif = $this->createValidDraft($this->pegawai, 'SOP Aktif Nomor 7');
        $this->actingAs($this->pegawai);
        Livewire::test(Wizard::class, ['sop' => $sopAktif])
            ->call('selectModeNomorUrut', 'manual')
            ->set('nomor_urut', 7)
            ->call('finalize');

        $sopSampah = $this->createValidDraft($this->pegawai, 'SOP Di Sampah Nomor 8');
        Livewire::test(Wizard::class, ['sop' => $sopSampah])
            ->call('selectModeNomorUrut', 'manual')
            ->set('nomor_urut', 8)
            ->call('saveDraft');
        $sopSampah->delete();

        $sopBaru = $this->createValidDraft($this->pegawai, 'SOP Baru Uji Duplikat');

        // Bentrok dengan SOP aktif (07)
        Livewire::test(Wizard::class, ['sop' => $sopBaru])
            ->call('selectModeNomorUrut', 'manual')
            ->set('nomor_urut', 7)
            ->assertHasErrors('nomor_urut')
            ->call('saveDraft')
            ->assertHasErrors('nomor_urut');

        $this->assertNull($sopBaru->fresh()->nomor_urut);

        // Bentrok dengan SOP di Kotak Sampah (08)
        Livewire::test(Wizard::class, ['sop' => $sopBaru])
            ->call('selectModeNomorUrut', 'manual')
            ->set('nomor_urut', 8)
            ->assertHasErrors('nomor_urut')
            ->call('saveDraft')
            ->assertHasErrors('nomor_urut');

        $this->assertNull($sopBaru->fresh()->nomor_urut);
    }

    public function test_switching_manual_back_to_otomatis_clears_nomor_urut(): void
    {
        $sop = $this->createValidDraft($this->pegawai, 'SOP Switch Mode');
        $this->actingAs($this->pegawai);

        Livewire::test(Wizard::class, ['sop' => $sop])
            ->call('selectModeNomorUrut', 'manual')
            ->set('nomor_urut', 12)
            ->call('saveDraft')
            ->call('selectModeNomorUrut', 'otomatis')
            ->assertSet('nomor_urut', null)
            ->call('saveDraft')
            ->call('finalize')
            ->assertRedirect(route('sop.show', $sop));

        $sop->refresh();
        $this->assertSame('final', $sop->status);
        $this->assertSame(1, (int) $sop->nomor_urut);
        $this->assertSame('SOP-0-01/19032/2026', $sop->nomor_sop);
    }

    public function test_only_admin_can_correct_final_sop_number_and_updates_snapshot(): void
    {
        $sop = $this->createValidDraft($this->pegawai, 'SOP Final Untuk Koreksi');
        $this->actingAs($this->pegawai);
        Livewire::test(Wizard::class, ['sop' => $sop])
            ->call('finalize');

        $sop->refresh();
        $this->assertSame('SOP-0-01/19032/2026', $sop->nomor_sop);

        // Pegawai & Pimpinan dilarang (403)
        $this->actingAs($this->pegawai);
        Livewire::test(SopShow::class, ['sop' => $sop])
            ->call('openCorrectNumberModal')
            ->assertForbidden();

        $this->actingAs($this->pimpinan);
        Livewire::test(SopShow::class, ['sop' => $sop])
            ->call('openCorrectNumberModal')
            ->assertForbidden();

        // Buat SOP lain nomor 9 agar test bentrok koreksi juga teruji
        $sopLain = $this->createValidDraft($this->admin, 'SOP Lain Nomor 9');
        $this->actingAs($this->admin);
        Livewire::test(Wizard::class, ['sop' => $sopLain])
            ->call('selectModeNomorUrut', 'manual')
            ->set('nomor_urut', 9)
            ->call('finalize');

        // Admin mencoba koreksi ke nomor 9 (bentrok) -> ditolak
        Livewire::test(SopShow::class, ['sop' => $sop->fresh()])
            ->call('openCorrectNumberModal')
            ->set('correctNomorUrut', 9)
            ->set('correctNomorTahun', 2026)
            ->call('saveCorrectNumber')
            ->assertHasErrors('correctNomorUrut');

        $this->assertSame('SOP-0-01/19032/2026', $sop->fresh()->nomor_sop);

        // Admin koreksi ke nomor 14 -> berhasil dan snapshot ikut diperbarui
        Livewire::test(SopShow::class, ['sop' => $sop->fresh()])
            ->call('openCorrectNumberModal')
            ->set('correctNomorUrut', 14)
            ->set('correctNomorTahun', 2026)
            ->call('saveCorrectNumber')
            ->assertHasNoErrors()
            ->assertSet('showCorrectNumberModal', false);

        $sop->refresh();
        $this->assertSame(14, (int) $sop->nomor_urut);
        $this->assertSame('SOP-0-14/19032/2026', $sop->nomor_sop);

        $latestRev = $sop->revisions()->where('version', 1)->latest('id')->first();
        $this->assertNotNull($latestRev);
        $this->assertSame('SOP-0-14/19032/2026', $latestRev->snapshot['sop']['nomor_sop'] ?? null);

        // Pastikan SopRevisionService::hydrateFromSnapshot tidak rusak
        $hydrated = SopRevisionService::hydrateFromSnapshot($latestRev->snapshot, $sop);
        $this->assertSame('SOP-0-14/19032/2026', $hydrated->nomor_sop);
    }
}
