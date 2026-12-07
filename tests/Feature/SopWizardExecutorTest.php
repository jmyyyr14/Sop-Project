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

class SopWizardExecutorTest extends TestCase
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

    private function createValidSop(): Sop
    {
        $team = Team::firstOrCreate([
            'nama' => 'Tim Kerja Statistik Sosial',
        ], [
            'jenis' => 'teknis',
            'urutan' => 1,
            'aktif' => true,
        ]);

        return Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $team->id,
            'kategori' => 'reguler',
            'status' => 'draft',
            'current_version' => 1,
            'bagian_tim_kerja' => 'Tim Kerja Statistik Sosial',
            'nomor_sop' => 'SOP-001/1905/2026',
            'nama_sop' => 'Penyusunan Statistik Kemiskinan',
            'tgl_pembuatan' => '2026-01-15',
            'tgl_revisi' => '2026-01-16',
            'tgl_efektif' => '2026-01-20',
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'pengesah_nama' => 'Budi Santoso, M.Si.',
            'pengesah_nip' => '19800101 200501 1 001',
            'dasar_hukum' => ['UU No. 16 Tahun 1997 tentang Statistik'],
            'kualifikasi_pelaksana' => ['Memahami metodologi survei sosial'],
            'keterkaitan' => ['SOP Pengumpulan Data'],
            'peralatan' => ['Komputer dan koneksi internet'],
            'peringatan' => ['Keterlambatan input data menghambat rilis'],
            'pencatatan_pendataan' => ['Database Susenas'],
        ]);
    }

    public function test_step_1_lanjut_moves_to_step_2_without_toast_segera_hadir(): void
    {
        $sop = $this->createValidSop();

        Livewire::actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            ->assertSet('step', 1)
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('step', 2)
            ->assertDispatched('preview-updated')
            ->assertDontSee('Langkah Pelaksana segera hadir');
    }

    public function test_query_string_step_initializes_step_2(): void
    {
        $sop = $this->createValidSop();

        Livewire::withQueryParams(['step' => 2])
            ->actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            ->assertSet('step', 2)
            ->assertSee('Siapa saja pelaksana SOP ini?')
            ->assertSee('Pratinjau Tabel SOP');
    }

    public function test_step_2_kembali_saves_and_moves_to_step_1(): void
    {
        $sop = $this->createValidSop();

        Livewire::withQueryParams(['step' => 2])
            ->actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            ->assertSet('step', 2)
            ->set('executors', [
                ['id' => null, 'nama' => 'Kepala BPS'],
                ['id' => null, 'nama' => 'Kasubbag Umum'],
            ])
            ->call('previousStep')
            ->assertSet('step', 1)
            ->assertDispatched('preview-updated');

        // Verify executors were saved in database
        $this->assertDatabaseHas('sop_executors', [
            'sop_id' => $sop->id,
            'nama' => 'Kepala BPS',
            'urutan' => 1,
        ]);
        $this->assertDatabaseHas('sop_executors', [
            'sop_id' => $sop->id,
            'nama' => 'Kasubbag Umum',
            'urutan' => 2,
        ]);
    }

    public function test_stepper_allows_click_step_1_when_on_step_2(): void
    {
        $sop = $this->createValidSop();

        Livewire::withQueryParams(['step' => 2])
            ->actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            ->call('goToStep', 1)
            ->assertSet('step', 1);
    }

    public function test_add_executor_button_and_auto_focus_event(): void
    {
        $sop = $this->createValidSop();

        Livewire::withQueryParams(['step' => 2])
            ->actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            ->assertCount('executors', 1)
            ->call('addExecutor', 'Ketua Tim')
            ->assertCount('executors', 2)
            ->assertDispatched('executor-added');
    }

    public function test_add_executor_from_chip_adds_item_and_prevents_duplicate(): void
    {
        $sop = $this->createValidSop();

        Livewire::withQueryParams(['step' => 2])
            ->actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('executors', [
                ['id' => null, 'nama' => 'Kepala BPS'],
            ])
            ->call('addExecutorFromChip', 'Kasubbag Umum')
            ->assertCount('executors', 2)
            // Adding case-insensitive duplicate should be ignored
            ->call('addExecutorFromChip', 'KASUBBAG UMUM')
            ->assertCount('executors', 2)
            ->call('addExecutorFromChip', 'kasubbag umum')
            ->assertCount('executors', 2);
    }

    public function test_reordering_executors_up_and_down(): void
    {
        $sop = $this->createValidSop();

        Livewire::withQueryParams(['step' => 2])
            ->actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('executors', [
                ['id' => null, 'nama' => 'Kepala BPS'],
                ['id' => null, 'nama' => 'Kasubbag Umum'],
                ['id' => null, 'nama' => 'Ketua Tim'],
            ])
            // Move Kasubbag Umum up to index 0
            ->call('moveExecutorUp', 1)
            ->assertSet('executors.0.nama', 'Kasubbag Umum')
            ->assertSet('executors.1.nama', 'Kepala BPS')
            // Move Kasubbag Umum down to index 1
            ->call('moveExecutorDown', 0)
            ->assertSet('executors.0.nama', 'Kepala BPS')
            ->assertSet('executors.1.nama', 'Kasubbag Umum');
    }

    public function test_remove_executor_respects_minimum_1(): void
    {
        $sop = $this->createValidSop();

        Livewire::withQueryParams(['step' => 2])
            ->actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('executors', [
                ['id' => null, 'nama' => 'Kepala BPS'],
            ])
            ->call('removeExecutor', 0)
            ->assertCount('executors', 1);
    }

    public function test_remove_executor_used_by_activities_requires_confirmation(): void
    {
        $sop = $this->createValidSop();
        $executor = SopExecutor::create([
            'sop_id' => $sop->id,
            'nama' => 'Petugas Lapangan',
            'urutan' => 1,
        ]);

        SopActivity::create([
            'sop_id' => $sop->id,
            'executor_id' => $executor->id,
            'urutan' => 1,
            'uraian' => 'Melakukan pencacahan',
            'shape' => 'process',
        ]);

        $component = Livewire::withQueryParams(['step' => 2])
            ->actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            ->call('addExecutor', 'Kasubbag Umum') // Add second executor
            ->call('removeExecutor', 0) // Try to remove executor linked to activity
            ->assertSet('confirmingDeleteExecutorIndex', 0)
            ->assertSet('confirmingDeleteExecutorName', 'Petugas Lapangan');

        // Cancel
        $component->call('cancelDeleteExecutor')
            ->assertSet('confirmingDeleteExecutorIndex', null)
            ->assertCount('executors', 2);

        // Confirm delete
        $component->call('removeExecutor', 0)
            ->call('confirmDeleteExecutor')
            ->assertCount('executors', 1)
            ->assertSet('executors.0.nama', 'Kasubbag Umum');
    }

    public function test_validation_fails_for_empty_executor_name(): void
    {
        $sop = $this->createValidSop();

        Livewire::withQueryParams(['step' => 2])
            ->actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('executors', [
                ['id' => null, 'nama' => 'Kepala BPS'],
                ['id' => null, 'nama' => '   '],
            ])
            ->call('nextStep')
            ->assertHasErrors(['executors.1.nama'])
            ->assertSee('Nama pelaksana nomor 2 belum diisi.');
    }

    public function test_validation_fails_for_executor_name_over_40_chars(): void
    {
        $sop = $this->createValidSop();

        Livewire::withQueryParams(['step' => 2])
            ->actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('executors', [
                ['id' => null, 'nama' => str_repeat('A', 41)],
            ])
            ->call('nextStep')
            ->assertHasErrors(['executors.0.nama'])
            ->assertSee('Nama pelaksana nomor 1 maksimal 40 karakter.');
    }

    public function test_validation_fails_for_duplicate_executor_name(): void
    {
        $sop = $this->createValidSop();

        Livewire::withQueryParams(['step' => 2])
            ->actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('executors', [
                ['id' => null, 'nama' => 'Kasubbag Umum'],
                ['id' => null, 'nama' => 'kasubbag umum'],
            ])
            ->call('nextStep')
            ->assertHasErrors(['executors.1.nama'])
            ->assertSee("Nama pelaksana 'kasubbag umum' sudah dipakai.");
    }

    public function test_save_executors_preserves_existing_ids(): void
    {
        $sop = $this->createValidSop();

        $e1 = SopExecutor::create([
            'sop_id' => $sop->id,
            'nama' => 'Kepala BPS',
            'urutan' => 1,
        ]);
        $e2 = SopExecutor::create([
            'sop_id' => $sop->id,
            'nama' => 'Kasubbag Umum',
            'urutan' => 2,
        ]);

        $originalE1Id = $e1->id;
        $originalE2Id = $e2->id;

        // Invert order and edit name
        Livewire::withQueryParams(['step' => 2])
            ->actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('executors', [
                ['id' => $originalE2Id, 'nama' => 'Kasubbag Tata Usaha'],
                ['id' => $originalE1Id, 'nama' => 'Kepala BPS'],
            ])
            ->call('saveExecutors');

        $this->assertDatabaseHas('sop_executors', [
            'id' => $originalE2Id,
            'sop_id' => $sop->id,
            'nama' => 'Kasubbag Tata Usaha',
            'urutan' => 1,
        ]);

        $this->assertDatabaseHas('sop_executors', [
            'id' => $originalE1Id,
            'sop_id' => $sop->id,
            'nama' => 'Kepala BPS',
            'urutan' => 2,
        ]);
    }

    public function test_sop_show_and_print_renders_both_cover_and_table_sheets(): void
    {
        $sop = $this->createValidSop();
        SopExecutor::create([
            'sop_id' => $sop->id,
            'nama' => 'Kepala BPS',
            'urutan' => 1,
        ]);
        SopExecutor::create([
            'sop_id' => $sop->id,
            'nama' => 'Kasubbag Umum',
            'urutan' => 2,
        ]);

        // Test show view
        $showResponse = $this->actingAs($this->user)->get(route('sop.show', $sop));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Lembar 1: Cover Dokumen');
        $showResponse->assertSee('Lembar 2: Tabel SOP');
        $showResponse->assertSee('Kepala BPS');
        $showResponse->assertSee('Kasubbag Umum');

        // Test print view
        $printResponse = $this->actingAs($this->user)->get(route('sop.print', $sop));
        $printResponse->assertStatus(200);
        $printResponse->assertSee('print-page-cover');
        $printResponse->assertSee('print-page-table');
        $printResponse->assertSee('page-break');
        $printResponse->assertSee('Kepala BPS');
        $printResponse->assertSee('Kasubbag Umum');
    }
}
