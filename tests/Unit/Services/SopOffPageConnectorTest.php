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
        $this->assertTrue($page3LoopOut['is_inline'] ?? false, 'Konektor keluar loop pada aktivitas tengah harus sebaris (inline)');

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
        $this->assertTrue($page1LoopIn['is_inline'] ?? false, 'Konektor masuk loop pada aktivitas tengah harus sebaris (inline)');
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

        // Aktivitas 4 di tengah halaman 1 -> out_placement harus 'sebaris'
        $this->assertEquals('sebaris', $jumpArrow['out_placement'], 'Aktivitas tengah harus menggunakan konektor sebaris');
        $this->assertNotNull($jumpArrow['out_side']);
        $this->assertContains($jumpArrow['out_side'], ['left', 'right']);

        // Aktivitas 12 di tengah halaman 2 -> in_placement harus 'sebaris'
        $this->assertEquals('sebaris', $jumpArrow['in_placement'], 'Aktivitas target di tengah halaman harus menggunakan konektor sebaris');
        $this->assertNotNull($jumpArrow['in_side']);

        // Cari panah pembagi halaman (baris terakhir hal 1 ke baris pertama hal 2)
        $boundaryArrow = collect($arrows)->first(fn ($a) => $a['out_placement'] === 'baris-konektor');
        $this->assertNotNull($boundaryArrow, 'Harus ada panah batas halaman yang menggunakan baris-konektor');
        $this->assertEquals('baris-konektor', $boundaryArrow['in_placement']);
    }

    /**
     * (j) Fallback Aturan 3e: SOP 1 pelaksana menyisipkan baris konektor tepat setelah/sebelum aktivitas.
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

        // Karena hanya ada 1 pelaksana, tidak ada kolom sebelah -> fallback baris-konektor-sisip
        $this->assertEquals('baris-konektor-sisip', $jumpArrow['out_placement'], 'SOP 1 pelaksana harus fallback ke baris-konektor-sisip');
        $this->assertEquals('baris-konektor-sisip', $jumpArrow['in_placement'], 'SOP 1 pelaksana harus fallback ke baris-konektor-sisip');

        // Pastikan baris konektor tersisip berada tepat setelah aktivitas 4 pada halaman 1
        $page1 = $result['pages'][0];
        $act4LocalIdx = null;
        foreach ($page1['rows'] as $idx => $r) {
            if ($r['type'] === 'activity' && (int) ($r['activity_index'] ?? -1) === 3) {
                $act4LocalIdx = $idx;
                break;
            }
        }
        $this->assertNotNull($act4LocalIdx);
        $this->assertEquals('connector', $page1['rows'][$act4LocalIdx + 1]['type'], 'Baris tepat setelah aktivitas 4 harus bertipe connector');
        $this->assertEquals('out', $page1['rows'][$act4LocalIdx + 1]['connector_direction']);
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
}
