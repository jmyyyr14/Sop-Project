<?php

namespace Tests\Feature;

use App\Livewire\Sop\Wizard;
use App\Models\Sop;
use App\Models\SopActivity;
use App\Models\SopExecutor;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SopWizardStep4Test extends TestCase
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

        $team = Team::firstOrCreate([
            'nama' => 'Tim Subbagian Umum',
        ], [
            'jenis' => 'non_teknis',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $this->sop = Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $team->id,
            'kategori' => 'reguler',
            'bagian_tim_kerja' => 'Tim Subbagian Umum',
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
            'peralatan' => ['Komputer', 'Koneksi Internet'],
            'peringatan' => ['Pengajuan minimal 3 hari sebelumnya'],
            'pencatatan_pendataan' => ['Buku registrasi cuti'],
        ]);
    }

    public function test_cannot_navigate_to_step_4_if_executors_and_activities_empty(): void
    {
        Livewire::actingAs($this->user)
            ->test(Wizard::class, ['sop' => $this->sop])
            ->set('step', 1)
            ->call('goToStep', 4)
            ->assertSet('step', 1) // Blocked from step 4
            ->assertHasErrors();
    }

    public function test_can_navigate_to_step_4_when_steps_1_to_3_are_valid(): void
    {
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
            'keterangan' => '-',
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
            'keterangan' => '-',
        ]);

        Livewire::actingAs($this->user)
            ->test(Wizard::class, ['sop' => $this->sop])
            ->set('step', 3)
            ->call('nextStep')
            ->assertSet('step', 4)
            ->assertSee('Ringkasan Kelengkapan Dokumen SOP')
            ->assertSee('Lengkap & Siap Difinalkan')
            ->assertSee('Simpan & Selesai');
    }

    public function test_finalize_marks_sop_as_final_records_revision_and_redirects(): void
    {
        $exec1 = SopExecutor::create([
            'sop_id' => $this->sop->id,
            'nama' => 'Pegawai Pemohon',
            'urutan' => 1,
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
            'keterangan' => '-',
        ]);

        SopActivity::create([
            'sop_id' => $this->sop->id,
            'executor_id' => $exec1->id,
            'urutan' => 2,
            'uraian' => 'Selesai proses',
            'shape' => 'end',
            'input' => 'Form terisi',
            'waktu' => '10 menit',
            'output' => 'Selesai',
            'keterangan' => '-',
        ]);

        Livewire::actingAs($this->user)
            ->test(Wizard::class, ['sop' => $this->sop])
            ->set('step', 4)
            ->call('finalize')
            ->assertRedirect(route('sop.show', $this->sop));

        $this->sop->refresh();
        $this->assertEquals('final', $this->sop->status);

        // Verify revision was logged with "SOP difinalkan"
        $revision = $this->sop->revisions()->where('catatan', 'SOP difinalkan')->first();
        $this->assertNotNull($revision);
        $this->assertEquals($this->sop->current_version, $revision->version);
        $this->assertEquals($this->user->id, $revision->user_id);
        $this->assertIsArray($revision->snapshot);
        $this->assertArrayHasKey('executors', $revision->snapshot);
        $this->assertArrayHasKey('activities', $revision->snapshot);
    }

    public function test_save_as_draft_and_exit_keeps_draft_status_releases_lock_and_redirects(): void
    {
        Livewire::actingAs($this->user)
            ->test(Wizard::class, ['sop' => $this->sop])
            ->set('step', 4)
            ->assertSee('Simpan sebagai Draft')
            ->set('nama_sop', 'SOP Disimpan Sebagai Draft')
            ->call('saveAsDraftAndExit')
            ->assertRedirect(route('sop.index'));

        $this->sop->refresh();
        $this->assertSame('draft', $this->sop->status);
        $this->assertSame('SOP Disimpan Sebagai Draft', $this->sop->nama_sop);
        $this->assertNull($this->sop->editing_by);
        $this->assertNull($this->sop->editing_at);
    }
}
