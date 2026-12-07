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

class SopWizardActivityTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create([
            'role' => 'admin',
        ]);
    }

    private function createValidSopWithExecutors(): Sop
    {
        $team = Team::firstOrCreate([
            'nama' => 'Tim Kerja Statistik Sosial',
        ], [
            'jenis' => 'teknis',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $sop = Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $team->id,
            'kategori' => 'reguler',
            'status' => 'draft',
            'current_version' => 1,
            'bagian_tim_kerja' => 'Tim Kerja Statistik Sosial',
            'nomor_sop' => 'SOP-001/1905/2026',
            'nama_sop' => 'Pengajuan Cuti Pegawai',
            'tgl_pembuatan' => '2026-01-15',
            'tgl_revisi' => '2026-01-16',
            'tgl_efektif' => '2026-01-20',
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'pengesah_nama' => 'Budi Santoso, M.Si.',
            'pengesah_nip' => '19800101 200501 1 001',
            'dasar_hukum' => ['UU No. 5 Tahun 2014 tentang ASN'],
            'kualifikasi_pelaksana' => ['PNS BPS'],
            'keterkaitan' => ['SOP Penilaian Kinerja'],
            'peralatan' => ['Komputer dan koneksi internet'],
            'peringatan' => ['Pengajuan cuti tanpa izin dianggap mangkir'],
            'pencatatan_pendataan' => ['Buku Register Cuti'],
        ]);

        SopExecutor::create(['sop_id' => $sop->id, 'nama' => 'Pegawai', 'urutan' => 1]);
        SopExecutor::create(['sop_id' => $sop->id, 'nama' => 'Staf Kepegawaian', 'urutan' => 2]);
        SopExecutor::create(['sop_id' => $sop->id, 'nama' => 'Kasubbag Umum', 'urutan' => 3]);
        SopExecutor::create(['sop_id' => $sop->id, 'nama' => 'Kepala BPS', 'urutan' => 4]);

        return $sop;
    }

    public function test_navigating_from_step_2_to_step_3(): void
    {
        $sop = $this->createValidSopWithExecutors();

        Livewire::actingAs($this->user)
            ->withQueryParams(['step' => 2])
            ->test(Wizard::class, ['sop' => $sop])
            ->assertSet('step', 2)
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('step', 3)
            ->assertDispatched('preview-updated');
    }

    public function test_query_string_step_initializes_step_3(): void
    {
        $sop = $this->createValidSopWithExecutors();

        Livewire::actingAs($this->user)
            ->withQueryParams(['step' => 3])
            ->test(Wizard::class, ['sop' => $sop])
            ->assertSet('step', 3)
            ->assertSee('Aktivitas')
            ->assertSee('Flowchart SOP');
    }

    public function test_previous_step_moves_from_step_3_to_step_2(): void
    {
        $sop = $this->createValidSopWithExecutors();

        Livewire::actingAs($this->user)
            ->withQueryParams(['step' => 3])
            ->test(Wizard::class, ['sop' => $sop])
            ->assertSet('step', 3)
            ->call('previousStep')
            ->assertSet('step', 2)
            ->assertDispatched('preview-updated');
    }

    public function test_add_activity_appends_card_and_sets_open_card_index(): void
    {
        $sop = $this->createValidSopWithExecutors();

        $test = Livewire::actingAs($this->user)
            ->withQueryParams(['step' => 3])
            ->test(Wizard::class, ['sop' => $sop]);

        $initialCount = count($test->get('activities'));

        $test->call('addActivity')
            ->assertCount('activities', $initialCount + 1)
            ->assertSet('openCardIndex', $initialCount);
    }

    public function test_insert_activity_below_places_it_at_correct_index(): void
    {
        $sop = $this->createValidSopWithExecutors();

        $test = Livewire::actingAs($this->user)
            ->withQueryParams(['step' => 3])
            ->test(Wizard::class, ['sop' => $sop]);

        // Tambah aktivitas kedua
        $test->call('addActivity')
            ->set('activities.0.uraian', 'Aktivitas Pertama')
            ->set('activities.1.uraian', 'Aktivitas Kedua');

        // Sisipkan di bawah index 0 (seharusnya jadi index 1)
        $test->call('addActivity', 0)
            ->assertCount('activities', 3)
            ->assertSet('openCardIndex', 1);

        $activities = $test->get('activities');
        $this->assertEquals('Aktivitas Pertama', $activities[0]['uraian']);
        $this->assertEquals('', $activities[1]['uraian']);
        $this->assertEquals('Aktivitas Kedua', $activities[2]['uraian']);
    }

    public function test_duplicate_activity_duplicates_content_with_new_temp_id(): void
    {
        $sop = $this->createValidSopWithExecutors();

        $test = Livewire::actingAs($this->user)
            ->withQueryParams(['step' => 3])
            ->test(Wizard::class, ['sop' => $sop])
            ->set('activities.0.uraian', 'Uraian Khusus yang Diduplikasi')
            ->set('activities.0.shape', 'decision')
            ->call('duplicateActivity', 0);

        $activities = $test->get('activities');
        $this->assertCount(2, $activities);
        $this->assertEquals('Uraian Khusus yang Diduplikasi', $activities[1]['uraian']);
        $this->assertEquals('decision', $activities[1]['shape']);
        $this->assertNull($activities[1]['id']);
        $this->assertNotEquals($activities[0]['temp_id'], $activities[1]['temp_id']);
    }

    public function test_move_activity_up_and_down(): void
    {
        $sop = $this->createValidSopWithExecutors();

        $test = Livewire::actingAs($this->user)
            ->withQueryParams(['step' => 3])
            ->test(Wizard::class, ['sop' => $sop])
            ->call('addActivity')
            ->set('activities.0.uraian', 'Item A')
            ->set('activities.1.uraian', 'Item B');

        // Move item B up (index 1 to 0)
        $test->call('moveActivityUp', 1);
        $activities = $test->get('activities');
        $this->assertEquals('Item B', $activities[0]['uraian']);
        $this->assertEquals('Item A', $activities[1]['uraian']);

        // Move item B down (index 0 to 1)
        $test->call('moveActivityDown', 0);
        $activities = $test->get('activities');
        $this->assertEquals('Item A', $activities[0]['uraian']);
        $this->assertEquals('Item B', $activities[1]['uraian']);
    }

    public function test_delete_activity_resets_target_references_and_shows_warning(): void
    {
        $sop = $this->createValidSopWithExecutors();

        $test = Livewire::actingAs($this->user)
            ->withQueryParams(['step' => 3])
            ->test(Wizard::class, ['sop' => $sop])
            ->call('addActivity')
            ->call('addActivity');

        $activities = $test->get('activities');
        $targetTempId = $activities[1]['temp_id'];

        // Card 0 refers to Card 1
        $test->set('activities.0.next_activity_id', $targetTempId);

        // Delete Card 1
        $test->call('confirmDeleteActivity', 1)
            ->assertSet('confirmingDeleteActivityIndex', 1)
            ->call('deleteActivity')
            ->assertCount('activities', 2)
            ->assertSet('confirmingDeleteActivityIndex', null);

        // Referensi pada card 0 harus direset ke null dan warning muncul
        $updatedActivities = $test->get('activities');
        $this->assertNull($updatedActivities[0]['next_activity_id']);
        $this->assertNotNull($test->get('activityReferenceWarning'));
    }

    public function test_validation_requires_exact_one_start_and_at_least_one_end(): void
    {
        $sop = $this->createValidSopWithExecutors();
        $execId = $sop->executors()->first()->id;

        // Tanpa Mulai dan Selesai (hanya proses)
        Livewire::actingAs($this->user)
            ->withQueryParams(['step' => 3])
            ->test(Wizard::class, ['sop' => $sop])
            ->set('activities.0.uraian', 'Aktivitas 1')
            ->set('activities.0.executor_id', $execId)
            ->set('activities.0.shape', 'process')
            ->set('activities.0.input', '-')
            ->set('activities.0.waktu', '-')
            ->set('activities.0.output', '-')
            ->set('activities.0.keterangan', '-')
            ->call('nextStep')
            ->assertHasErrors(['activities']);

        // Lebih dari 1 Mulai
        Livewire::actingAs($this->user)
            ->withQueryParams(['step' => 3])
            ->test(Wizard::class, ['sop' => $sop])
            ->set('activities.0.uraian', 'Mulai 1')
            ->set('activities.0.executor_id', $execId)
            ->set('activities.0.shape', 'start')
            ->set('activities.0.input', '-')
            ->set('activities.0.waktu', '-')
            ->set('activities.0.output', '-')
            ->set('activities.0.keterangan', '-')
            ->call('addActivity')
            ->set('activities.1.uraian', 'Mulai 2')
            ->set('activities.1.executor_id', $execId)
            ->set('activities.1.shape', 'start')
            ->set('activities.1.input', '-')
            ->set('activities.1.waktu', '-')
            ->set('activities.1.output', '-')
            ->set('activities.1.keterangan', '-')
            ->call('nextStep')
            ->assertHasErrors(['activities']);
    }

    public function test_validation_decision_shape_requires_distinct_yes_and_no(): void
    {
        $sop = $this->createValidSopWithExecutors();
        $execId = $sop->executors()->first()->id;

        $test = Livewire::actingAs($this->user)
            ->withQueryParams(['step' => 3])
            ->test(Wizard::class, ['sop' => $sop])
            ->set('activities.0.uraian', 'Mulai')
            ->set('activities.0.executor_id', $execId)
            ->set('activities.0.shape', 'start')
            ->set('activities.0.input', '-')
            ->set('activities.0.waktu', '-')
            ->set('activities.0.output', '-')
            ->set('activities.0.keterangan', '-')
            ->call('addActivity')
            ->set('activities.1.uraian', 'Keputusan Validasi')
            ->set('activities.1.executor_id', $execId)
            ->set('activities.1.shape', 'decision')
            ->set('activities.1.input', '-')
            ->set('activities.1.waktu', '-')
            ->set('activities.1.output', '-')
            ->set('activities.1.keterangan', '-')
            ->call('addActivity')
            ->set('activities.2.uraian', 'Selesai')
            ->set('activities.2.executor_id', $execId)
            ->set('activities.2.shape', 'end')
            ->set('activities.2.input', '-')
            ->set('activities.2.waktu', '-')
            ->set('activities.2.output', '-')
            ->set('activities.2.keterangan', '-');

        // Missing yes and no
        $test->call('nextStep')
            ->assertHasErrors([
                'activities.1.yes_activity_id',
                'activities.1.no_activity_id',
            ]);

        // Yes and No pointing to same target
        $targetId = $test->get('activities.2.temp_id');
        $test->set('activities.1.yes_activity_id', $targetId)
            ->set('activities.1.no_activity_id', $targetId)
            ->call('nextStep')
            ->assertHasErrors([
                'activities.1.no_activity_id',
            ]);
    }

    public function test_saving_activities_preserves_database_ids_and_updates_relations(): void
    {
        $sop = $this->createValidSopWithExecutors();
        $execId = $sop->executors()->first()->id;

        $test = Livewire::actingAs($this->user)
            ->withQueryParams(['step' => 3])
            ->test(Wizard::class, ['sop' => $sop])
            ->set('activities.0.uraian', 'Mulai Alur')
            ->set('activities.0.executor_id', $execId)
            ->set('activities.0.shape', 'start')
            ->set('activities.0.input', 'Form Cuti')
            ->set('activities.0.waktu', '10 Menit')
            ->set('activities.0.output', 'Form Terisi')
            ->set('activities.0.keterangan', '-')
            ->call('addActivity')
            ->set('activities.1.uraian', 'Selesai Alur')
            ->set('activities.1.executor_id', $execId)
            ->set('activities.1.shape', 'end')
            ->set('activities.1.input', 'Form Terisi')
            ->set('activities.1.waktu', '5 Menit')
            ->set('activities.1.output', 'Cuti Disetujui')
            ->set('activities.1.keterangan', '-')
            ->call('nextStep')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('sop_activities', 2);

        $act1 = SopActivity::where('sop_id', $sop->id)->where('urutan', 1)->first();
        $act2 = SopActivity::where('sop_id', $sop->id)->where('urutan', 2)->first();

        $this->assertNotNull($act1);
        $this->assertNotNull($act2);
        $this->assertEquals('start', $act1->shape);
        $this->assertEquals('end', $act2->shape);

        $origId1 = $act1->id;
        $origId2 = $act2->id;

        // Re-save (e.g. modify uraian), check ID preserved
        Livewire::actingAs($this->user)
            ->withQueryParams(['step' => 3])
            ->test(Wizard::class, ['sop' => $sop])
            ->set('activities.0.uraian', 'Mulai Alur Diperbarui')
            ->call('nextStep')
            ->assertHasNoErrors();

        $act1Updated = SopActivity::where('sop_id', $sop->id)->where('urutan', 1)->first();
        $this->assertEquals($origId1, $act1Updated->id);
        $this->assertEquals('Mulai Alur Diperbarui', $act1Updated->uraian);
    }

    public function test_reordering_and_folding_ten_times_maintains_stability(): void
    {
        $sop = $this->createValidSopWithExecutors();
        $execId = $sop->executors()->first()->id;

        $component = Livewire::actingAs($this->user)
            ->withQueryParams(['step' => 3])
            ->test(Wizard::class, ['sop' => $sop])
            ->set('activities.0.uraian', 'Aktivitas 1')
            ->set('activities.0.executor_id', $execId)
            ->call('addActivity')
            ->set('activities.1.uraian', 'Aktivitas 2')
            ->set('activities.1.executor_id', $execId)
            ->call('addActivity')
            ->set('activities.2.uraian', 'Aktivitas 3')
            ->set('activities.2.executor_id', $execId);

        // Move up and down 10 times consecutively
        for ($i = 0; $i < 5; $i++) {
            $component->call('moveActivityDown', 0);
            $component->call('moveActivityUp', 1);
            $component->call('toggleCard', 0);
            $component->call('toggleCard', 0);
        }

        // Add and remove
        $component->call('addActivity')
            ->call('confirmDeleteActivity', 3)
            ->call('deleteActivity');

        $this->assertCount(3, $component->get('activities'));
        $component->assertSee('Aktivitas 1');
        $component->assertSee('Aktivitas 2');
        $component->assertSee('Aktivitas 3');
    }

    public function test_activities_with_empty_mutu_baku_pass_validation_and_save_as_null(): void
    {
        $sop = $this->createValidSopWithExecutors();
        $execId = $sop->executors()->first()->id;

        $component = Livewire::actingAs($this->user)
            ->withQueryParams(['step' => 3])
            ->test(Wizard::class, ['sop' => $sop])
            ->set('activities.0.uraian', 'Mulai proses')
            ->set('activities.0.executor_id', $execId)
            ->set('activities.0.shape', 'start')
            ->set('activities.0.input', '')
            ->set('activities.0.waktu', '   ')
            ->set('activities.0.output', '')
            ->set('activities.0.keterangan', '')
            ->call('addActivity')
            ->set('activities.1.uraian', 'Selesai proses')
            ->set('activities.1.executor_id', $execId)
            ->set('activities.1.shape', 'end')
            ->set('activities.1.input', null)
            ->set('activities.1.waktu', '')
            ->set('activities.1.output', '')
            ->set('activities.1.keterangan', null);

        // Validation passes for step 3 navigation to step 4
        $component->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('step', 4);

        // Saved values are stored as null in DB (not converted to '-')
        $act1 = SopActivity::where('sop_id', $sop->id)->where('urutan', 1)->first();
        $act2 = SopActivity::where('sop_id', $sop->id)->where('urutan', 2)->first();

        $this->assertNotNull($act1);
        $this->assertNotNull($act2);
        $this->assertNull($act1->input);
        $this->assertNull($act1->waktu);
        $this->assertNull($act1->output);
        $this->assertNull($act1->keterangan);

        $this->assertNull($act2->input);
        $this->assertNull($act2->waktu);
        $this->assertNull($act2->output);
        $this->assertNull($act2->keterangan);

        // Step 4 completion issues does not count empty mutu baku as incomplete
        $this->assertEmpty($component->get('activityIssues'));

        // Can finalize successfully
        $component->call('finalize');
        $this->assertEquals('final', $sop->fresh()->status);
    }

    public function test_new_activity_duplicate_and_insert_default_mutu_baku_to_empty_not_dash(): void
    {
        $sop = $this->createValidSopWithExecutors();

        $component = Livewire::actingAs($this->user)
            ->withQueryParams(['step' => 3])
            ->test(Wizard::class, ['sop' => $sop]);

        // Add new activity
        $component->call('addActivity');
        $acts = $component->get('activities');
        $newAct = end($acts);
        $this->assertSame('', $newAct['input']);
        $this->assertSame('', $newAct['waktu']);
        $this->assertSame('', $newAct['output']);
        $this->assertSame('', $newAct['keterangan']);

        // Insert activity below index 0
        $component->call('addActivity', 0);
        $insertedAct = $component->get('activities')[1];
        $this->assertSame('', $insertedAct['input']);
        $this->assertSame('', $insertedAct['waktu']);
        $this->assertSame('', $insertedAct['output']);
        $this->assertSame('', $insertedAct['keterangan']);

        // Duplicate activity that had '-' (e.g. from old data)
        $component->set('activities.0.input', '-')
            ->set('activities.0.waktu', '-')
            ->set('activities.0.output', '-')
            ->set('activities.0.keterangan', '-')
            ->call('duplicateActivity', 0);

        $dupAct = $component->get('activities')[1];
        $this->assertSame('', $dupAct['input']);
        $this->assertSame('', $dupAct['waktu']);
        $this->assertSame('', $dupAct['output']);
        $this->assertSame('', $dupAct['keterangan']);
    }

    public function test_sop_table_partial_renders_empty_mutu_baku_without_hyphen(): void
    {
        $sop = $this->createValidSopWithExecutors();
        $execId = $sop->executors()->first()->id;

        $sop->activities()->create([
            'urutan' => 1,
            'uraian' => 'Mulai alur tanpa mutu baku',
            'executor_id' => $execId,
            'shape' => 'start',
            'input' => null,
            'waktu' => null,
            'output' => null,
            'keterangan' => null,
        ]);

        $sop->activities()->create([
            'urutan' => 2,
            'uraian' => 'Selesai dengan mutu baku eksplisit strip',
            'executor_id' => $execId,
            'shape' => 'end',
            'input' => '-',
            'waktu' => '-',
            'output' => '-',
            'keterangan' => '-',
        ]);

        $sop->refresh()->load('executors', 'activities');

        $html = view('sop.partials.table', [
            'sop' => $sop,
            'executors' => $sop->executors,
            'activities' => $sop->activities,
        ])->render();

        // Ensure row 1 has empty cells for mutu baku
        $this->assertStringContainsString('Mulai alur tanpa mutu baku', $html);
        $this->assertStringContainsString('Selesai dengan mutu baku eksplisit strip', $html);

        // Row 1 mutu baku cells should have no dash/placeholder
        $this->assertMatchesRegularExpression('/Mulai alur tanpa mutu baku.*?<td[^>]*>\s*<\/td>\s*<td[^>]*>\s*<\/td>\s*<td[^>]*>\s*<\/td>\s*<td[^>]*>\s*<\/td>/s', $html);
        // Row 2 should retain explicit dash
        $this->assertMatchesRegularExpression('/Selesai dengan mutu baku eksplisit strip.*?-\s*<\/td>/s', $html);
    }

    public function test_decision_yes_side_and_no_side_validation_and_persistence(): void
    {
        $sop = $this->createValidSopWithExecutors();
        $execId = $sop->executors()->first()->id;

        $component = Livewire::actingAs($this->user)
            ->withQueryParams(['step' => 3])
            ->test(Wizard::class, ['sop' => $sop])
            ->set('activities.0.uraian', 'Mulai proses')
            ->set('activities.0.executor_id', $execId)
            ->set('activities.0.shape', 'start')
            ->call('addActivity')
            ->set('activities.1.uraian', 'Verifikasi berkas')
            ->set('activities.1.executor_id', $execId)
            ->set('activities.1.shape', 'decision')
            ->call('addActivity')
            ->set('activities.2.uraian', 'Selesai proses')
            ->set('activities.2.executor_id', $execId)
            ->set('activities.2.shape', 'end');

        $acts = $component->get('activities');
        $act0TempId = $acts[0]['temp_id'];
        $act2TempId = $acts[2]['temp_id'];

        // 1. Bila yes_side dan no_side sama-sama bukan Otomatis dan bernilai sama -> gagal validasi
        $component
            ->set('activities.1.yes_activity_id', $act2TempId)
            ->set('activities.1.no_activity_id', $act0TempId)
            ->set('activities.1.yes_side', 'kanan')
            ->set('activities.1.no_side', 'kanan')
            ->call('nextStep')
            ->assertHasErrors(['activities.1.no_side' => 'Posisi garis Ya dan Tidak tidak boleh sama'])
            ->assertSet('step', 3);

        // 2. Bila berbeda (misal yes_side = 'bawah', no_side = 'kiri') -> lolos validasi dan tersimpan ke DB
        $component
            ->set('activities.1.yes_side', 'bawah')
            ->set('activities.1.no_side', 'kiri')
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('step', 4);

        $decisionAct = SopActivity::where('sop_id', $sop->id)->where('urutan', 2)->first();
        $this->assertNotNull($decisionAct);
        $this->assertSame('bawah', $decisionAct->yes_side);
        $this->assertSame('kiri', $decisionAct->no_side);
    }
}
