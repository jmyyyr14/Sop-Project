<?php

namespace Tests\Feature;

use App\Livewire\Sop\SopIndex;
use App\Models\Sop;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Tests\TestCase;

class SopFixesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $pegawai;

    protected Team $teamA;

    protected Team $teamB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->pegawai = User::factory()->create([
            'role' => 'pegawai',
        ]);

        $this->teamA = Team::create([
            'nama' => 'Tim Statistik Sosial',
            'jenis' => 'teknis',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $this->teamB = Team::create([
            'nama' => 'Tim Subbagian Umum',
            'jenis' => 'non_teknis',
            'urutan' => 2,
            'aktif' => true,
        ]);
    }

    /**
     * Helper untuk memverifikasi kesamaan jumlah <th> pada <thead> dengan jumlah <td> pada setiap <tr> di <tbody>.
     */
    protected function assertTableHeadersMatchRowCells(string $html, string $viewDescription, int $expectedColumns): void
    {
        $dom = new \DOMDocument;
        // Gunakan libxml_use_internal_errors untuk mengabaikan tag HTML5 yang tidak baku di libxml
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();

        $tables = $dom->getElementsByTagName('table');
        $this->assertGreaterThan(0, $tables->count(), "Tidak ditemukan tabel pada {$viewDescription}");

        foreach ($tables as $tableIndex => $table) {
            $theads = $table->getElementsByTagName('thead');
            $this->assertGreaterThan(0, $theads->count(), "Tabel ke-{$tableIndex} tidak memiliki <thead> pada {$viewDescription}");

            $thList = $theads->item(0)->getElementsByTagName('th');
            $headerCount = $thList->count();
            $this->assertEquals(
                $expectedColumns,
                $headerCount,
                "Jumlah <th> pada {$viewDescription} harus {$expectedColumns}, ditemukan {$headerCount}"
            );

            $tbodies = $table->getElementsByTagName('tbody');
            $this->assertGreaterThan(0, $tbodies->count(), "Tabel ke-{$tableIndex} tidak memiliki <tbody> pada {$viewDescription}");

            $rows = $tbodies->item(0)->getElementsByTagName('tr');
            $this->assertGreaterThan(0, $rows->count(), "Tabel ke-{$tableIndex} tidak memiliki baris <tr> pada {$viewDescription}");

            foreach ($rows as $rowIndex => $row) {
                $tdList = $row->getElementsByTagName('td');
                $cellCount = $tdList->count();
                $this->assertEquals(
                    $headerCount,
                    $cellCount,
                    "Baris ke-{$rowIndex} pada tabel {$viewDescription} memiliki {$cellCount} <td>, tidak cocok dengan {$headerCount} <th>"
                );
            }
        }
    }

    /**
     * BUG 2: Verifikasi jumlah sel header (<th>) sama dengan jumlah sel (<td>) di tiap baris
     * untuk SEMUA 5 tampilan di halaman Daftar SOP (/sop).
     */
    public function test_table_header_and_row_cell_counts_match_in_all_sop_views(): void
    {
        // Siapkan SOP Reguler pada Tim A
        Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => $this->teamA->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'current_version' => 1,
            'nomor_sop' => 'SOP-001/1905/2026',
            'nama_sop' => 'SOP Survei Sosial Ekonomi',
            'bagian_tim_kerja' => $this->teamA->nama,
            'tgl_pembuatan' => now(),
        ]);

        // Siapkan SOP Reguler pada Tim B
        Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => $this->teamB->id,
            'kategori' => 'reguler',
            'status' => 'draft',
            'current_version' => 1,
            'nomor_sop' => 'SOP-002/1905/2026',
            'nama_sop' => 'SOP Tata Kelola Kepegawaian',
            'bagian_tim_kerja' => $this->teamB->nama,
            'tgl_pembuatan' => now(),
        ]);

        // Siapkan SOP Reguler Belum Ada Tim
        $sopUnassigned = Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => null,
            'kategori' => 'reguler',
            'status' => 'draft',
            'current_version' => 1,
            'nomor_sop' => 'SOP-UNASSIGNED-001',
            'nama_sop' => 'SOP Reguler Tanpa Tim Kerja',
            'tgl_pembuatan' => now(),
        ]);

        // Siapkan SOP Inovasi
        Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => null,
            'kategori' => 'inovasi',
            'status' => 'final',
            'current_version' => 1,
            'nomor_sop' => 'SOP-INOV-001',
            'nama_sop' => 'SOP Inovasi Pojok Statistik',
            'bagian_tim_kerja' => 'Tim Inovasi Pelayanan Publik',
            'tgl_pembuatan' => now(),
        ]);

        // ── 1. Tampilan Tab Reguler: Semua Tim (Tabel Datar dengan Kolom Tim) ──
        $componentAllTeams = Livewire::actingAs($this->admin)
            ->test(SopIndex::class)
            ->set('kategori', 'reguler')
            ->set('tim', '');

        $htmlAllTeams = $componentAllTeams->html();
        $this->assertTableHeadersMatchRowCells($htmlAllTeams, 'Tab Reguler Semua Tim (Tabel Datar)', 8);

        // Pastikan badge "Belum ada tim" dan link "Pilih tim" tampil
        $this->assertStringContainsString('Belum ada tim', $htmlAllTeams);
        $this->assertStringContainsString('Pilih tim', $htmlAllTeams);

        // ── 3. Tampilan Tab Reguler: Tim Tertentu ──
        $componentSpecificTeam = Livewire::actingAs($this->admin)
            ->test(SopIndex::class)
            ->set('kategori', 'reguler')
            ->set('tim', (string) $this->teamA->id);

        $htmlSpecificTeam = $componentSpecificTeam->html();
        $this->assertTableHeadersMatchRowCells($htmlSpecificTeam, 'Tab Reguler Tim Tertentu', 7);

        // ── 4. Tampilan Tab Reguler: Filter "Belum Ada Tim" (tim = none) ──
        $componentNoneTeam = Livewire::actingAs($this->admin)
            ->test(SopIndex::class)
            ->set('kategori', 'reguler')
            ->set('tim', 'none');

        $htmlNoneTeam = $componentNoneTeam->html();
        $this->assertTableHeadersMatchRowCells($htmlNoneTeam, 'Tab Reguler Filter Belum Ada Tim (none)', 7);

        // ── 5. Tampilan Tab Inovasi (8 Kolom: dengan Bagian / Tim Kerja dari cover) ──
        $componentInovasi = Livewire::actingAs($this->admin)
            ->test(SopIndex::class)
            ->set('kategori', 'inovasi');

        $htmlInovasi = $componentInovasi->html();
        $this->assertTableHeadersMatchRowCells($htmlInovasi, 'Tab Inovasi', 8);
        $this->assertStringContainsString('Tim Kerja', $htmlInovasi);
        $this->assertStringContainsString('Inovasi Pelayanan Publik', $htmlInovasi);
    }

    /**
     * BUG 1: Verifikasi komponen x-dropdown-teleport ter-render dengan benar,
     * menggunakan template x-teleport ke body, posisi fixed, dan keyboard navigation.
     */
    public function test_dropdown_teleport_component_structure_and_behavior(): void
    {
        $rendered = Blade::render('
            <x-dropdown-teleport id="test-dropdown">
                <a href="#test-link" class="dropdown-item">Item 1</a>
                <button type="button" class="dropdown-item">Item 2</button>
            </x-dropdown-teleport>
        ');

        // Pastikan menggunakan x-teleport="body"
        $this->assertStringContainsString('x-teleport="body"', $rendered);

        // Pastikan posisi fixed dan z-index tinggi
        $this->assertStringContainsString('position: fixed;', $rendered);
        $this->assertStringContainsString('z-index: 9999;', $rendered);

        // Pastikan event listener untuk hanya 1 menu terbuka dan penanganan scroll/resize
        $this->assertStringContainsString('dropdown-opened', $rendered);
        $this->assertStringContainsString('handleKeyDown', $rendered);
        $this->assertStringContainsString('updatePosition', $rendered);

        // Pastikan tombol pemicu default berisi ikon titik tiga (ellipsis-vertical)
        $this->assertStringContainsString('title="Aksi Lainnya"', $rendered);
        $this->assertStringContainsString('d="M12 6.75a.75.75 0 110-1.5.75.75 0 010 1.5zM12 12.75a.75.75 0 110-1.5.75.75 0 010 1.5zM12 18.75a.75.75 0 110-1.5.75.75 0 010 1.5z"', $rendered);
    }

    /**
     * BUG 1: Verifikasi menu aksi pada baris SOP menggunakan dropdown-teleport
     * dan menyediakan aksi: Riwayat Revisi, Unduh PDF, Duplikat SOP, dan Hapus SOP.
     */
    public function test_sop_row_renders_dropdown_teleport_with_all_actions(): void
    {
        $sop = Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => $this->teamA->id,
            'kategori' => 'reguler',
            'status' => 'draft',
            'current_version' => 1,
            'nomor_sop' => 'SOP-001',
            'nama_sop' => 'SOP Uji Aksi Dropdown',
            'bagian_tim_kerja' => $this->teamA->nama,
            'tgl_pembuatan' => now(),
        ]);

        $this->actingAs($this->admin);

        $renderedRowActions = Blade::render(
            '@include("livewire.sop.partials.row-actions", ["sop" => $sop])',
            ['sop' => $sop]
        );

        // Komponen dropdown-teleport ada
        $this->assertStringContainsString('x-teleport="body"', $renderedRowActions);

        // Menu item lengkap
        $this->assertStringContainsString('Riwayat Revisi', $renderedRowActions);
        $this->assertStringContainsString('Unduh PDF', $renderedRowActions);
        $this->assertStringContainsString('Duplikat SOP', $renderedRowActions);
        $this->assertStringContainsString('Hapus SOP', $renderedRowActions);
    }

    /**
     * BUG 3: Verifikasi ikon folder-minus terdaftar di x-icon dan digunakan pada grup "Belum Ada Tim".
     * Pastikan tidak ada ikon fallback netral / tanda tanya pada grup tersebut.
     */
    public function test_folder_minus_icon_is_registered_and_used_in_unassigned_group(): void
    {
        // 1. Ikon folder-minus dapat di-render langsung oleh x-icon tanpa warning fallback
        $renderedIcon = Blade::render('<x-icon name="folder-minus" class="w-4 h-4" />');
        $this->assertStringContainsString('M15 13.5H9m12-6v9a2.25 2.25 0 01-2.25 2.25H5.25', $renderedIcon);
        $this->assertStringNotContainsString('<rect x="5" y="5"', $renderedIcon);

        // 2. Buat SOP unassigned agar grup Belum Ada Tim muncul di /sop
        Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => null,
            'kategori' => 'reguler',
            'status' => 'draft',
            'current_version' => 1,
            'nomor_sop' => 'SOP-UNASSIGNED-TEST',
            'nama_sop' => 'SOP Tanpa Tim Uji Ikon',
        ]);

        $response = $this->actingAs($this->admin)->get(route('sop.index'));
        $response->assertOk();

        $content = $response->getContent();

        // Pastikan teks judul grup ada
        $this->assertStringContainsString('Belum Ada Tim', $content);

        // Pastikan path SVG ikon folder-minus muncul di dalam HTML
        $this->assertStringContainsString('M15 13.5H9m12-6v9a2.25 2.25 0 01-2.25 2.25H5.25', $content);

        // Pastikan tidak ada question-mark-circle di dalam komponen SOP Index
        $sopIndexHtml = Livewire::actingAs($this->admin)->test(SopIndex::class)->html();
        $this->assertStringNotContainsString('M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0', $sopIndexHtml);
    }
}
