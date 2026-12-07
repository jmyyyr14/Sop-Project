<?php

namespace Tests\Feature;

use App\Livewire\Sop\Wizard;
use App\Models\Sop;
use App\Models\Team;
use App\Models\User;
use App\Support\Cover;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SopWizardCoverTest extends TestCase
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

    public function test_sop_create_route_creates_draft_with_defaults_and_redirects_to_edit(): void
    {
        $response = $this->actingAs($this->user)->get(route('sop.create'));

        $sop = Sop::first();
        $this->assertNotNull($sop);
        $this->assertEquals('draft', $sop->status);
        $this->assertEquals(1, $sop->current_version);
        $this->assertEquals('Kepala BPS Kabupaten Bangka Barat', $sop->pengesah_jabatan);
        $this->assertCount(3, $sop->dasar_hukum);
        $this->assertEquals($this->user->id, $sop->user_id);

        // Check revision v1 was created
        $revision = $sop->revisions()->where('version', 1)->first();
        $this->assertNotNull($revision);
        $this->assertEquals('SOP dibuat', $revision->catatan);

        // Redirected to edit route
        $response->assertRedirect(route('sop.edit', $sop));
    }

    public function test_wizard_mounts_with_sop_data(): void
    {
        $sop = Sop::create([
            'user_id' => $this->user->id,
            'status' => 'draft',
            'current_version' => 1,
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'dasar_hukum' => ['Dasar Hukum 1', 'Dasar Hukum 2'],
        ]);

        Livewire::actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            ->assertSet('step', 1)
            ->assertSet('pengesah_jabatan', 'Kepala BPS Kabupaten Bangka Barat')
            ->assertSet('dasar_hukum', ['Dasar Hukum 1', 'Dasar Hukum 2'])
            ->assertSee('Identitas SOP')
            ->assertSee('Pengesahan')
            ->assertSee('Pratinjau Cover');
    }

    public function test_wizard_save_draft_saves_incomplete_data(): void
    {
        $sop = Sop::create([
            'user_id' => $this->user->id,
            'status' => 'draft',
            'current_version' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('nama_sop', 'SOP Pelayanan Statistik Terpadu')
            ->set('nomor_sop', 'SOP-001/1905/2026')
            ->call('saveDraft')
            ->assertHasNoErrors()
            ->assertDispatched('draft-saved');

        $sop->refresh();
        $this->assertEquals('SOP Pelayanan Statistik Terpadu', $sop->nama_sop);
        $this->assertNull($sop->nomor_sop);
    }

    public function test_wizard_next_step_fails_if_fields_are_missing(): void
    {
        $sop = Sop::create([
            'user_id' => $this->user->id,
            'status' => 'draft',
            'current_version' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('nama_sop', '')
            ->call('nextStep')
            ->assertHasErrors([
                'bagian_tim_kerja' => 'required',
                'nama_sop' => 'required',
                'tgl_pembuatan' => 'required',
            ]);
    }

    public function test_wizard_next_step_succeeds_when_all_fields_and_lists_are_valid(): void
    {
        $team = Team::create([
            'nama' => 'Tim Kerja Statistik Sosial',
            'jenis' => 'teknis',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $sop = Sop::create([
            'user_id' => $this->user->id,
            'status' => 'draft',
            'current_version' => 1,
            'team_id' => $team->id,
            'kategori' => 'reguler',
        ]);

        Livewire::actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('team_id', $team->id)
            ->set('bagian_tim_kerja', 'Tim Kerja Statistik Sosial')
            ->set('nomor_sop', 'SOP-001/1905/2026')
            ->set('nama_sop', 'SOP Pelayanan Statistik Terpadu')
            ->set('tgl_pembuatan', '2026-10-19')
            ->set('tgl_revisi', '2026-10-19')
            ->set('tgl_efektif', '2026-11-01')
            ->set('pengesah_jabatan', 'Kepala BPS Kabupaten Bangka Barat')
            ->set('pengesah_nama', 'Budi Santoso, S.Si., M.E.')
            ->set('pengesah_nip', '19800101 200501 1 001')
            ->set('dasar_hukum', ['Perpres 86/2007'])
            ->set('kualifikasi_pelaksana', ['Pendidikan D3/S1'])
            ->set('keterkaitan', ['SOP Diseminasi Statistik'])
            ->set('peralatan', ['Komputer dan Jaringan'])
            ->set('peringatan', ['Pelayanan tertunda jika sistem offline'])
            ->set('pencatatan_pendataan', ['Logbook Pengunjung PST'])
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('step', 2);

        $sop->refresh();
        $this->assertEquals('SOP Pelayanan Statistik Terpadu', $sop->nama_sop);
        $this->assertEquals('Budi Santoso, S.Si., M.E.', $sop->pengesah_nama);
    }

    public function test_wizard_list_add_and_remove_items(): void
    {
        $sop = Sop::create([
            'user_id' => $this->user->id,
            'status' => 'draft',
            'current_version' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            // Dasar hukum: minimal 1 butir (tidak bisa menghapus butir terakhir)
            ->set('dasar_hukum', ['Hukum 1'])
            ->call('addListItem', 'dasar_hukum')
            ->assertSet('dasar_hukum', ['Hukum 1', ''])
            ->call('removeListItem', 'dasar_hukum', 1)
            ->assertSet('dasar_hukum', ['Hukum 1'])
            ->call('removeListItem', 'dasar_hukum', 0)
            ->assertSet('dasar_hukum', ['Hukum 1'])
            // Kualifikasi pelaksana: opsional (bisa menghapus butir terakhir hingga kosong)
            ->set('kualifikasi_pelaksana', ['Syarat 1'])
            ->call('addListItem', 'kualifikasi_pelaksana')
            ->assertSet('kualifikasi_pelaksana', ['Syarat 1', ''])
            ->call('removeListItem', 'kualifikasi_pelaksana', 1)
            ->assertSet('kualifikasi_pelaksana', ['Syarat 1'])
            ->call('removeListItem', 'kualifikasi_pelaksana', 0)
            ->assertSet('kualifikasi_pelaksana', []);
    }

    public function test_show_and_print_pages_render_cover_partial(): void
    {
        $sop = Sop::create([
            'user_id' => $this->user->id,
            'status' => 'draft',
            'current_version' => 1,
            'nama_sop' => 'SOP Survei Sosial Ekonomi Nasional',
            'nomor_sop' => 'SOP-002/1905/2026',
            'bagian_tim_kerja' => 'Tim Kerja Statistik Sosial',
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'dasar_hukum' => ['UU No. 16 Tahun 1997'],
        ]);

        $showResponse = $this->actingAs($this->user)
            ->get(route('sop.show', $sop))
            ->assertOk()
            ->assertSee('SOP Survei Sosial Ekonomi Nasional')
            ->assertSee('SOP-002/1905/2026')
            ->assertSeeInOrder([
                'BADAN PUSAT STATISTIK',
                'BADAN PUSAT STATISTIK',
                'KABUPATEN BANGKA BARAT',
                'TIM KERJA Kerja Statistik Sosial',
            ])
            ->assertDontSee('BPS KABUPATEN BANGKA BARAT')
            ->assertSee('TIM KERJA Kerja Statistik Sosial')
            ->assertDontSee('BAGIAN/TIM KERJA')
            ->assertDontSee('TIM KERJA TIM');

        $printResponse = $this->actingAs($this->user)
            ->get(route('sop.print', $sop))
            ->assertOk()
            ->assertSee('SOP Survei Sosial Ekonomi Nasional')
            ->assertSeeInOrder([
                'BADAN PUSAT STATISTIK',
                'BADAN PUSAT STATISTIK',
                'KABUPATEN BANGKA BARAT',
                'TIM KERJA Kerja Statistik Sosial',
            ])
            ->assertDontSee('BPS KABUPATEN BANGKA BARAT')
            ->assertSee('TIM KERJA Kerja Statistik Sosial')
            ->assertDontSee('BAGIAN/TIM KERJA')
            ->assertDontSee('TIM KERJA TIM')
            ->assertSee('A4 landscape');

        $coverHtml = view('sop.partials.cover', ['data' => $sop])->render();
        $this->assertMatchesRegularExpression('/<td class="sop-cover-left-cell">(.*?)<\/td>/s', $coverHtml);
        preg_match('/<td class="sop-cover-left-cell">(.*?)<\/td>/s', $coverHtml, $leftCellMatch);
        $this->assertNotEmpty($leftCellMatch);
        $this->assertSame(2, substr_count($leftCellMatch[1], 'BADAN PUSAT STATISTIK'));
        $this->assertSame(1, substr_count($leftCellMatch[1], 'KABUPATEN BANGKA BARAT'));
        $this->assertStringNotContainsString('BPS KABUPATEN BANGKA BARAT', $leftCellMatch[1]);
        $this->assertStringContainsString('TIM KERJA Kerja Statistik Sosial', $leftCellMatch[1]);
        $this->assertStringNotContainsString('BAGIAN/TIM KERJA', $leftCellMatch[1]);
        $this->assertStringNotContainsString('TIM KERJA TIM', $leftCellMatch[1]);
        $this->assertStringContainsString('--sop-instansi-gap:', $coverHtml);

        // Uji helper App\Support\Cover::namaTimTampil
        $this->assertSame('Subbagian Umum', Cover::namaTimTampil('Tim Subbagian Umum'));
        $this->assertSame('Humas & Protokol', Cover::namaTimTampil('SOP Tim Humas & Protokol'));
        $this->assertSame(
            'Neraca Wilayah dan Analisis Statistik & Penjaminan Kualitas',
            Cover::namaTimTampil('Tim Neraca Wilayah dan Analisis Statistik & Penjaminan Kualitas')
        );
        $this->assertSame('Subbagian Umum', Cover::namaTimTampil('Subbagian Umum'));
        $this->assertSame('', Cover::namaTimTampil(''));
    }

    public function test_old_version_snapshot_cover_renders_same_bps_template_structure(): void
    {
        $sop = Sop::create([
            'user_id' => $this->user->id,
            'status' => 'final',
            'current_version' => 2,
            'nama_sop' => 'SOP Versi 2 Aktif',
            'nomor_sop' => 'SOP-003/1903/2026',
            'bagian_tim_kerja' => 'Tim Subbagian Umum',
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'dasar_hukum' => ['UU No. 16 Tahun 1997'],
        ]);

        $snapshotV1 = [
            'sop' => [
                'bagian_tim_kerja' => 'Tim Subbagian Umum',
                'nomor_sop' => 'SOP-003/1903/2026',
                'nama_sop' => 'SOP Versi 1 Snapshot',
                'tgl_pembuatan' => '2026-01-10',
                'tgl_revisi' => '2026-01-10',
                'tgl_efektif' => '2026-01-15',
                'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
                'pengesah_nama' => 'Pejabat Lama',
                'pengesah_nip' => '198001012005011001',
                'dasar_hukum' => ['UU No. 16 Tahun 1997'],
                'kualifikasi_pelaksana' => [],
                'keterkaitan' => [],
                'peralatan' => [],
                'peringatan' => [],
                'pencatatan_pendataan' => [],
                'kategori' => 'reguler',
                'status' => 'final',
                'current_version' => 1,
            ],
            'executors' => [],
            'activities' => [],
        ];

        $sop->revisions()->create([
            'user_id' => $this->user->id,
            'version' => 1,
            'action' => 'finalized',
            'catatan' => 'Versi 1 dibuat',
            'snapshot' => $snapshotV1,
        ]);

        $versionResponse = $this->actingAs($this->user)
            ->get(route('sop.show.version', ['sop' => $sop, 'version' => 1]))
            ->assertOk()
            ->assertSee('SOP Versi 1 Snapshot')
            ->assertSeeInOrder([
                'BADAN PUSAT STATISTIK',
                'BADAN PUSAT STATISTIK',
                'KABUPATEN BANGKA BARAT',
                'TIM KERJA Subbagian Umum',
            ])
            ->assertDontSee('BPS KABUPATEN BANGKA BARAT')
            ->assertDontSee('BAGIAN/TIM KERJA')
            ->assertDontSee('TIM KERJA TIM');

        preg_match('/<td class="sop-cover-left-cell">(.*?)<\/td>/s', $versionResponse->getContent(), $leftCellMatch);
        $this->assertNotEmpty($leftCellMatch);
        $this->assertSame(2, substr_count($leftCellMatch[1], 'BADAN PUSAT STATISTIK'));
        $this->assertSame(1, substr_count($leftCellMatch[1], 'KABUPATEN BANGKA BARAT'));
        $this->assertStringContainsString('TIM KERJA Subbagian Umum', $leftCellMatch[1]);
        $this->assertStringNotContainsString('TIM KERJA TIM', $leftCellMatch[1]);
    }
}
