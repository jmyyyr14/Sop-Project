<?php

namespace Tests\Unit\Services;

use App\Models\Sop;
use App\Services\SopPaginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SopOffPageConnectorTest extends TestCase
{
    use RefreshDatabase;

    protected SopPaginator $paginator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->paginator = new SopPaginator(config('sop_layout'));
    }

    /**
     * Helper to create executors array.
     */
    protected function getSampleExecutors(): array
    {
        return [
            ['id' => 1, 'nama' => 'Staff Pelaksana'],
            ['id' => 2, 'nama' => 'Ketua Tim'],
            ['id' => 3, 'nama' => 'Kasubbag Umum'],
        ];
    }

    /**
     * (a) Panah dari halaman 1 ke halaman 2 menghasilkan tepat satu konektor keluar
     *     dan satu konektor masuk berlabel sama.
     */
    public function test_arrow_from_page_1_to_page_2_produces_matching_out_and_in_connectors(): void
    {
        $sop = Sop::factory()->create();
        $executors = $this->getSampleExecutors();

        // 10 activities: sequentially connected. At ~18mm each + 22mm thead, 8-9 fit on page 1, 1-2 on page 2
        $activities = [];
        for ($i = 1; $i <= 10; $i++) {
            $activities[] = [
                'id' => $i,
                'urutan' => $i,
                'uraian' => "Aktivitas $i",
                'executor_id' => ($i % 3) + 1,
                'shape' => ($i === 1) ? 'start_end' : (($i === 10) ? 'start_end' : 'process'),
                'next_activity_id' => ($i < 10) ? ($i + 1) : null,
                'input' => '',
                'waktu' => '',
                'output' => '',
                'keterangan' => '',
            ];
        }

        $result = $this->paginator->paginate($sop, $executors, $activities);

        $this->assertGreaterThanOrEqual(2, $result['total_pages'], 'Harus menghasilkan minimal 2 halaman');

        // Check page 1 has outgoing connector
        $page1 = $result['pages'][0];
        $page2 = $result['pages'][1];

        $page1OutConnectors = [];
        foreach ($page1['rows'] as $row) {
            if ($row['type'] === 'connector' && ($row['connector_direction'] ?? '') === 'out') {
                foreach ($row['connectors'] as $c) {
                    $page1OutConnectors[] = $c;
                }
            }
        }

        $page2InConnectors = [];
        foreach ($page2['rows'] as $row) {
            if ($row['type'] === 'connector' && ($row['connector_direction'] ?? '') === 'in') {
                foreach ($row['connectors'] as $c) {
                    $page2InConnectors[] = $c;
                }
            }
        }

        $this->assertCount(1, $page1OutConnectors, 'Halaman 1 harus punya tepat satu konektor keluar');
        $this->assertCount(1, $page2InConnectors, 'Halaman 2 harus punya tepat satu konektor masuk');

        $this->assertEquals('A', $page1OutConnectors[0]['label']);
        $this->assertEquals('A', $page2InConnectors[0]['label']);
        $this->assertEquals($page1OutConnectors[0]['label'], $page2InConnectors[0]['label']);
    }

    /**
     * (b) Cabang Ya dan Tidak yang sama-sama menyeberang menghasilkan dua label berbeda (A dan B).
     */
    public function test_decision_branches_crossing_page_produce_two_distinct_labels_a_and_b(): void
    {
        $sop = Sop::factory()->create();
        $executors = $this->getSampleExecutors();

        // 7 processes on page 1, activity 8 is a decision on page 1
        // branching to activity 9 (Ya) and activity 10 (Tidak) on page 2
        $activities = [];
        for ($i = 1; $i <= 7; $i++) {
            $activities[] = [
                'id' => $i,
                'urutan' => $i,
                'uraian' => "Aktivitas $i",
                'executor_id' => 1,
                'shape' => ($i === 1) ? 'start_end' : 'process',
                'next_activity_id' => $i + 1,
                'input' => '',
                'waktu' => '',
                'output' => '',
                'keterangan' => '',
            ];
        }

        // Activity 8: Decision
        $activities[] = [
            'id' => 8,
            'urutan' => 8,
            'uraian' => 'Keputusan Uji',
            'executor_id' => 1,
            'shape' => 'decision',
            'yes_activity_id' => 9,
            'no_activity_id' => 10,
            'input' => '',
            'waktu' => '',
            'output' => '',
            'keterangan' => '',
        ];

        // Activities 9 and 10 on page 2
        $activities[] = [
            'id' => 9,
            'urutan' => 9,
            'uraian' => 'Aktivitas Ya dengan uraian yang cukup panjang agar tingginya di atas 20mm sehingga tidak muat di halaman 1 bersama 8 aktivitas sebelumnya',
            'executor_id' => 2,
            'shape' => 'process',
            'next_activity_id' => null,
            'input' => '',
            'waktu' => '',
            'output' => '',
            'keterangan' => '',
        ];
        $activities[] = [
            'id' => 10,
            'urutan' => 10,
            'uraian' => 'Aktivitas Tidak',
            'executor_id' => 3,
            'shape' => 'start_end',
            'next_activity_id' => null,
            'input' => '',
            'waktu' => '',
            'output' => '',
            'keterangan' => '',
        ];

        $result = $this->paginator->paginate($sop, $executors, $activities);

        $this->assertGreaterThanOrEqual(2, $result['total_pages']);

        $page1 = $result['pages'][0];
        $page1Out = [];
        foreach ($page1['rows'] as $row) {
            if ($row['type'] === 'connector' && ($row['connector_direction'] ?? '') === 'out') {
                foreach ($row['connectors'] as $c) {
                    $page1Out[] = $c;
                }
            }
        }

        $this->assertCount(2, $page1Out, 'Harus ada 2 konektor keluar di halaman 1');

        $labels = array_column($page1Out, 'label');
        $this->assertContains('A', $labels);
        $this->assertContains('B', $labels);

        // Branch Ya should get 'A', Tidak should get 'B'
        $yaConn = collect($page1Out)->firstWhere('branch_label', 'Ya');
        $tidakConn = collect($page1Out)->firstWhere('branch_label', 'Tidak');

        $this->assertNotNull($yaConn);
        $this->assertNotNull($tidakConn);
        $this->assertEquals('A', $yaConn['label']);
        $this->assertEquals('B', $tidakConn['label']);
    }

    /**
     * (c) Loop mundur dari halaman 3 ke halaman 1 menghasilkan konektor keluar di halaman 3 dan masuk di halaman 1.
     */
    public function test_backward_loop_from_page_3_to_page_1_produces_out_on_page_3_and_in_on_page_1(): void
    {
        $sop = Sop::factory()->create();
        $executors = $this->getSampleExecutors();

        // 22 activities to definitely span 3 pages (~8 per page)
        $activities = [];
        for ($i = 1; $i <= 22; $i++) {
            $isDecision = ($i === 20);
            $activities[] = [
                'id' => $i,
                'urutan' => $i,
                'uraian' => "Aktivitas $i",
                'executor_id' => ($i % 3) + 1,
                'shape' => ($i === 1) ? 'start_end' : ($isDecision ? 'decision' : (($i === 22) ? 'start_end' : 'process')),
                'next_activity_id' => $isDecision ? null : ($i < 22 ? $i + 1 : null),
                'yes_activity_id' => $isDecision ? 21 : null,
                'no_activity_id' => $isDecision ? 2 : null, // Loop back to activity 2 on page 1!
                'input' => '',
                'waktu' => '',
                'output' => '',
                'keterangan' => '',
            ];
        }

        $result = $this->paginator->paginate($sop, $executors, $activities);

        $this->assertGreaterThanOrEqual(3, $result['total_pages'], 'Harus menghasilkan minimal 3 halaman');

        $page1 = $result['pages'][0];
        $page3 = $result['pages'][2];

        // Page 3 must have an outgoing connector for the loop back to activity 2
        $page3LoopOut = null;
        foreach ($page3['rows'] as $row) {
            foreach ($row['connectors'] ?? [] as $c) {
                if ((int) ($c['target_act_idx'] ?? -1) === 1 || (string) ($c['target_activity_id'] ?? '') === '2') {
                    if (($c['arah'] ?? '') === 'out') {
                        $page3LoopOut = $c;
                        break 2;
                    }
                }
            }
        }

        $this->assertNotNull($page3LoopOut, 'Halaman 3 harus memiliki konektor keluar untuk loop ke aktivitas 2');
        $this->assertFalse($page3LoopOut['is_inline'] ?? true, 'Konektor keluar loop harus berada di baris konektor tepi halaman');

        // Page 1 must have an incoming connector with the matching label
        $page1LoopIn = null;
        foreach ($page1['rows'] as $row) {
            foreach ($row['connectors'] ?? [] as $c) {
                if (($c['label'] ?? '') === $page3LoopOut['label'] && ($c['arah'] ?? '') === 'in') {
                    $page1LoopIn = $c;
                    break 2;
                }
            }
        }

        $this->assertNotNull($page1LoopIn, 'Halaman 1 harus memiliki konektor masuk dengan label yang cocok dari Halaman 3');
        $this->assertFalse($page1LoopIn['is_inline'] ?? true, 'Konektor masuk loop harus berada di baris konektor tepi halaman');
        $this->assertEquals($page3LoopOut['label'], $page1LoopIn['label']);
    }

    /**
     * (d) Panah dalam satu halaman tidak menghasilkan konektor.
     */
    public function test_arrows_within_same_page_do_not_produce_connectors(): void
    {
        $sop = Sop::factory()->create();
        $executors = $this->getSampleExecutors();

        // 4 short activities: easily fits on 1 page
        $activities = [];
        for ($i = 1; $i <= 4; $i++) {
            $activities[] = [
                'id' => $i,
                'urutan' => $i,
                'uraian' => "Aktivitas $i",
                'executor_id' => 1,
                'shape' => ($i === 1) ? 'start_end' : (($i === 4) ? 'start_end' : 'process'),
                'next_activity_id' => ($i < 4) ? ($i + 1) : null,
                'input' => '',
                'waktu' => '',
                'output' => '',
                'keterangan' => '',
            ];
        }

        $result = $this->paginator->paginate($sop, $executors, $activities);

        $this->assertEquals(1, $result['total_pages']);

        $page1 = $result['pages'][0];
        $connectorRows = array_filter($page1['rows'], fn ($r) => $r['type'] === 'connector');
        $this->assertEmpty($connectorRows, 'Halaman tunggal tidak boleh memiliki baris konektor');
    }

    /**
     * (e) Label unik dan setiap label punya tepat satu keluar dan satu masuk.
     */
    public function test_all_labels_are_unique_and_each_has_exactly_one_out_and_one_in(): void
    {
        $sop = Sop::factory()->create();
        $executors = $this->getSampleExecutors();

        // 18 activities with a few jumps across pages
        $activities = [];
        for ($i = 1; $i <= 18; $i++) {
            $isDecision = ($i === 7 || $i === 14);
            $activities[] = [
                'id' => $i,
                'urutan' => $i,
                'uraian' => "Aktivitas $i",
                'executor_id' => ($i % 3) + 1,
                'shape' => ($i === 1) ? 'start_end' : ($isDecision ? 'decision' : (($i === 18) ? 'start_end' : 'process')),
                'next_activity_id' => $isDecision ? null : ($i < 18 ? $i + 1 : null),
                'yes_activity_id' => $isDecision ? ($i + 1) : null,
                'no_activity_id' => $isDecision ? ($i + 3) : null,
                'input' => '',
                'waktu' => '',
                'output' => '',
                'keterangan' => '',
            ];
        }

        $result = $this->paginator->paginate($sop, $executors, $activities);

        $outLabels = [];
        $inLabels = [];

        foreach ($result['pages'] as $page) {
            foreach ($page['rows'] as $row) {
                foreach ($row['connectors'] ?? [] as $c) {
                    if ($c['arah'] === 'out') {
                        $outLabels[] = $c['label'];
                    } elseif ($c['arah'] === 'in') {
                        $inLabels[] = $c['label'];
                    }
                }
            }
        }

        $this->assertNotEmpty($outLabels, 'Harus ada konektor keluar');
        $this->assertNotEmpty($inLabels, 'Harus ada konektor masuk');

        // All OUT labels must be unique
        $this->assertEquals(count($outLabels), count(array_unique($outLabels)), 'Semua label keluar harus unik');
        // All IN labels must be unique
        $this->assertEquals(count($inLabels), count(array_unique($inLabels)), 'Semua label masuk harus unik');

        // Every OUT label must have exactly one matching IN label
        sort($outLabels);
        sort($inLabels);
        $this->assertEquals($outLabels, $inLabels, 'Set label keluar dan masuk harus sama persis');
    }

    /**
     * (f) Tidak ada primitif gambar dengan koordinat di luar tinggi/lebar halaman.
     */
    public function test_no_drawing_primitives_have_coordinates_outside_page_bounds(): void
    {
        $sop = Sop::factory()->create();
        $executors = $this->getSampleExecutors();

        $activities = [];
        for ($i = 1; $i <= 18; $i++) {
            $isDecision = ($i === 8);
            $activities[] = [
                'id' => $i,
                'urutan' => $i,
                'uraian' => "Aktivitas $i",
                'executor_id' => ($i % 3) + 1,
                'shape' => ($i === 1) ? 'start_end' : ($isDecision ? 'decision' : (($i === 18) ? 'start_end' : 'process')),
                'next_activity_id' => $isDecision ? null : ($i < 18 ? $i + 1 : null),
                'yes_activity_id' => $isDecision ? ($i + 1) : null,
                'no_activity_id' => $isDecision ? ($i + 4) : null,
                'input' => '',
                'waktu' => '',
                'output' => '',
                'keterangan' => '',
            ];
        }

        $result = $this->paginator->paginate($sop, $executors, $activities);
        $pageWidth = (float) config('sop_layout.page_width_mm', 277.0);

        foreach ($result['pages'] as $page) {
            $flowchart = $page['flowchart'];
            foreach ($flowchart['rows'] as $rowIdx => $row) {
                $rowH = (float) ($page['rows'][$rowIdx]['height_mm'] ?? 18.0);

                // Lines
                foreach ($row['lines'] as $line) {
                    $this->assertGreaterThanOrEqual(-0.01, $line['x1'], "x1 line < 0 di hal {$page['page_number']}");
                    $this->assertLessThanOrEqual($pageWidth + 0.01, $line['x1'], "x1 line > {$pageWidth}");
                    $this->assertGreaterThanOrEqual(-0.01, $line['x2'], 'x2 line < 0');
                    $this->assertLessThanOrEqual($pageWidth + 0.01, $line['x2'], "x2 line > {$pageWidth}");

                    $this->assertGreaterThanOrEqual(-0.01, $line['y1'], "y1 line < 0 di hal {$page['page_number']}");
                    $this->assertLessThanOrEqual($rowH + 0.01, $line['y1'], "y1 line > rowHeight ({$rowH})");
                    $this->assertGreaterThanOrEqual(-0.01, $line['y2'], 'y2 line < 0');
                    $this->assertLessThanOrEqual($rowH + 0.01, $line['y2'], "y2 line > rowHeight ({$rowH})");
                }

                // Connectors
                foreach ($row['connectors'] as $c) {
                    $this->assertGreaterThanOrEqual(0.0, $c['cx'] - ($c['w'] / 2.0));
                    $this->assertLessThanOrEqual($pageWidth, $c['cx'] + ($c['w'] / 2.0));
                    $this->assertGreaterThanOrEqual(0.0, $c['top']);
                    $this->assertLessThanOrEqual($rowH, $c['bottom']);
                }

                // Shapes
                if (! empty($row['shape'])) {
                    $s = $row['shape'];
                    $this->assertGreaterThanOrEqual(0.0, $s['left']);
                    $this->assertLessThanOrEqual($pageWidth, $s['right']);
                }
            }
        }
    }

    /**
     * (g) Iterasi paginasi stabil pada SOP 30 aktivitas dengan banyak percabangan.
     */
    public function test_pagination_iteration_is_stable_on_30_activities_with_multiple_branches(): void
    {
        $sop = Sop::factory()->create();
        $executors = $this->getSampleExecutors();

        $activities = [];
        for ($i = 1; $i <= 30; $i++) {
            $isDecision = in_array($i, [7, 14, 21, 27], true);
            $activities[] = [
                'id' => $i,
                'urutan' => $i,
                'uraian' => "Aktivitas uji ke-$i dengan uraian secukupnya untuk mengisi data tabel SOP BPS",
                'executor_id' => ($i % 3) + 1,
                'shape' => ($i === 1) ? 'start_end' : ($isDecision ? 'decision' : (($i === 30) ? 'start_end' : 'process')),
                'next_activity_id' => $isDecision ? null : ($i < 30 ? $i + 1 : null),
                'yes_activity_id' => $isDecision ? ($i + 1) : null,
                'no_activity_id' => $isDecision ? min(30, $i + 3) : null,
                'input' => "Input $i",
                'waktu' => '30 menit',
                'output' => "Output $i",
                'keterangan' => '-',
            ];
        }

        $result = $this->paginator->paginate($sop, $executors, $activities);

        $this->assertGreaterThan(1, $result['total_pages']);

        // Verify total activities across all pages is exactly 30
        $totalActivities = 0;
        foreach ($result['pages'] as $page) {
            foreach ($page['rows'] as $row) {
                if ($row['type'] === 'activity') {
                    $totalActivities++;
                }
            }
        }
        $this->assertEquals(30, $totalActivities, 'Semua 30 aktivitas harus lengkap teralokasi ke halaman');

        // Verify each page's total height is within effective height
        $effectiveHeight = config('sop_layout.effective_page_height_mm', 185.0);
        $headerHeight = 22.0;

        foreach ($result['pages'] as $page) {
            $pageRowsHeight = collect($page['rows'])->sum('height_mm');
            $totalHeight = $headerHeight + $pageRowsHeight;
            $this->assertLessThanOrEqual($effectiveHeight, $totalHeight,
                "Halaman {$page['page_number']} tidak boleh meluber melewati batas {$effectiveHeight} mm");
        }
    }

    /**
     * (h) Aturan 1: Tidak boleh ada baris aktivitas di antara konektor dan aktivitas asal/tujuannya.
     */
    public function test_rule_1_no_activity_rows_between_connector_and_activity(): void
    {
        $sop = Sop::factory()->create();
        $executors = $this->getSampleExecutors();

        $activities = [];
        for ($i = 1; $i <= 18; $i++) {
            $isDecision = ($i === 5 || $i === 12);
            $activities[] = [
                'id' => $i,
                'urutan' => $i,
                'uraian' => "Aktivitas uji $i",
                'executor_id' => ($i % 3) + 1,
                'shape' => ($i === 1) ? 'start_end' : ($isDecision ? 'decision' : (($i === 18) ? 'start_end' : 'process')),
                'next_activity_id' => $isDecision ? null : ($i < 18 ? $i + 1 : null),
                'yes_activity_id' => $isDecision ? ($i + 1) : null,
                'no_activity_id' => $isDecision ? min(18, $i + 6) : null,
                'input' => '',
                'waktu' => '',
                'output' => '',
                'keterangan' => '',
            ];
        }

        $result = $this->paginator->paginate($sop, $executors, $activities);

        foreach ($result['pages'] as $page) {
            $rows = $page['rows'];
            $numRows = count($rows);

            for ($rIdx = 0; $rIdx < $numRows; $rIdx++) {
                $row = $rows[$rIdx];
                if ($row['type'] !== 'connector') {
                    continue;
                }

                $dir = $row['connector_direction'] ?? '';
                if ($dir === 'in') {
                    // Masuk: konektor row harus berada sebelum aktivitas tujuannya tanpa baris aktivitas di antaranya
                    // (yakni: baris sesudahnya harus aktivitas tujuannya, atau konektor masuk lain)
                    $this->assertLessThan($numRows, $rIdx + 1, 'Konektor masuk tidak boleh di akhir halaman');
                    $nextRow = $rows[$rIdx + 1];
                    $this->assertTrue(
                        $nextRow['type'] === 'activity' || $nextRow['type'] === 'connector',
                        'Baris setelah konektor masuk harus baris aktivitas tujuannya'
                    );
                } elseif ($dir === 'out') {
                    // Keluar: konektor row harus berada sesudah aktivitas asalnya tanpa baris aktivitas di antaranya
                    // (yakni: baris sebelumnya harus aktivitas asalnya, atau konektor keluar lain)
                    $this->assertGreaterThan(0, $rIdx, 'Konektor keluar tidak boleh di awal halaman');
                    $prevRow = $rows[$rIdx - 1];
                    $this->assertTrue(
                        $prevRow['type'] === 'activity' || $prevRow['type'] === 'connector',
                        'Baris sebelum konektor keluar harus baris aktivitas asalnya'
                    );
                }
            }
        }
    }

    /**
     * (i) Aturan 2 dan 3: Pemisahan jelas antara konektor tepi (baris-konektor) dan sebaris (inline).
     */
    public function test_rule_2_and_3_edge_vs_inline_placement(): void
    {
        $sop = Sop::factory()->create();
        $executors = $this->getSampleExecutors();

        $activities = [];
        for ($i = 1; $i <= 14; $i++) {
            $isDecision = ($i === 4);
            $activities[] = [
                'id' => $i,
                'urutan' => $i,
                'uraian' => "Aktivitas uji $i",
                'executor_id' => 2, // middle column (col 1)
                'shape' => ($i === 1) ? 'start_end' : ($isDecision ? 'decision' : (($i === 14) ? 'start_end' : 'process')),
                'next_activity_id' => $isDecision ? null : ($i < 14 ? $i + 1 : null),
                'yes_activity_id' => $isDecision ? 5 : null,
                'no_activity_id' => $isDecision ? 12 : null, // Jump from activity 4 (page 1) to activity 12 (page 2)
                'input' => '',
                'waktu' => '',
                'output' => '',
                'keterangan' => '',
            ];
        }

        $result = $this->paginator->paginate($sop, $executors, $activities);
        $this->assertGreaterThanOrEqual(2, $result['total_pages']);

        $arrows = $result['interpage_arrows'];
        $this->assertNotEmpty($arrows);

        // Cari panah lompatan dari aktivitas 4 ke aktivitas 12
        $jumpArrow = collect($arrows)->first(fn ($a) => (int) $a['source_act_idx'] === 3 && (int) $a['tgt_act_idx'] === 11);
        $this->assertNotNull($jumpArrow, 'Harus ada interpage arrow dari aktivitas 4 ke aktivitas 12');

        // Aktivitas lompatan ditempatkan di tepi halaman ('baris-konektor') dengan kolom adaptif
        $this->assertEquals('baris-konektor', $jumpArrow['out_placement'], 'Konektor keluar ditempatkan di tepi halaman');
        $this->assertEquals('baris-konektor', $jumpArrow['in_placement'], 'Konektor masuk ditempatkan di tepi halaman');

        // Cari panah pembagi halaman (baris terakhir hal 1 ke baris pertama hal 2)
        $boundaryArrow = collect($arrows)->first(fn ($a) => (int) $a['source_act_idx'] !== 3 && $a['out_placement'] === 'baris-konektor');
        $this->assertNotNull($boundaryArrow, 'Harus ada panah batas halaman yang menggunakan baris-konektor');
        $this->assertEquals('baris-konektor', $boundaryArrow['in_placement']);
    }

    /**
     * (j) SOP 1 pelaksana tetap menempatkan konektor di baris tepi halaman.
     */
    public function test_fallback_rule_3e_single_executor_inserts_adjacent_connector_row(): void
    {
        $sop = Sop::factory()->create();
        $singleExecutor = [
            ['id' => 1, 'nama' => 'Pelaksana Tunggal'],
        ];

        $activities = [];
        for ($i = 1; $i <= 14; $i++) {
            $isDecision = ($i === 4);
            $activities[] = [
                'id' => $i,
                'urutan' => $i,
                'uraian' => "Aktivitas uji $i",
                'executor_id' => 1,
                'shape' => ($i === 1) ? 'start_end' : ($isDecision ? 'decision' : (($i === 14) ? 'start_end' : 'process')),
                'next_activity_id' => $isDecision ? null : ($i < 14 ? $i + 1 : null),
                'yes_activity_id' => $isDecision ? 5 : null,
                'no_activity_id' => $isDecision ? 12 : null,
                'input' => '',
                'waktu' => '',
                'output' => '',
                'keterangan' => '',
            ];
        }

        $result = $this->paginator->paginate($sop, $singleExecutor, $activities);
        $arrows = $result['interpage_arrows'];

        // Jump arrow dari aktivitas 4 ke aktivitas 12
        $jumpArrow = collect($arrows)->first(fn ($a) => (int) $a['source_act_idx'] === 3 && (int) $a['tgt_act_idx'] === 11);
        $this->assertNotNull($jumpArrow);
        $this->assertEquals('baris-konektor', $jumpArrow['out_placement']);
        $this->assertEquals('baris-konektor', $jumpArrow['in_placement']);
        $this->assertEquals(0, $jumpArrow['out_col']);
        $this->assertEquals(0, $jumpArrow['in_col']);
    }

    /**
     * (k) Verifikasi kelengkapan metadata interpage_arrows.
     */
    public function test_interpage_arrows_metadata_completeness(): void
    {
        $sop = Sop::factory()->create();
        $executors = $this->getSampleExecutors();

        $activities = [];
        for ($i = 1; $i <= 12; $i++) {
            $activities[] = [
                'id' => $i,
                'urutan' => $i,
                'uraian' => "Aktivitas uji $i",
                'executor_id' => ($i % 3) + 1,
                'shape' => ($i === 1) ? 'start_end' : (($i === 12) ? 'start_end' : 'process'),
                'next_activity_id' => ($i < 12) ? ($i + 1) : null,
                'input' => '',
                'waktu' => '',
                'output' => '',
                'keterangan' => '',
            ];
        }

        $result = $this->paginator->paginate($sop, $executors, $activities);
        $arrows = $result['interpage_arrows'];

        $this->assertNotEmpty($arrows);
        foreach ($arrows as $arr) {
            $this->assertArrayHasKey('label', $arr);
            $this->assertArrayHasKey('out_placement', $arr);
            $this->assertArrayHasKey('out_col', $arr);
            $this->assertArrayHasKey('out_side', $arr);
            $this->assertArrayHasKey('in_placement', $arr);
            $this->assertArrayHasKey('in_col', $arr);
            $this->assertArrayHasKey('in_side', $arr);
            $this->assertArrayHasKey('source_page_number', $arr);
            $this->assertArrayHasKey('target_page_number', $arr);
            $this->assertContains($arr['out_placement'], ['baris-konektor', 'sebaris', 'baris-konektor-sisip']);
            $this->assertContains($arr['in_placement'], ['baris-konektor', 'sebaris', 'baris-konektor-sisip']);
        }
    }

    /**
     * (l) Loop balik lintas halaman (seperti No. 8 Hal 3 -> No. 5 Hal 2) menempatkan konektor B
     *     di baris tepi halaman pada kolom bebas di sebelah A, dengan garis vertikal menyambung terus.
     */
    public function test_backward_loop_places_connector_at_page_edge_adjacent_to_primary_connector(): void
    {
        $sop = Sop::factory()->create();
        $executors = [
            ['id' => 1, 'nama' => 'Kepala BPS'],
            ['id' => 2, 'nama' => 'Ketua Tim Kerja'],
            ['id' => 3, 'nama' => 'Staf Pelaksana'],
        ];

        // Buat 12 aktivitas dengan uraian cukup panjang agar Hal 1 berisi ~6 aktivitas dan Hal 2 berisi sisanya
        $activities = [];
        for ($i = 1; $i <= 10; $i++) {
            $isDecision = ($i === 8);
            $activities[] = [
                'id' => $i,
                'urutan' => $i,
                'uraian' => "Aktivitas pengolahan tahap ke-{$i} dengan deskripsi panjang untuk membagi halaman secara realistis.",
                'executor_id' => 3, // Semua di kolom kanan (col 2 = kolom 5)
                'shape' => ($i === 1) ? 'start' : ($isDecision ? 'decision' : (($i === 10) ? 'end' : 'process')),
                'next_activity_id' => $isDecision ? null : ($i < 10 ? $i + 1 : null),
                'yes_activity_id' => $isDecision ? 9 : null,
                'no_activity_id' => $isDecision ? 5 : null, // Loop kembali ke aktivitas 5 di halaman sebelumnya
                'input' => 'Dokumen/Kuesioner, Aplikasi Pengolahan, Excel',
                'waktu' => '7 Hari',
                'output' => 'Hasil Pengolahan Tahap '.$i,
                'keterangan' => '',
            ];
        }

        $result = $this->paginator->paginate($sop, $executors, $activities);
        $this->assertGreaterThanOrEqual(2, $result['total_pages']);

        $loopArrow = collect($result['interpage_arrows'])->first(
            fn ($a) => (int) $a['source_act_idx'] === 7 && (int) $a['tgt_act_idx'] === 4
        );
        $this->assertNotNull($loopArrow, 'Harus ada interpage arrow loop balik dari No. 8 ke No. 5');
        $this->assertEquals('baris-konektor', $loopArrow['out_placement']);
        $this->assertEquals('baris-konektor', $loopArrow['in_placement']);
        $this->assertEquals('top', $loopArrow['out_edge']);
        $this->assertEquals('bottom', $loopArrow['in_edge']);

        // Karena col 2 (kolom 5) sudah dipakai oleh konektor utama A & terhalang aktivitas di antara tepi dan anchor,
        // konektor loop B harus memilih kolom bebas di sebelahnya (col 1 = kolom 4).
        $this->assertEquals(1, $loopArrow['out_col']);
        $this->assertEquals(1, $loopArrow['in_col']);

        // Pastikan di halaman tujuan terdapat baris konektor bawah berisi B (col 1) dan garis sambung pada aktivitas di antaranya
        $dstPage = $result['pages'][$loopArrow['dst_page']];
        $lastRow = end($dstPage['rows']);
        $this->assertEquals('connector', $lastRow['type']);
        $bOut = collect($lastRow['connectors'])->firstWhere('label', $loopArrow['label']);
        $this->assertNotNull($bOut);
        $this->assertEquals('in', $bOut['arah']);
        $this->assertEquals(1, $bOut['col']);

        // Cek garis keluar dari konektor B pada halaman tujuan tidak kosong
        $lastFcRow = end($dstPage['flowchart']['rows']);
        $this->assertNotEmpty($lastFcRow['lines'], 'Konektor B di baris bawah harus memiliki garis sambung menuju target');
    }

    /**
     * (m) Jika kolom sebelah (col 1) terhalang oleh aktivitas lain di antara anchor dan tepi halaman,
     *     konektor otomatis berpindah ke kolom lain yang bebas halangan (col 0).
     */
    public function test_edge_connector_adapts_column_around_obstacle_shapes(): void
    {
        $sop = Sop::factory()->create();
        $executors = [
            ['id' => 1, 'nama' => 'Kepala BPS'],
            ['id' => 2, 'nama' => 'Ketua Tim Kerja'],
            ['id' => 3, 'nama' => 'Staf Pelaksana'],
        ];

        $activities = [];
        for ($i = 1; $i <= 10; $i++) {
            $isDecision = ($i === 9);
            // Aktivitas 8 berada di col 1 (Ketua Tim) -> menghalangi kolom 1 di atas keputusan No. 9
            $execId = ($i === 8) ? 2 : 3;
            $activities[] = [
                'id' => $i,
                'urutan' => $i,
                'uraian' => "Aktivitas pengolahan tahap ke-{$i} dengan deskripsi panjang untuk membagi halaman secara realistis.",
                'executor_id' => $execId,
                'shape' => ($i === 1) ? 'start' : ($isDecision ? 'decision' : (($i === 10) ? 'end' : 'process')),
                'next_activity_id' => $isDecision ? null : ($i < 10 ? $i + 1 : null),
                'yes_activity_id' => $isDecision ? 10 : null,
                'no_activity_id' => $isDecision ? 5 : null,
                'input' => 'Dokumen/Kuesioner, Aplikasi Pengolahan, Excel',
                'waktu' => '7 Hari',
                'output' => 'Hasil Pengolahan Tahap '.$i,
                'keterangan' => '',
            ];
        }

        $result = $this->paginator->paginate($sop, $executors, $activities);
        $loopArrow = collect($result['interpage_arrows'])->first(
            fn ($a) => (int) $a['source_act_idx'] === 8 && (int) $a['tgt_act_idx'] === 4
        );
        $this->assertNotNull($loopArrow);

        // Di halaman sumber (halaman aktivitas 9), col 2 terisi konektor utama A & aktivitas 7,
        // sedangkan col 1 terhalang aktivitas 8 -> konektor B otomatis berpindah ke col 0 yang bebas halangan.
        $this->assertEquals(0, $loopArrow['out_col']);
    }

    /**
     * (n) Pasangan konektor B (keluar & masuk) sejajar di kolom yang sama antar halaman,
     *     serta memilih sisi berlawanan dari cabang saudara (Ya) agar tidak saling menyilang.
     */
    public function test_connector_pair_aligns_in_same_column_across_page_boundary_and_avoids_sibling_branch(): void
    {
        $sop = Sop::factory()->create();
        $executors = [
            ['id' => 1, 'nama' => 'Kepala BPS'],
            ['id' => 2, 'nama' => 'Ketua Tim'],
            ['id' => 3, 'nama' => 'Staf Pelaksana'],
        ];

        $activities = [];
        for ($i = 1; $i <= 8; $i++) {
            $isDecision = ($i === 7);
            $execId = match (true) {
                $i === 8 => 1, // Kepala BPS (col 0)
                $i === 7 => 2, // Ketua Tim (col 1) -> cabang Ya ke col 0, Tidak loop ke No. 4 (col 1)
                default => 2,  // Ketua Tim (col 1)
            };

            $activities[] = [
                'id' => $i,
                'urutan' => $i,
                'uraian' => "Aktivitas pengolahan tahap ke-{$i} dengan deskripsi cukup panjang untuk membagi halaman.",
                'executor_id' => $execId,
                'shape' => ($i === 1) ? 'start' : ($isDecision ? 'decision' : (($i === 8) ? 'end' : 'process')),
                'next_activity_id' => $isDecision ? null : ($i < 8 ? $i + 1 : null),
                'yes_activity_id' => $isDecision ? 8 : null,
                'no_activity_id' => $isDecision ? 4 : null,
                'input' => 'Naskah Dinas, Tabel, dan Dokumen Evaluasi Lengkap',
                'waktu' => '2 Hari',
                'output' => 'Laporan Hasil Pengolahan '.$i,
                'keterangan' => '',
            ];
        }

        $result = $this->paginator->paginate($sop, $executors, $activities);
        $this->assertGreaterThanOrEqual(2, $result['total_pages']);

        $loopArrow = collect($result['interpage_arrows'])->first(
            fn ($a) => (int) $a['source_act_idx'] === 6 && (int) $a['tgt_act_idx'] === 3
        );
        $this->assertNotNull($loopArrow, 'Harus ada interpage arrow loop balik dari No. 7 ke No. 4');
        $this->assertSame($loopArrow['out_col'], $loopArrow['in_col'], 'Konektor B keluar dan masuk harus sejajar di kolom yang sama');
        $this->assertEquals(2, $loopArrow['out_col'], 'Konektor B harus memilih kolom kanan (col 2) karena cabang Ya ke col 0 dan A di col 1');
    }

    /**
     * (o) Konektor B dari bawah halaman yang kembali ke kotak proses yang sisi kirinya sudah dipakai
     *     panah keluar tidak boleh membuat kepala panah ganda (<--->) atau menembus kotak proses,
     *     dan bila masuk di sisi kanan bersama loop Tidak lain maka keduanya harus terpisah vertikal.
     */
    public function test_bottom_connector_entering_busy_target_box_never_creates_double_arrowhead_or_crosses_box(): void
    {
        $sop = Sop::factory()->create();
        $executors = [
            ['id' => 1, 'nama' => 'Kepala BPS Kabupaten'],
            ['id' => 2, 'nama' => 'Ketua Tim'],
            ['id' => 3, 'nama' => 'Anggota Tim'],
        ];

        // Susun skenario seperti gambar:
        // Act 1..3 (col 2), Act 3 = kotak proses target (keluar kiri ke Act 4),
        // Act 4 = decision (col 1): Tidak -> Act 3, Ya -> Act 5,
        // Act 5 = decision (col 1): Tidak -> Act 3, Ya -> Act 6 (Hal 2),
        // Act 6 = decision (col 0): Ya -> Act 7 (end), Tidak -> loop balik ke Act 3 via Connector B (col 2)
        $activities = [
            ['id' => 1, 'urutan' => 1, 'uraian' => str_repeat('Tahap awal pengumpulan data ', 4), 'executor_id' => 3, 'shape' => 'start', 'next_activity_id' => 2, 'input' => 'Dokumen', 'waktu' => '1 Hari', 'output' => 'Data'],
            ['id' => 2, 'urutan' => 2, 'uraian' => str_repeat('Pengumpulan data diseminasi ', 4), 'executor_id' => 3, 'shape' => 'process', 'next_activity_id' => 3, 'input' => 'Dokumen', 'waktu' => '1 Hari', 'output' => 'Data'],
            ['id' => 3, 'urutan' => 3, 'uraian' => str_repeat('Pembuatan materi diseminasi sesuai template dan ketentuan yang berlaku ', 3), 'executor_id' => 3, 'shape' => 'process', 'next_activity_id' => 4, 'input' => 'Data', 'waktu' => '2 Hari', 'output' => 'Materi'],
            ['id' => 4, 'urutan' => 4, 'uraian' => str_repeat('Pemeriksaan pedoman pembuatan materi diseminasi ', 3), 'executor_id' => 2, 'shape' => 'decision', 'yes_activity_id' => 5, 'no_activity_id' => 3, 'input' => 'Materi', 'waktu' => '1 Hari', 'output' => 'Catatan'],
            ['id' => 5, 'urutan' => 5, 'uraian' => str_repeat('Pemeriksaan materi diseminasi lanjutan untuk persetujuan ', 3), 'executor_id' => 2, 'shape' => 'decision', 'yes_activity_id' => 6, 'no_activity_id' => 3, 'input' => 'Materi', 'waktu' => '1 Hari', 'output' => 'Draft'],
            ['id' => 6, 'urutan' => 6, 'uraian' => str_repeat('Persetujuan materi diseminasi oleh Kepala BPS ', 3), 'executor_id' => 1, 'shape' => 'decision', 'yes_activity_id' => 7, 'no_activity_id' => 3, 'input' => 'Naskah', 'waktu' => '2 Hari', 'output' => 'Persetujuan'],
            ['id' => 7, 'urutan' => 7, 'uraian' => 'Menyampaikan laporan hasil pengelolaan data', 'executor_id' => 1, 'shape' => 'end', 'next_activity_id' => null, 'input' => 'Laporan', 'waktu' => '20 Menit', 'output' => 'Naskah'],
        ];

        $result = $this->paginator->paginate($sop, $executors, $activities);
        $this->assertGreaterThanOrEqual(2, $result['total_pages']);

        $page1 = $result['pages'][0];
        $targetRow = collect($page1['flowchart']['rows'])->first(
            fn ($r) => $r['type'] === 'activity' && (int) ($r['shape']['w'] ?? 0) > 0 && (int) ($r['activity']['id'] ?? 0) === 3
        );
        $this->assertNotNull($targetRow, 'Target row Act 3 harus ada di Halaman 1');

        $boxLeft = (float) $targetRow['shape']['left'];
        $boxRight = $boxLeft + (float) $targetRow['shape']['w'];

        // 1. Tidak boleh ada panah masuk di sisi kiri kotak target (karena sisi kiri adalah port keluar ke Act 4)
        $leftEdgeArrows = collect($targetRow['arrows'])->filter(fn ($a) => ($a['targetEdge'] ?? '') === 'left');
        $this->assertCount(0, $leftEdgeArrows, 'Tidak boleh ada kepala panah di sisi kiri kotak target (mencegah panah ganda <--->)');

        // 2. Garis horizontal-entry ke sisi kanan tidak boleh menembus bagian dalam kotak target
        foreach ($targetRow['lines'] as $line) {
            if (($line['type'] ?? '') === 'horizontal-entry') {
                $this->assertGreaterThanOrEqual($boxRight - 0.1, min((float) $line['x1'], (float) $line['x2']), 'Garis masuk sisi kanan tidak boleh menembus kotak target');
            }
        }

        // 3. Jika ada 2 garis masuk di sisi kanan (dari Tidak Act 5 dan dari Connector B),
        //    keduanya digabung ke 1 jalur vertikal & 1 kepala panah terpusat agar rapi (bukan 2 kepala panah menumpuk)
        $rightEdgeArrows = collect($targetRow['arrows'])->filter(fn ($a) => ($a['targetEdge'] ?? '') === 'right')->values();
        $this->assertLessThanOrEqual(
            1,
            $rightEdgeArrows->count(),
            'Sisi kanan kotak target cukup memiliki 1 kepala panah terpusat'
        );

        // Pastikan baris konektor B bawah tetap memiliki garis keluar menuju jalur bus target
        $bottomConnectorRow = collect($page1['flowchart']['rows'])->last();
        $this->assertEquals('connector', $bottomConnectorRow['type']);
        $this->assertNotEmpty($bottomConnectorRow['lines'], 'Baris konektor B harus tetap terhubung ke jalur bus target');
    }
}
