<?php

namespace Tests\Feature;

use App\Livewire\Sop\Wizard;
use App\Models\Sop;
use App\Models\Team;
use App\Models\User;
use App\Support\Cover;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Tests\TestCase;

class SopDisplayBugsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'admin']);
        $this->team = Team::create([
            'nama' => 'Tim Statistik Sosial',
            'jenis' => 'teknis',
            'urutan' => 1,
            'aktif' => true,
        ]);
    }

    public function test_cover_kelas_nama_sop_thresholds(): void
    {
        $this->assertSame('sop-nama-normal', Cover::kelasNamaSop(str_repeat('a', 30)));
        $this->assertSame('sop-nama-normal', Cover::kelasNamaSop(str_repeat('a', 80)));
        $this->assertSame('sop-nama-sedang', Cover::kelasNamaSop(str_repeat('a', 81)));
        $this->assertSame('sop-nama-sedang', Cover::kelasNamaSop(str_repeat('a', 140)));
        $this->assertSame('sop-nama-padat', Cover::kelasNamaSop(str_repeat('a', 141)));
        $this->assertSame('sop-nama-padat', Cover::kelasNamaSop(str_repeat('a', 220)));
        $this->assertSame('sop-nama-sangat-panjang', Cover::kelasNamaSop(str_repeat('a', 221)));
    }

    public function test_cover_lists_render_explicit_numbers_without_ol_or_ul_and_handle_single_and_empty(): void
    {
        $base = [
            'bagian_tim_kerja' => 'Tim Statistik Sosial',
            'nomor_sop' => 'SOP-001/BPS/2026',
            'nama_sop' => 'SOP Pengujian Daftar Cover',
            'tgl_pembuatan' => '2026-10-19',
            'tgl_revisi' => '2026-10-19',
            'tgl_efektif' => '2026-11-01',
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'pengesah_nama' => 'Budi Santoso',
            'pengesah_nip' => '19800101 200501 1 001',
        ];

        // 1. Tiap daftar berisi 3 butir -> menghasilkan "1.", "2.", "3." dan tidak ada <ol>/<ul>
        $threeItemsData = array_merge($base, [
            'dasar_hukum' => ['Aturan A', 'Aturan B', 'Aturan C'],
            'kualifikasi_pelaksana' => ['Syarat 1', 'Syarat 2', 'Syarat 3'],
            'keterkaitan' => ['Kait 1', 'Kait 2', 'Kait 3'],
            'peralatan' => ['Alat 1', 'Alat 2', 'Alat 3'],
            'peringatan' => ['Peringatan 1', 'Peringatan 2', 'Peringatan 3'],
            'pencatatan_pendataan' => ['Catat 1', 'Catat 2', 'Catat 3'],
        ]);

        $htmlThree = Blade::render('@include("sop.partials.cover", ["data" => $data])', ['data' => $threeItemsData]);
        $domThree = new DOMDocument;
        @$domThree->loadHTML('<?xml encoding="utf-8" ?>'.$htmlThree);
        $xpathThree = new DOMXPath($domThree);

        $bottomTable = $xpathThree->query("//table[contains(@class,'sop-cover-bottom-table')]")->item(0);
        $this->assertNotNull($bottomTable);
        $this->assertSame(0, $xpathThree->query('.//ol | .//ul', $bottomTable)->length);

        $boxes = $xpathThree->query(".//div[contains(@class,'sop-cover-box-body')]", $bottomTable);
        $this->assertSame(6, $boxes->length);

        foreach ($boxes as $box) {
            $nums = $xpathThree->query(".//span[contains(@class,'sop-cover-list-num')]", $box);
            $this->assertSame(3, $nums->length);
            $this->assertSame('1.', trim($nums->item(0)->textContent));
            $this->assertSame('2.', trim($nums->item(1)->textContent));
            $this->assertSame('3.', trim($nums->item(2)->textContent));
        }

        // 2. Satu butir tetap bernomor "1."
        $oneItemData = array_merge($base, [
            'dasar_hukum' => ['Aturan Tunggal'],
            'kualifikasi_pelaksana' => ['Syarat Tunggal'],
            'keterkaitan' => [],
            'peralatan' => [],
            'peringatan' => [],
            'pencatatan_pendataan' => [],
        ]);

        $htmlOne = Blade::render('@include("sop.partials.cover", ["data" => $data])', ['data' => $oneItemData]);
        $domOne = new DOMDocument;
        @$domOne->loadHTML('<?xml encoding="utf-8" ?>'.$htmlOne);
        $xpathOne = new DOMXPath($domOne);

        $boxesOne = $xpathOne->query("//table[contains(@class,'sop-cover-bottom-table')]//div[contains(@class,'sop-cover-box-body')]");
        $this->assertSame(6, $boxesOne->length);

        // Kotak 0 & 1 punya tepat 1 nomor "1."
        for ($i = 0; $i < 2; $i++) {
            $nums = $xpathOne->query(".//span[contains(@class,'sop-cover-list-num')]", $boxesOne->item($i));
            $this->assertSame(1, $nums->length);
            $this->assertSame('1.', trim($nums->item(0)->textContent));
        }

        // Kotak 2..5 benar-benar kosong (tanpa "1." dan tanpa strip)
        for ($i = 2; $i < 6; $i++) {
            $text = trim($boxesOne->item($i)->textContent);
            $this->assertSame('', $text);
        }

        // 3. Semua daftar kosong (termasuk dasar hukum) benar-benar kosong
        $allEmptyData = array_merge($base, [
            'dasar_hukum' => [],
            'kualifikasi_pelaksana' => [],
            'keterkaitan' => [],
            'peralatan' => [],
            'peringatan' => [],
            'pencatatan_pendataan' => [],
        ]);

        $htmlEmpty = Blade::render('@include("sop.partials.cover", ["data" => $data])', ['data' => $allEmptyData]);
        $domEmpty = new DOMDocument;
        @$domEmpty->loadHTML('<?xml encoding="utf-8" ?>'.$htmlEmpty);
        $xpathEmpty = new DOMXPath($domEmpty);

        $boxesEmpty = $xpathEmpty->query("//table[contains(@class,'sop-cover-bottom-table')]//div[contains(@class,'sop-cover-box-body')]");
        foreach ($boxesEmpty as $box) {
            $this->assertSame('', trim($box->textContent));
        }
    }

    public function test_cover_old_version_snapshot_renders_explicit_numbers(): void
    {
        $sop = Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->team->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'current_version' => 2,
            'nomor_sop' => 'SOP-SNAP-001',
            'nama_sop' => 'SOP Snapshot Nomor Cover',
        ]);

        $sop->revisions()->create([
            'user_id' => $this->user->id,
            'version' => 1,
            'action' => 'finalized',
            'catatan' => 'Final v1',
            'snapshot' => [
                'sop' => [
                    'bagian_tim_kerja' => 'Tim Statistik Sosial',
                    'nomor_sop' => 'SOP-SNAP-001',
                    'nama_sop' => 'SOP Snapshot Versi Satu',
                    'tgl_pembuatan' => '2026-01-01',
                    'tgl_revisi' => null,
                    'tgl_efektif' => '2026-01-02',
                    'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
                    'pengesah_nama' => 'Budi Santoso',
                    'pengesah_nip' => '19800101 200501 1 001',
                    'dasar_hukum' => ['Dasar Satu', 'Dasar Dua'],
                    'kualifikasi_pelaksana' => ['Kualifikasi Satu'],
                    'keterkaitan' => [],
                    'peralatan' => [],
                    'peringatan' => [],
                    'pencatatan_pendataan' => [],
                    'team_id' => $this->team->id,
                    'kategori' => 'reguler',
                    'status' => 'final',
                    'current_version' => 1,
                ],
                'executors' => [],
                'activities' => [],
            ],
        ]);

        $response = $this->actingAs($this->user)->get(route('sop.show.version', [
            'sop' => $sop,
            'version' => 1,
        ]));

        $response->assertOk();
        $html = $response->getContent();
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        $xpath = new DOMXPath($dom);

        $bottomTable = $xpath->query("//table[contains(@class,'sop-cover-bottom-table')]")->item(0);
        $this->assertNotNull($bottomTable);
        $this->assertSame(0, $xpath->query('.//ol | .//ul', $bottomTable)->length);

        $nums = $xpath->query(".//span[contains(@class,'sop-cover-list-num')]", $bottomTable);
        $this->assertSame(3, $nums->length);
        $this->assertSame('1.', trim($nums->item(0)->textContent));
        $this->assertSame('2.', trim($nums->item(1)->textContent));
        $this->assertSame('1.', trim($nums->item(2)->textContent));
    }

    public function test_cover_nama_sop_cell_has_no_truncation_classes_and_displays_full_text_for_30_80_140_220_chars(): void
    {
        foreach ([30, 80, 140, 220] as $len) {
            $nama = str_repeat('X', $len);
            $html = Blade::render('@include("sop.partials.cover", ["data" => $data])', [
                'data' => [
                    'bagian_tim_kerja' => 'Tim Statistik Sosial',
                    'nomor_sop' => 'SOP-001/BPS/2026',
                    'nama_sop' => $nama,
                    'tgl_pembuatan' => '2026-10-19',
                    'tgl_efektif' => '2026-11-01',
                    'dasar_hukum' => ['UU Statistik'],
                ],
            ]);

            $dom = new DOMDocument;
            @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
            $xpath = new DOMXPath($dom);

            $cell = $xpath->query("//div[contains(@class,'sop-meta-val-nama')]")->item(0);
            $this->assertNotNull($cell);
            $classAttr = $cell->getAttribute('class');
            $this->assertStringNotContainsString('truncate', $classAttr);
            $this->assertStringNotContainsString('ellipsis', $classAttr);
            $this->assertStringNotContainsString('nowrap', $classAttr);
            $this->assertStringNotContainsString('overflow-hidden', $classAttr);
            $this->assertStringContainsString(Cover::kelasNamaSop($nama), $classAttr);
            $this->assertSame($nama, trim($cell->textContent));
        }

        // Pastikan aturan CSS .sop-meta-val-nama di cover tidak memakai white-space: nowrap atau overflow: hidden
        $rawHtml = Blade::render('@include("sop.partials.cover", ["data" => ["nama_sop" => "Uji"]])');
        preg_match('/\.sop-meta-val-nama\s*\{([^}]*)\}/s', $rawHtml, $cssMatch);
        $this->assertNotEmpty($cssMatch);
        $this->assertStringNotContainsString('white-space: nowrap', $cssMatch[1]);
        $this->assertStringNotContainsString('overflow: hidden', $cssMatch[1]);
        $this->assertStringNotContainsString('text-overflow: ellipsis', $cssMatch[1]);
    }

    public function test_wizard_shows_yellow_warning_only_when_nama_sop_exceeds_220_chars(): void
    {
        $sop = Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->team->id,
            'kategori' => 'reguler',
            'status' => 'draft',
            'current_version' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('nama_sop', str_repeat('a', 220))
            ->assertDontSee('Nama SOP terlalu panjang untuk cover, sebaiknya diringkas')
            ->set('nama_sop', str_repeat('a', 221))
            ->assertSee('Nama SOP terlalu panjang untuk cover, sebaiknya diringkas');
    }

    public function test_detail_and_history_headers_have_line_clamp_and_separate_nowrap_button_group(): void
    {
        $longTitle = str_repeat('Disposisi Naskah Dinas Masuk dari Srikandi dan E-mail Resmi Instansi ', 4);
        $sop = Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $this->team->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'current_version' => 2,
            'nomor_sop' => 'SOP-001/BPS/2026',
            'nama_sop' => $longTitle,
            'bagian_tim_kerja' => 'Tim Statistik Sosial',
            'tgl_pembuatan' => '2026-10-19',
            'tgl_efektif' => '2026-11-01',
            'dasar_hukum' => ['UU Statistik'],
        ]);

        // 1. Detail SOP (/sop/{id})
        $detailResponse = $this->actingAs($this->user)->get(route('sop.show', $sop));
        $detailResponse->assertOk();
        $this->assertHeaderStructure($detailResponse->getContent(), $longTitle);

        // 2. Riwayat SOP (/sop/{id}/history)
        $historyResponse = $this->actingAs($this->user)->get(route('sop.show.history', $sop));
        $historyResponse->assertOk();
        $this->assertHeaderStructure($historyResponse->getContent(), 'Riwayat Revisi — '.$longTitle);
    }

    private function assertHeaderStructure(string $html, string $expectedTitle): void
    {
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        $xpath = new DOMXPath($dom);

        $h1 = $xpath->query('//h1')->item(0);
        $this->assertNotNull($h1);
        $this->assertStringContainsString('line-clamp-3', $h1->getAttribute('class'));
        $this->assertSame($expectedTitle, $h1->getAttribute('title'));

        $actionsGroup = $xpath->query('//*[@data-sop-header-actions]')->item(0);
        $this->assertNotNull($actionsGroup);
        $this->assertStringContainsString('whitespace-nowrap', $actionsGroup->getAttribute('class'));
        $this->assertStringContainsString('shrink-0', $actionsGroup->getAttribute('class'));

        // Pastikan h1 tidak berada di dalam kelompok tombol aksi
        $this->assertSame(0, $xpath->query('.//h1', $actionsGroup)->length);
    }
}
