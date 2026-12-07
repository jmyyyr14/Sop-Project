<?php

namespace Tests\Feature;

use App\Livewire\Sop\SopIndex;
use App\Livewire\Sop\Wizard;
use App\Models\Sop;
use App\Models\Team;
use App\Models\User;
use App\Services\SopRevisionService;
use DOMDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Tests\TestCase;

class CoverOptionalListsAndFlatTableTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Team $teamA;

    protected Team $teamB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->teamA = Team::create([
            'nama' => 'Tim Statistik Sosial',
            'jenis' => 'teknis',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $this->teamB = Team::create([
            'nama' => 'Tim Statistik Produksi',
            'jenis' => 'teknis',
            'urutan' => 2,
            'aktif' => true,
        ]);
    }

    /**
     * (a) Form cover dengan 5 daftar kosong lolos validasi langkah 1 dan finalisasi langkah 4;
     * Dasar Hukum kosong ditolak.
     */
    public function test_cover_optional_lists_pass_validation_and_finalize_while_empty_dasar_hukum_is_rejected(): void
    {
        $sop = Sop::create([
            'user_id' => $this->admin->id,
            'status' => 'draft',
            'current_version' => 1,
            'team_id' => $this->teamA->id,
            'kategori' => 'reguler',
        ]);

        // 1. Uji Dasar Hukum kosong ditolak pada langkah 1
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('team_id', $this->teamA->id)
            ->set('bagian_tim_kerja', 'Tim Statistik Sosial')
            ->set('nomor_sop', 'SOP-001/TEST/2026')
            ->set('nama_sop', 'SOP Uji Cover')
            ->set('tgl_pembuatan', '2026-10-19')
            ->set('tgl_revisi', '2026-10-19')
            ->set('tgl_efektif', '2026-11-01')
            ->set('pengesah_jabatan', 'Kepala BPS Kabupaten Bangka Barat')
            ->set('pengesah_nama', 'Budi Santoso')
            ->set('pengesah_nip', '19800101 200501 1 001')
            ->set('dasar_hukum', [])
            ->call('nextStep')
            ->assertHasErrors(['dasar_hukum'])
            ->assertSet('step', 1);

        // 2. Uji Dasar Hukum terisi tapi 5 daftar cover lainnya kosong lolos langkah 1
        $component = Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $sop])
            ->set('team_id', $this->teamA->id)
            ->set('bagian_tim_kerja', 'Tim Statistik Sosial')
            ->set('nomor_sop', 'SOP-001/TEST/2026')
            ->set('nama_sop', 'SOP Uji Cover 5 Daftar Kosong')
            ->set('tgl_pembuatan', '2026-10-19')
            ->set('tgl_revisi', '2026-10-19')
            ->set('tgl_efektif', '2026-11-01')
            ->set('pengesah_jabatan', 'Kepala BPS Kabupaten Bangka Barat')
            ->set('pengesah_nama', 'Budi Santoso')
            ->set('pengesah_nip', '19800101 200501 1 001')
            ->set('dasar_hukum', ['UU No. 16 Tahun 1997 tentang Statistik'])
            ->set('kualifikasi_pelaksana', [])
            ->set('keterkaitan', [])
            ->set('peralatan', [])
            ->set('peringatan', [])
            ->set('pencatatan_pendataan', [])
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('showEmptyCoverModal', true)
            ->call('proceedWithoutFillingCover')
            ->assertSet('step', 2);

        // Setup pelaksana di langkah 2
        $component->set('executors', [
            ['id' => null, 'temp_id' => 'e1', 'nama' => 'Petugas Pelaksana', 'urutan' => 1],
        ])->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('step', 3);

        // Setup aktivitas di langkah 3
        $component->call('fillSampleActivities')
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('step', 4);

        // Finalisasi pada langkah 4
        $component->call('finalize');

        $sop->refresh();
        $this->assertEquals('final', $sop->status);
        $this->assertEquals(['UU No. 16 Tahun 1997 tentang Statistik'], $sop->dasar_hukum);
        $this->assertEquals([], $sop->kualifikasi_pelaksana);
        $this->assertEquals([], $sop->keterkaitan);
        $this->assertEquals([], $sop->peralatan);
        $this->assertEquals([], $sop->peringatan);
        $this->assertEquals([], $sop->pencatatan_pendataan);
    }

    /**
     * (b) HTML cover (route preview atau view cover) dengan daftar kosong memuat
     * header "KUALIFIKASI PELAKSANA:" tapi tidak memuat "<ol>", "1.", atau "......";
     * bila ada isi, memuat butir.
     */
    public function test_cover_html_renders_empty_boxes_without_ol_or_dots_and_renders_items_when_filled(): void
    {
        // 1. Data dengan 5 daftar kosong
        $emptyData = [
            'bagian_tim_kerja' => 'Tim Statistik Sosial',
            'nomor_sop' => 'SOP-001/TEST/2026',
            'nama_sop' => 'SOP Layanan Statistik',
            'tgl_pembuatan' => '2026-10-19',
            'tgl_revisi' => '2026-10-19',
            'tgl_efektif' => '2026-11-01',
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'pengesah_nama' => 'Budi Santoso',
            'pengesah_nip' => '19800101 200501 1 001',
            'dasar_hukum' => ['UU No. 16 Tahun 1997 tentang Statistik'],
            'kualifikasi_pelaksana' => [],
            'keterkaitan' => [],
            'peralatan' => [],
            'peringatan' => [],
            'pencatatan_pendataan' => [],
        ];

        $renderedEmpty = Blade::render(
            '@include("sop.partials.cover", ["data" => $data])',
            ['data' => $emptyData]
        );

        // Header tetap tampil
        $this->assertStringContainsString('KUALIFIKASI PELAKSANA:', $renderedEmpty);
        $this->assertStringContainsString('KETERKAITAN:', $renderedEmpty);
        $this->assertStringContainsString('PERALATAN / PERLENGKAPAN:', $renderedEmpty);
        $this->assertStringContainsString('PERINGATAN:', $renderedEmpty);
        $this->assertStringContainsString('PENCATATAN DAN PENDATAAN:', $renderedEmpty);
        $this->assertStringContainsString('DASAR HUKUM:', $renderedEmpty);

        // Dasar hukum ada isi dan bernomor
        $this->assertStringContainsString('UU No. 16 Tahun 1997 tentang Statistik', $renderedEmpty);

        // Ambil bagian tabel 6 kotak bawah via DOMDocument agar div bersarang terdeteksi akurat
        $domEmpty = new DOMDocument;
        @$domEmpty->loadHTML('<?xml encoding="utf-8" ?>'.$renderedEmpty);
        $xpathEmpty = new \DOMXPath($domEmpty);

        $kualifikasiNodes = $xpathEmpty->query("//div[contains(@class,'sop-cover-box-header') and contains(normalize-space(.), 'KUALIFIKASI PELAKSANA:')]/following-sibling::div[contains(@class,'sop-cover-box-body')]");
        $this->assertGreaterThan(0, $kualifikasiNodes->length);
        $kualifikasiBody = trim($domEmpty->saveHTML($kualifikasiNodes->item(0)));
        $kualifikasiInner = trim($kualifikasiNodes->item(0)->textContent);
        $this->assertEmpty($kualifikasiInner, 'Body Kualifikasi Pelaksana harus benar-benar kosong');
        $this->assertStringNotContainsString('<ol>', $kualifikasiBody);
        $this->assertStringNotContainsString('1.', $kualifikasiBody);
        $this->assertStringNotContainsString('......', $kualifikasiBody);

        // Cek Peralatan kosong
        $peralatanNodes = $xpathEmpty->query("//div[contains(@class,'sop-cover-box-header') and contains(normalize-space(.), 'PERALATAN / PERLENGKAPAN:')]/following-sibling::div[contains(@class,'sop-cover-box-body')]");
        $this->assertGreaterThan(0, $peralatanNodes->length);
        $peralatanBody = trim($domEmpty->saveHTML($peralatanNodes->item(0)));
        $peralatanInner = trim($peralatanNodes->item(0)->textContent);
        $this->assertEmpty($peralatanInner, 'Body Peralatan harus benar-benar kosong');
        $this->assertStringNotContainsString('<ol>', $peralatanBody);
        $this->assertStringNotContainsString('......', $peralatanBody);

        // 2. Data dengan isi pada kualifikasi_pelaksana
        $filledData = $emptyData;
        $filledData['kualifikasi_pelaksana'] = ['Pendidikan minimal D3/S1', 'Memahami metodologi survei'];
        $renderedFilled = Blade::render(
            '@include("sop.partials.cover", ["data" => $data])',
            ['data' => $filledData]
        );

        $domFilled = new DOMDocument;
        @$domFilled->loadHTML('<?xml encoding="utf-8" ?>'.$renderedFilled);
        $xpathFilled = new \DOMXPath($domFilled);
        $kualifikasiFilledNodes = $xpathFilled->query("//div[contains(@class,'sop-cover-box-header') and contains(normalize-space(.), 'KUALIFIKASI PELAKSANA:')]/following-sibling::div[contains(@class,'sop-cover-box-body')]");
        $this->assertGreaterThan(0, $kualifikasiFilledNodes->length);
        $kualifikasiFilledBody = trim($domFilled->saveHTML($kualifikasiFilledNodes->item(0)));
        $this->assertStringNotContainsString('<ol>', $kualifikasiFilledBody);
        $this->assertStringContainsString('1.', $kualifikasiFilledBody);
        $this->assertStringContainsString('2.', $kualifikasiFilledBody);
        $this->assertStringContainsString('Pendidikan minimal D3/S1', $kualifikasiFilledBody);
        $this->assertStringContainsString('Memahami metodologi survei', $kualifikasiFilledBody);
    }

    /**
     * (c) Snapshot dan versi lama dengan field null tetap render tanpa error.
     */
    public function test_snapshots_and_old_versions_with_null_fields_render_without_error(): void
    {
        $sop = Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => $this->teamA->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'current_version' => 1,
            'nomor_sop' => 'SOP-NULL-TEST',
            'nama_sop' => 'SOP Versi Lama Field Null',
            'dasar_hukum' => ['Dasar Hukum Utama'],
            'kualifikasi_pelaksana' => null,
            'keterkaitan' => null,
            'peralatan' => null,
            'peringatan' => null,
            'pencatatan_pendataan' => null,
        ]);

        // Simpan revisi dengan snapshot manual di mana field cover berisi null
        $snapshotWithNulls = [
            'sop' => [
                'bagian_tim_kerja' => 'Tim Statistik Sosial',
                'nomor_sop' => 'SOP-NULL-TEST',
                'nama_sop' => 'SOP Versi Lama Field Null',
                'tgl_pembuatan' => '2026-01-01',
                'tgl_revisi' => '2026-01-01',
                'tgl_efektif' => '2026-01-02',
                'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
                'pengesah_nama' => null,
                'pengesah_nip' => null,
                'dasar_hukum' => null,
                'kualifikasi_pelaksana' => null,
                'keterkaitan' => null,
                'peralatan' => null,
                'peringatan' => null,
                'pencatatan_pendataan' => null,
                'team_id' => $this->teamA->id,
                'kategori' => 'reguler',
                'status' => 'final',
                'current_version' => 1,
            ],
            'executors' => [],
            'activities' => [],
        ];

        $sop->revisions()->create([
            'user_id' => $this->admin->id,
            'version' => 1,
            'action' => 'finalized',
            'catatan' => 'Versi lama dibuat',
            'snapshot' => $snapshotWithNulls,
        ]);

        // 1. Hydrate model dari snapshot dengan field null
        $hydrated = SopRevisionService::hydrateFromSnapshot($snapshotWithNulls, $sop);
        $this->assertInstanceOf(Sop::class, $hydrated);
        $this->assertEquals([], $hydrated->kualifikasi_pelaksana);
        $this->assertEquals([], $hydrated->dasar_hukum);

        // 2. Render view cover dengan model yang di-hydrate
        $renderedCover = Blade::render(
            '@include("sop.partials.cover", ["data" => $data])',
            ['data' => $hydrated]
        );
        $this->assertStringContainsString('KUALIFIKASI PELAKSANA:', $renderedCover);
        $this->assertStringContainsString('SOP Versi Lama Field Null', $renderedCover);

        // 3. Kunjungi route detail versi lama /sop/{id}/version/1
        $response = $this->actingAs($this->admin)->get(route('sop.show.version', [
            'sop' => $sop,
            'version' => 1,
        ]));
        $response->assertOk();
        $response->assertSee('SOP Versi Lama Field Null');
        $response->assertSee('KUALIFIKASI PELAKSANA:');
    }

    /**
     * (d) /sop?kategori=reguler menampilkan tabel datar dengan SOP dari beberapa tim berbeda dan kolom "Tim";
     * /sop?kategori=reguler&tim={id} hanya menampilkan tim itu tanpa kolom "Tim";
     * ?tim=none menampilkan SOP tanpa tim.
     */
    public function test_flat_table_filters_and_team_column_visibility(): void
    {
        $sopTeamA = Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => $this->teamA->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'current_version' => 1,
            'nomor_sop' => 'SOP-TEAM-A',
            'nama_sop' => 'SOP Tim A Sosial',
            'tgl_pembuatan' => now(),
        ]);

        $sopTeamB = Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => $this->teamB->id,
            'kategori' => 'reguler',
            'status' => 'draft',
            'current_version' => 1,
            'nomor_sop' => 'SOP-TEAM-B',
            'nama_sop' => 'SOP Tim B Produksi',
            'tgl_pembuatan' => now(),
        ]);

        $sopUnassigned = Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => null,
            'kategori' => 'reguler',
            'status' => 'draft',
            'current_version' => 1,
            'nomor_sop' => 'SOP-UNASSIGNED',
            'nama_sop' => 'SOP Tanpa Tim Flat',
            'tgl_pembuatan' => now(),
        ]);

        // 1. Tampilan "Semua Tim" (default): tabel datar, memuat SOP semua tim dan kolom Tim
        $responseAll = Livewire::actingAs($this->admin)
            ->test(SopIndex::class)
            ->set('kategori', 'reguler')
            ->set('tim', '');

        $htmlAll = $responseAll->html();
        $this->assertStringContainsString('Semua SOP (3)', $htmlAll);
        $this->assertStringContainsString('SOP-TEAM-A', $htmlAll);
        $this->assertStringContainsString('SOP-TEAM-B', $htmlAll);
        $this->assertStringContainsString('SOP-UNASSIGNED', $htmlAll);
        $this->assertStringContainsString('>Tim<', $htmlAll); // Header Tim
        $this->assertStringContainsString('Statistik Sosial', $htmlAll);
        $this->assertStringContainsString('Statistik Produksi', $htmlAll);
        $this->assertStringContainsString('Belum ada tim', $htmlAll);

        // 2. Tampilan Filter Tim A (?tim={id}): hanya SOP Tim A, tanpa kolom Tim
        $responseTeamA = Livewire::actingAs($this->admin)
            ->test(SopIndex::class)
            ->set('kategori', 'reguler')
            ->set('tim', (string) $this->teamA->id);

        $htmlTeamA = $responseTeamA->html();
        $this->assertStringContainsString('SOP Tim Statistik Sosial (1)', $htmlTeamA);
        $this->assertStringContainsString('SOP-TEAM-A', $htmlTeamA);
        $this->assertStringNotContainsString('SOP-TEAM-B', $htmlTeamA);
        $this->assertStringNotContainsString('SOP-UNASSIGNED', $htmlTeamA);
        $this->assertStringNotContainsString('>Tim<', $htmlTeamA); // Kolom Tim tidak ada

        // 3. Tampilan Filter Belum Ada Tim (?tim=none): hanya SOP unassigned
        $responseNone = Livewire::actingAs($this->admin)
            ->test(SopIndex::class)
            ->set('kategori', 'reguler')
            ->set('tim', 'none');

        $htmlNone = $responseNone->html();
        $this->assertStringContainsString('SOP Belum Ada Tim (1)', $htmlNone);
        $this->assertStringContainsString('SOP-UNASSIGNED', $htmlNone);
        $this->assertStringNotContainsString('SOP-TEAM-A', $htmlNone);
        $this->assertStringNotContainsString('SOP-TEAM-B', $htmlNone);
    }

    /**
     * (e) Jumlah sel header (th) sama dengan jumlah sel baris (td) di kedua tampilan
     * (Semua Tim = 8 sel, Tim Tertentu / None = 7 sel).
     */
    public function test_header_and_row_cell_counts_match_in_both_views(): void
    {
        Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => $this->teamA->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'current_version' => 1,
            'nomor_sop' => 'SOP-TH-TD-A',
            'nama_sop' => 'SOP Uji TH TD Tim A',
            'tgl_pembuatan' => now(),
        ]);

        Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => null,
            'kategori' => 'reguler',
            'status' => 'draft',
            'current_version' => 1,
            'nomor_sop' => 'SOP-TH-TD-NONE',
            'nama_sop' => 'SOP Uji TH TD Tanpa Tim',
            'tgl_pembuatan' => now(),
        ]);

        // 1. Semua Tim (Harus 8 th dan 8 td per baris)
        $htmlAll = Livewire::actingAs($this->admin)
            ->test(SopIndex::class)
            ->set('kategori', 'reguler')
            ->set('tim', '')
            ->html();

        $this->assertTableStructureMatches($htmlAll, 8, 'Semua Tim');

        // 2. Tim Tertentu (Harus 7 th dan 7 td per baris)
        $htmlTeamA = Livewire::actingAs($this->admin)
            ->test(SopIndex::class)
            ->set('kategori', 'reguler')
            ->set('tim', (string) $this->teamA->id)
            ->html();

        $this->assertTableStructureMatches($htmlTeamA, 7, 'Tim Spesifik');

        // 3. Tim None (Harus 7 th dan 7 td per baris)
        $htmlNone = Livewire::actingAs($this->admin)
            ->test(SopIndex::class)
            ->set('kategori', 'reguler')
            ->set('tim', 'none')
            ->html();

        $this->assertTableStructureMatches($htmlNone, 7, 'Tim None');
    }

    /**
     * Verifikasi pembersihan tombol ganda, tombol header kontekstual, dan format tanggal d M Y.
     */
    public function test_header_create_button_is_contextual_and_card_headers_have_no_create_button(): void
    {
        $sop = Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => $this->teamA->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'current_version' => 1,
            'nomor_sop' => 'SOP-CTX-001',
            'nama_sop' => 'SOP Uji Kontekstual',
            'tgl_pembuatan' => '2026-11-04',
        ]);

        // 1. Tab Reguler Semua Tim
        $responseAll = Livewire::actingAs($this->admin)
            ->test(SopIndex::class)
            ->set('kategori', 'reguler')
            ->set('tim', '');

        $htmlAll = $responseAll->html();

        // Tombol Buat SOP Baru ada di header halaman
        $this->assertStringContainsString('Buat SOP Baru', $htmlAll);
        $this->assertStringContainsString('href="'.route('sop.create', ['kategori' => 'reguler']).'"', $htmlAll);

        // Header kartu tabel TIDAK memuat tombol "Buat SOP"
        preg_match('/<div class="p-4 border-b border-line bg-surface-2 flex items-center justify-between">(.*?)<\/div>/s', $htmlAll, $cardHeaderMatch);
        $this->assertNotEmpty($cardHeaderMatch);
        $this->assertStringNotContainsString('Buat SOP', $cardHeaderMatch[1]);

        // Tanggal diformat 04 Nov 2026
        $this->assertStringContainsString('04 Nov 2026', $htmlAll);

        // Colgroup memuat persen No 4%, Nomor SOP 18% (min-w-[190px]), Nama SOP 23%, Tim 19%, Tgl Pembuatan 12%, Versi 6%, Status 8%, Aksi 10%
        $this->assertStringContainsString('w-[4%]', $htmlAll);
        $this->assertStringContainsString('w-[18%]', $htmlAll);
        $this->assertStringContainsString('min-w-[190px]', $htmlAll);
        $this->assertStringContainsString('w-[23%]', $htmlAll);
        $this->assertStringContainsString('w-[19%]', $htmlAll);
        $this->assertStringContainsString('w-[12%]', $htmlAll);
        $this->assertStringContainsString('w-[6%]', $htmlAll);
        $this->assertStringContainsString('w-[8%]', $htmlAll);
        $this->assertStringContainsString('w-[10%]', $htmlAll);

        // 2. Tab Reguler dengan Tim Terpilih (?tim={id})
        $responseTeamA = Livewire::actingAs($this->admin)
            ->test(SopIndex::class)
            ->set('kategori', 'reguler')
            ->set('tim', (string) $this->teamA->id);

        $htmlTeamA = $responseTeamA->html();

        // Tombol di header halaman mengarah ke route('sop.create', ['kategori' => 'reguler', 'tim' => {id}])
        $this->assertStringContainsString(e(route('sop.create', ['kategori' => 'reguler', 'tim' => (string) $this->teamA->id])), $htmlTeamA);

        // Header kartu tabel tim tetap TIDAK memuat tombol buat
        preg_match('/<div class="p-4 border-b border-line bg-surface-2 flex items-center justify-between">(.*?)<\/div>/s', $htmlTeamA, $cardHeaderTeamMatch);
        $this->assertNotEmpty($cardHeaderTeamMatch);
        $this->assertStringNotContainsString('Buat SOP', $cardHeaderTeamMatch[1]);

        // 3. Tab Inovasi
        Sop::create([
            'user_id' => $this->admin->id,
            'team_id' => null,
            'kategori' => 'inovasi',
            'status' => 'draft',
            'current_version' => 1,
            'nomor_sop' => 'SOP-INOVASI-001',
            'nama_sop' => 'SOP Uji Inovasi',
            'bagian_tim_kerja' => 'Tim Terobosan Baru',
            'tgl_pembuatan' => '2026-11-04',
        ]);

        $responseInovasi = Livewire::actingAs($this->admin)
            ->test(SopIndex::class)
            ->set('kategori', 'inovasi');

        $htmlInovasi = $responseInovasi->html();

        // Tombol di header halaman mengarah ke ?kategori=inovasi
        $this->assertStringContainsString('href="'.route('sop.create', ['kategori' => 'inovasi']).'"', $htmlInovasi);

        // Header kartu tabel inovasi TIDAK memuat tombol "Buat SOP Inovasi"
        preg_match('/<div class="p-4 border-b border-line bg-warning-bg flex items-center justify-between">(.*?)<\/div>/s', $htmlInovasi, $cardHeaderInovasiMatch);
        $this->assertNotEmpty($cardHeaderInovasiMatch);
        $this->assertStringNotContainsString('Buat SOP', $cardHeaderInovasiMatch[1]);
    }

    /**
     * Uji fitur Reset Filter, chip filter aktif per butir, dan pembersihan state ketika semua default.
     */
    public function test_reset_filter_resets_all_filters_to_default_and_clears_active_filters_bar(): void
    {
        $component = Livewire::actingAs($this->admin)
            ->test(SopIndex::class)
            ->set('sortBy', 'oldest')
            ->set('filterStatus', 'draft')
            ->set('search', 'abc');

        // Pastikan baris filter aktif tampil dengan chip masing-masing
        $htmlFiltered = $component->html();
        $this->assertStringContainsString('Filter aktif:', $htmlFiltered);
        $this->assertStringContainsString('Cari: "abc"', $htmlFiltered);
        $this->assertStringContainsString('Status: Draft', $htmlFiltered);
        $this->assertStringContainsString('Urut: Terlama', $htmlFiltered);
        $this->assertStringContainsString('Reset Filter', $htmlFiltered);

        // Uji hapus satu chip lewat resetSearch()
        $component->call('resetSearch');
        $this->assertEquals('', $component->get('search'));
        $this->assertStringNotContainsString('Cari: "abc"', $component->html());

        // Uji hapus chip status lewat resetStatus()
        $component->call('resetStatus');
        $this->assertEquals('', $component->get('filterStatus'));
        $this->assertStringNotContainsString('Status: Draft', $component->html());

        // Set lagi beberapa filter, lalu panggil resetFilter()
        $component->set('sortBy', 'oldest')
            ->set('filterStatus', 'final')
            ->set('search', 'tes')
            ->call('resetFilter');

        // Semua kembali default
        $this->assertEquals('', $component->get('search'));
        $this->assertEquals('', $component->get('filterStatus'));
        $this->assertEquals('latest', $component->get('sortBy'));

        // Baris filter aktif dan tombol reset filter tidak tampil sama sekali ketika default
        $htmlClean = $component->html();
        $this->assertStringNotContainsString('Filter aktif:', $htmlClean);
        $this->assertStringNotContainsString('Reset Filter', $htmlClean);
    }

    private function assertTableStructureMatches(string $html, int $expectedCount, string $label): void
    {
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        $tables = $dom->getElementsByTagName('table');
        $this->assertGreaterThan(0, $tables->count(), "Tabel tidak ditemukan pada {$label}");

        $table = $tables->item(0);
        $theads = $table->getElementsByTagName('thead');
        $this->assertGreaterThan(0, $theads->count(), "Thead tidak ditemukan pada {$label}");

        $thList = $theads->item(0)->getElementsByTagName('th');
        $this->assertEquals($expectedCount, $thList->count(), "Jumlah <th> pada {$label} tidak cocok.");

        $tbodies = $table->getElementsByTagName('tbody');
        $this->assertGreaterThan(0, $tbodies->count(), "Tbody tidak ditemukan pada {$label}");

        $rows = $tbodies->item(0)->getElementsByTagName('tr');
        $this->assertGreaterThan(0, $rows->count(), "Baris <tr> tidak ditemukan pada {$label}");

        foreach ($rows as $rowIndex => $row) {
            $tdList = $row->getElementsByTagName('td');
            $this->assertEquals(
                $expectedCount,
                $tdList->count(),
                "Baris ke-{$rowIndex} pada {$label} memiliki {$tdList->count()} <td>, diharapkan {$expectedCount} <td>."
            );
        }
    }
}
