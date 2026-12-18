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

class WizardDecisionBranchUxTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Team $team;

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

        $this->user = User::factory()->create([
            'name' => 'Pegawai Uji',
            'role' => 'tim',
            'team_id' => $this->team->id,
            'aktif' => true,
        ]);
    }

    private function createDraftSopWithActivities(array $shapes = ['start', 'process', 'decision']): Sop
    {
        $sop = Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->team->id,
            'owner_team_id' => $this->team->id,
            'kategori' => 'reguler',
            'bagian_tim_kerja' => 'Statistik Sosial',
            'nama_sop' => 'SOP Uji Percabangan',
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

        foreach ($shapes as $index => $shape) {
            SopActivity::create([
                'sop_id' => $sop->id,
                'executor_id' => $exec->id,
                'urutan' => $index + 1,
                'uraian' => 'Aktivitas '.($index + 1),
                'shape' => $shape,
            ]);
        }

        return $sop->fresh();
    }

    public function test_add_activity_after_decision_auto_links_empty_yes_branch(): void
    {
        $sop = $this->createDraftSopWithActivities(['start', 'process', 'decision']);
        $this->actingAs($this->user);

        $component = Livewire::test(Wizard::class, ['sop' => $sop])
            ->set('step', 3)
            ->call('addActivity');

        $activities = $component->get('activities');
        $this->assertCount(4, $activities);
        $this->assertSame('process', $activities[3]['shape']);
        $this->assertSame($activities[3]['temp_id'], $activities[2]['yes_activity_id']);
        $this->assertSame(3, $component->get('openCardIndex'));
    }

    public function test_add_activity_and_link_branch_creates_process_links_and_persists(): void
    {
        $sop = $this->createDraftSopWithActivities(['start', 'process', 'decision']);
        $this->actingAs($this->user);

        $component = Livewire::test(Wizard::class, ['sop' => $sop])
            ->set('step', 3)
            ->call('addActivityAndLinkBranch', 2, 'yes');

        $activities = $component->get('activities');
        $this->assertCount(4, $activities);
        $this->assertSame('process', $activities[3]['shape']);
        $this->assertSame($activities[3]['temp_id'], $activities[2]['yes_activity_id']);
        $this->assertSame(3, $component->get('openCardIndex'));

        // Isi uraian aktivitas baru & sambungkan cabang TIDAK ke aktivitas ke-2 agar lolos validasi saveActivities
        $activities[3]['uraian'] = 'Lanjutkan proses utama';
        $activities[2]['no_activity_id'] = (string) $activities[1]['id'];

        $component
            ->set('activities', $activities)
            ->call('saveActivities')
            ->assertHasNoErrors();

        $savedDecision = SopActivity::where('sop_id', $sop->id)->where('urutan', 3)->firstOrFail();
        $savedFourth = SopActivity::where('sop_id', $sop->id)->where('urutan', 4)->firstOrFail();

        $this->assertSame($savedFourth->id, $savedDecision->yes_activity_id);
        $this->assertSame('Lanjutkan proses utama', $savedFourth->uraian);

        // Uji juga cabang TIDAK lewat tombol pintas
        $component->call('addActivityAndLinkBranch', 2, 'no');
        $afterNo = $component->get('activities');
        $this->assertCount(5, $afterNo);
        $this->assertSame('process', $afterNo[3]['shape']);
        $this->assertSame($afterNo[3]['temp_id'], $afterNo[2]['no_activity_id']);
        $this->assertSame(3, $component->get('openCardIndex'));
    }

    public function test_changing_shape_to_decision_auto_fills_yes_branch_with_next_activity(): void
    {
        $sop = $this->createDraftSopWithActivities(['start', 'process', 'process', 'end']);
        $this->actingAs($this->user);

        $component = Livewire::test(Wizard::class, ['sop' => $sop])
            ->set('step', 3)
            ->set('activities.2.shape', 'decision');

        $activities = $component->get('activities');
        $nextId = (string) ($activities[3]['id'] ?? $activities[3]['temp_id']);

        $this->assertSame($nextId, (string) $activities[2]['yes_activity_id']);

        // Jika cabang TIDAK sudah mengarah ke aktivitas berikutnya, ubah ke decision tidak menimpa yes_activity_id dengan nilai yang sama
        $sop2 = $this->createDraftSopWithActivities(['start', 'process', 'process', 'end']);
        $component2 = Livewire::test(Wizard::class, ['sop' => $sop2])
            ->set('step', 3);
        $acts2 = $component2->get('activities');
        $nextId2 = (string) ($acts2[3]['id'] ?? $acts2[3]['temp_id']);

        $component2
            ->set('activities.2.no_activity_id', $nextId2)
            ->set('activities.2.shape', 'decision');

        $this->assertNull($component2->get('activities.2.yes_activity_id'));
    }

    public function test_step_2_and_step_3_render_preview_zoom_controls_and_fullscreen_modal(): void
    {
        $sop = $this->createDraftSopWithActivities(['start', 'process', 'end']);
        $this->actingAs($this->user);

        foreach ([2, 3] as $step) {
            Livewire::test(Wizard::class, ['sop' => $sop])
                ->set('step', $step)
                ->assertSee('Perkecil skala')
                ->assertSee('Perbesar skala')
                ->assertSee('Perbesar')
                ->assertSee('Pratinjau Tabel SOP Penuh');
        }
    }

    public function test_autosave_preserves_open_empty_list_items_in_form_state(): void
    {
        $sop = $this->createDraftSopWithActivities(['start', 'process', 'end']);
        $this->actingAs($this->user);

        $component = Livewire::test(Wizard::class, ['sop' => $sop])
            ->set('step', 1)
            ->call('addListItem', 'kualifikasi_pelaksana')
            ->set('nama_sop', 'Judul Baru Saat Mengisi Daftar')
            ->call('autosave');

        $this->assertSame([''], $component->get('kualifikasi_pelaksana'));
        $this->assertSame([], $sop->fresh()->kualifikasi_pelaksana);
        $this->assertSame('Judul Baru Saat Mengisi Daftar', $sop->fresh()->nama_sop);
    }
}
