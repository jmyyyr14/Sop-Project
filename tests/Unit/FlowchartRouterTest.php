<?php

namespace Tests\Unit;

use App\Models\Sop;
use App\Models\SopActivity;
use App\Models\SopExecutor;
use App\Models\User;
use App\Services\FlowchartRouter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlowchartRouterTest extends TestCase
{
    use RefreshDatabase;

    private array $executors = [
        ['id' => 1, 'nama' => 'Pegawai'],
        ['id' => 2, 'nama' => 'Kasubbag Umum'],
        ['id' => 3, 'nama' => 'Kepala BPS'],
    ];

    /**
     * 1. Alur linear sekolom:
     * Row 1 (Pegawai) -> Row 2 (Pegawai).
     * Rule a: Garis vertikal lurus dari shape 1 ke shape 2, panah di atas shape 2.
     */
    public function test_linear_same_column(): void
    {
        $activities = [
            ['id' => 10, 'urutan' => 1, 'executor_id' => 1, 'shape' => 'start', 'next_activity_id' => 11],
            ['id' => 11, 'urutan' => 2, 'executor_id' => 1, 'shape' => 'process', 'next_activity_id' => null],
        ];

        $result = FlowchartRouter::route(null, $this->executors, $activities);
        $rows = $result['rows'];

        $this->assertCount(2, $rows);

        // Row 0 has vertical-down line from cy to min row height at col 0 cx
        $cx0 = $rows[0]['shape']['cx'];
        $this->assertEquals($cx0, $rows[1]['shape']['cx']);

        $linesRow0 = $rows[0]['lines'];
        $this->assertNotEmpty($linesRow0);
        $this->assertEquals('vertical-down', $linesRow0[0]['type']);
        $this->assertEquals($cx0, $linesRow0[0]['x1']);
        $this->assertEquals(FlowchartRouter::DEFAULT_MIN_ROW_HEIGHT_MM, $linesRow0[0]['y2']);

        // Row 1 has vertical-down line from 0mm stopping 2.4mm before top edge of shape
        $linesRow1 = $rows[1]['lines'];
        $this->assertNotEmpty($linesRow1);
        $this->assertEquals('vertical-down', $linesRow1[0]['type']);
        $this->assertEquals(0.0, $linesRow1[0]['y1']);
        $hh1 = $rows[1]['shape']['h'] / 2;
        $cy1 = $rows[1]['shape']['cy'];
        $this->assertEqualsWithDelta(($cy1 - $hh1) - 2.4, $linesRow1[0]['y2'], 0.001);

        $arrowsRow1 = $rows[1]['arrows'];
        $this->assertCount(1, $arrowsRow1);
        $this->assertEquals('down', $arrowsRow1[0]['direction']);
        $this->assertEquals('top', $arrowsRow1[0]['targetEdge']);
    }

    /**
     * 2. Linear beda kolom:
     * Row 1 (Pegawai, col 0) -> Row 2 (Kasubbag, col 1).
     * Rule b: Horizontal dari sisi A di y tengah ke x tengah kolom B, vertikal ke bawah sampai tepi atas B.
     */
    public function test_linear_different_column(): void
    {
        $activities = [
            ['id' => 20, 'urutan' => 1, 'executor_id' => 1, 'shape' => 'process', 'next_activity_id' => 21],
            ['id' => 21, 'urutan' => 2, 'executor_id' => 2, 'shape' => 'process', 'next_activity_id' => null],
        ];

        $result = FlowchartRouter::route(null, $this->executors, $activities);
        $rows = $result['rows'];

        $cx0 = $rows[0]['shape']['cx'];
        $cx1 = $rows[1]['shape']['cx'];
        $this->assertNotEquals($cx0, $cx1);

        // Row 0: horizontal line to cx1, then vertical line down to row bottom
        $linesRow0 = $rows[0]['lines'];
        $this->assertCount(2, $linesRow0);
        $this->assertEquals('horizontal', $linesRow0[0]['type']);
        $this->assertEquals($rows[0]['shape']['right'], $linesRow0[0]['x1']);
        $this->assertEquals($cx1, $linesRow0[0]['x2']);

        $this->assertEquals('vertical-down', $linesRow0[1]['type']);
        $this->assertEquals($cx1, $linesRow0[1]['x1']);
        $this->assertEquals(FlowchartRouter::DEFAULT_MIN_ROW_HEIGHT_MM, $linesRow0[1]['y2']);

        // Row 1: line from 0mm stopping 2.4mm before top edge of shape
        $linesRow1 = $rows[1]['lines'];
        $this->assertEquals(0.0, $linesRow1[0]['y1']);
        $this->assertEquals($cx1, $linesRow1[0]['x1']);
        $hh1 = $rows[1]['shape']['h'] / 2;
        $cy1 = $rows[1]['shape']['cy'];
        $this->assertEqualsWithDelta(($cy1 - $hh1) - 2.4, $linesRow1[0]['y2'], 0.001);

        $arrowsRow1 = $rows[1]['arrows'];
        $this->assertCount(1, $arrowsRow1);
        $this->assertEquals('down', $arrowsRow1[0]['direction']);
    }

    /**
     * 3. Lompat maju:
     * Row 1 (Pegawai, col 0) -> Row 3 (Kepala BPS, col 2).
     * Rule c: Horizontal ke lorong kolom B, vertikal lewat baris perantara (garis penuh 0-20mm), horizontal ke sisi B di y tengah.
     */
    public function test_jump_forward(): void
    {
        $activities = [
            ['id' => 30, 'urutan' => 1, 'executor_id' => 1, 'shape' => 'process', 'next_activity_id' => 32],
            ['id' => 31, 'urutan' => 2, 'executor_id' => 2, 'shape' => 'process', 'next_activity_id' => 32],
            ['id' => 32, 'urutan' => 3, 'executor_id' => 3, 'shape' => 'end', 'next_activity_id' => null],
        ];

        $result = FlowchartRouter::route(null, $this->executors, $activities);
        $rows = $result['rows'];

        // Row 0 exits to corridor in col 2 (left side because col 0 < col 2)
        $linesRow0 = $rows[0]['lines'];
        $this->assertNotEmpty($linesRow0);
        $this->assertEquals('horizontal', $linesRow0[0]['type']);
        $this->assertEquals('vertical-corridor-down', $linesRow0[1]['type']);
        $xCorridor = $linesRow0[1]['x1'];

        // Intermediate row 1 has vertical-pass-through line in that corridor
        $passThroughLines = array_filter($rows[1]['lines'], fn ($l) => $l['type'] === 'vertical-pass-through');
        $this->assertNotEmpty($passThroughLines);
        $passLine = array_values($passThroughLines)[0];
        $this->assertEquals($xCorridor, $passLine['x1']);
        $this->assertEquals(0.0, $passLine['y1']);
        $this->assertEquals(FlowchartRouter::DEFAULT_MIN_ROW_HEIGHT_MM, $passLine['y2']);

        // Target row 2 enters from corridor into left edge of shape
        $entryLines = array_filter($rows[2]['lines'], fn ($l) => $l['type'] === 'horizontal-entry');
        $this->assertNotEmpty($entryLines);

        $arrowsRow2 = $rows[2]['arrows'];
        $this->assertNotEmpty($arrowsRow2);
        $this->assertEquals('right', $arrowsRow2[0]['direction']); // points right into left edge
    }

    /**
     * 4. Loop kembali "Tidak":
     * Row 2 (Kasubbag, col 1, Decision: Ya->Row 3, Tidak->Row 1 Pegawai).
     * Rule c: Dari sisi A horizontal ke lorong kolom B, vertikal naik (0mm), lalu masuk ke sisi shape target.
     */
    public function test_loop_back_decision_tidak(): void
    {
        $activities = [
            ['id' => 40, 'urutan' => 1, 'executor_id' => 1, 'shape' => 'process', 'next_activity_id' => 41],
            ['id' => 41, 'urutan' => 2, 'executor_id' => 2, 'shape' => 'decision', 'yes_activity_id' => 42, 'no_activity_id' => 40],
            ['id' => 42, 'urutan' => 3, 'executor_id' => 3, 'shape' => 'end'],
        ];

        $result = FlowchartRouter::route(null, $this->executors, $activities);
        $rows = $result['rows'];

        // Check labels on decision row 1
        $labelsRow1 = $rows[1]['labels'];
        $labelTextList = array_column($labelsRow1, 'text');
        $this->assertContains('Ya', $labelTextList);
        $this->assertContains('Tidak', $labelTextList);

        // 'Tidak' loops back to row 0 (col 0).
        // Karena port bawah bentuk 40 bebas, rute terbaik adalah L-route (1 belokan):
        // keluar kiri dari keputusan 41 -> horizontal ke cx bentuk 40 -> vertikal naik masuk ke port bawah bentuk 40.
        $upLines = array_filter($rows[1]['lines'], fn ($l) => in_array($l['type'], ['vertical-up', 'vertical-corridor-up'], true));
        $this->assertNotEmpty($upLines);
        $upLine = array_values($upLines)[0];
        $this->assertEquals(0.0, $upLine['y2']);

        // On target row 0, it receives the loop back line at bottom port with arrowhead pointing 'up'
        $entryArrows = array_filter($rows[0]['arrows'], fn ($a) => in_array($a['direction'], ['up', 'left', 'right'], true));
        $this->assertNotEmpty($entryArrows);
        $this->assertEquals('up', array_values($entryArrows)[0]['direction']);
        $this->assertEquals('bottom', array_values($entryArrows)[0]['targetEdge']);
    }

    /**
     * 5. Keputusan dengan dua cabang:
     * Memastikan kedua cabang di-route, memiliki label Ya dan Tidak, dan shape adalah decision.
     */
    public function test_decision_with_two_branches(): void
    {
        $activities = [
            ['id' => 50, 'urutan' => 1, 'executor_id' => 2, 'shape' => 'decision', 'yes_activity_id' => 51, 'no_activity_id' => 52],
            ['id' => 51, 'urutan' => 2, 'executor_id' => 3, 'shape' => 'process'],
            ['id' => 52, 'urutan' => 3, 'executor_id' => 1, 'shape' => 'end'],
        ];

        $result = FlowchartRouter::route(null, $this->executors, $activities);
        $rows = $result['rows'];

        $this->assertEquals('decision', $rows[0]['shape']['type']);
        $this->assertEquals(14.0, $rows[0]['shape']['h']); // diamond height

        $labels = array_column($rows[0]['labels'], 'text');
        $this->assertContains('Ya', $labels);
        $this->assertContains('Tidak', $labels);

        // Both target rows receive an arrow
        $this->assertNotEmpty($rows[1]['arrows']);
        $this->assertNotEmpty($rows[2]['arrows']);
    }

    /**
     * 6. Dua panah masuk ke kolom sama (lorong bergeser):
     * Row 2 loops back to Row 1 (col 0), and Row 3 also loops back to Row 1 (col 0).
     * The corridor offset must shift by 1mm so lines do not overlap.
     */
    public function test_two_arrows_same_corridor_shifted(): void
    {
        $activities = [
            ['id' => 60, 'urutan' => 1, 'executor_id' => 1, 'shape' => 'process', 'next_activity_id' => 61],
            ['id' => 61, 'urutan' => 2, 'executor_id' => 2, 'shape' => 'decision', 'yes_activity_id' => 62, 'no_activity_id' => 60],
            ['id' => 62, 'urutan' => 3, 'executor_id' => 3, 'shape' => 'decision', 'yes_activity_id' => 63, 'no_activity_id' => 60],
            ['id' => 63, 'urutan' => 4, 'executor_id' => 1, 'shape' => 'end'],
        ];

        $result = FlowchartRouter::route(null, $this->executors, $activities);
        $rows = $result['rows'];

        // Get upward X from row 1 (from activity 61 looping to 60 via L-route into 60.bottom)
        $upLines1 = array_values(array_filter($rows[1]['lines'], fn ($l) => in_array($l['type'], ['vertical-up', 'vertical-corridor-up'], true)));
        $this->assertNotEmpty($upLines1);
        $corridor1 = $upLines1[0]['x1'];

        // Get upward X from row 2 (from activity 62 looping to 60 via Z-corridor into 60.left)
        $upLines2 = array_values(array_filter($rows[2]['lines'], fn ($l) => in_array($l['type'], ['vertical-up', 'vertical-corridor-up'], true)));
        $this->assertNotEmpty($upLines2);
        $corridor2 = $upLines2[0]['x1'];

        // Both go upward to row 0, and MUST have different X coordinates separated by >= 2.0mm
        $this->assertNotEquals($corridor1, $corridor2);
        $this->assertGreaterThanOrEqual(2.0, abs($corridor1 - $corridor2));
    }

    /**
     * 7. 3 Pelaksana dengan ID non-sekuensial (misal: 7, 9, 12):
     * Memastikan aktivitas pada pelaksana ke-1, ke-2, ke-3 berada tepat di kolom 0, 1, 2.
     */
    public function test_executor_arbitrary_ids_mapped_to_correct_columns(): void
    {
        $customExecutors = [
            ['id' => 7,  'nama' => 'Pelaksana Satu', 'urutan' => 1],
            ['id' => 9,  'nama' => 'Pelaksana Dua',  'urutan' => 2],
            ['id' => 12, 'nama' => 'Pelaksana Tiga', 'urutan' => 3],
        ];

        $activities = [
            ['id' => 70, 'urutan' => 1, 'executor_id' => 7,  'shape' => 'start',   'next_activity_id' => 71],
            ['id' => 71, 'urutan' => 2, 'executor_id' => 9,  'shape' => 'process', 'next_activity_id' => 72],
            ['id' => 72, 'urutan' => 3, 'executor_id' => 12, 'shape' => 'end',     'next_activity_id' => null],
        ];

        $result = FlowchartRouter::route(null, $customExecutors, $activities);
        $rows = $result['rows'];

        $this->assertCount(3, $rows);
        $this->assertSame(0, $rows[0]['col']);
        $this->assertSame(1, $rows[1]['col']);
        $this->assertSame(2, $rows[2]['col']);

        $offset = FlowchartRouter::getExecutorOffset();
        $colWidth = FlowchartRouter::TOTAL_EXECUTOR_WIDTH_MM / 3;
        $this->assertEqualsWithDelta($offset + (0.5 * $colWidth), $rows[0]['shape']['cx'], 0.001);
        $this->assertEqualsWithDelta($offset + (1.5 * $colWidth), $rows[1]['shape']['cx'], 0.001);
        $this->assertEqualsWithDelta($offset + (2.5 * $colWidth), $rows[2]['shape']['cx'], 0.001);
    }

    /**
     * 8. Pengurutan ulang pelaksana:
     * Setelah pelaksana diurutkan ulang, bentuk mengikuti pelaksananya (bukan posisi/indeks kolom lama).
     */
    public function test_executor_reordering_updates_shape_column_positions(): void
    {
        // Urutan baru: ID 12 (urutan 1), ID 7 (urutan 2), ID 9 (urutan 3)
        $reorderedExecutors = [
            ['id' => 12, 'nama' => 'Pelaksana Tiga', 'urutan' => 1],
            ['id' => 7,  'nama' => 'Pelaksana Satu', 'urutan' => 2],
            ['id' => 9,  'nama' => 'Pelaksana Dua',  'urutan' => 3],
        ];

        $activities = [
            ['id' => 80, 'urutan' => 1, 'executor_id' => 7,  'shape' => 'process'],
            ['id' => 81, 'urutan' => 2, 'executor_id' => 9,  'shape' => 'process'],
            ['id' => 82, 'urutan' => 3, 'executor_id' => 12, 'shape' => 'process'],
        ];

        $result = FlowchartRouter::route(null, $reorderedExecutors, $activities);
        $rows = $result['rows'];

        // ID 7 sekarang ada di urutan 2 (indeks kolom 1)
        $this->assertSame(1, $rows[0]['col']);
        // ID 9 sekarang ada di urutan 3 (indeks kolom 2)
        $this->assertSame(2, $rows[1]['col']);
        // ID 12 sekarang ada di urutan 1 (indeks kolom 0)
        $this->assertSame(0, $rows[2]['col']);
    }

    /**
     * 9. Label dalam bentuk:
     * Mulai/Selesai berlabel 'Mulai'/'Selesai', Proses dan Keputusan kosong.
     */
    public function test_shape_labels_content(): void
    {
        $activities = [
            ['id' => 90, 'urutan' => 1, 'executor_id' => 1, 'shape' => 'start'],
            ['id' => 91, 'urutan' => 2, 'executor_id' => 1, 'shape' => 'process'],
            ['id' => 92, 'urutan' => 3, 'executor_id' => 1, 'shape' => 'decision'],
            ['id' => 93, 'urutan' => 4, 'executor_id' => 1, 'shape' => 'end'],
        ];

        $result = FlowchartRouter::route(null, $this->executors, $activities);
        $rows = $result['rows'];

        $this->assertSame('Mulai', $rows[0]['shape']['label']);
        $this->assertSame('', $rows[1]['shape']['label']);
        $this->assertSame('', $rows[2]['shape']['label']);
        $this->assertSame('Selesai', $rows[3]['shape']['label']);
    }

    /**
     * 10. Panah turun, horizontal, dan loop kembali:
     * Menghasilkan polygon dengan orientasi dan koordinat kanvas absolut yang benar menempel di tepi bentuk.
     */
    public function test_arrowheads_orientation_for_down_horizontal_and_loop_back(): void
    {
        $activities = [
            ['id' => 101, 'urutan' => 1, 'executor_id' => 1, 'shape' => 'process',  'next_activity_id' => 102],
            ['id' => 102, 'urutan' => 2, 'executor_id' => 1, 'shape' => 'decision', 'yes_activity_id' => 104, 'no_activity_id' => 101],
            ['id' => 103, 'urutan' => 3, 'executor_id' => 2, 'shape' => 'process',  'next_activity_id' => 104],
            ['id' => 104, 'urutan' => 4, 'executor_id' => 3, 'shape' => 'end',      'next_activity_id' => null],
        ];

        $result = FlowchartRouter::route(null, $this->executors, $activities);
        $rows = $result['rows'];

        // a) Panah turun (Row 0 -> Row 1): masuk ke top edge Row 1
        $arrowsRow1 = $rows[1]['arrows'];
        $this->assertNotEmpty($arrowsRow1);
        $downArrow = array_values(array_filter($arrowsRow1, fn ($a) => $a['direction'] === 'down'))[0];
        $this->assertSame('top', $downArrow['targetEdge']);

        $sh1 = $rows[1]['shape'];
        $cx1 = $sh1['cx'];
        $cy1 = $sh1['cy'];
        $hh1 = $sh1['h'] / 2;
        $this->assertEqualsWithDelta($cx1, $downArrow['polygon']['tip']['x'], 0.001);
        $this->assertEqualsWithDelta($cy1 - $hh1, $downArrow['polygon']['tip']['y'], 0.001);
        // Tip (di bawah) memiliki Y lebih besar dari base (di atas)
        $this->assertGreaterThan($downArrow['polygon']['base1']['y'], $downArrow['polygon']['tip']['y']);
        $this->assertEqualsWithDelta(($cy1 - $hh1) - 2.4, $downArrow['polygon']['base1']['y'], 0.001);
        $this->assertEqualsWithDelta(1.8, abs($downArrow['polygon']['base2']['x'] - $downArrow['polygon']['base1']['x']), 0.001);
        $this->assertStringNotContainsString('mm', $downArrow['points']);

        // b) Panah horizontal jump forward (Row 1 Decision 'Ya' -> Row 3 Kepala BPS col 2):
        // Masuk ke left edge Row 3 dari lorong sebelah kiri
        $arrowsRow3 = $rows[3]['arrows'];
        $this->assertNotEmpty($arrowsRow3);
        $rightArrow = array_values(array_filter($arrowsRow3, fn ($a) => $a['direction'] === 'right'))[0];
        $this->assertSame('left', $rightArrow['targetEdge']);

        $sh3 = $rows[3]['shape'];
        $hw3 = $sh3['w'] / 2;
        $cy3 = $sh3['cy'];
        $this->assertEqualsWithDelta($sh3['cx'] - $hw3, $rightArrow['polygon']['tip']['x'], 0.001);
        $this->assertEqualsWithDelta($cy3, $rightArrow['polygon']['tip']['y'], 0.001);
        // Tip (di kanan) memiliki X lebih besar dari base (di kiri)
        $this->assertGreaterThan($rightArrow['polygon']['base1']['x'], $rightArrow['polygon']['tip']['x']);
        $this->assertEqualsWithDelta(($sh3['cx'] - $hw3) - 2.4, $rightArrow['polygon']['base1']['x'], 0.001);
        $this->assertEqualsWithDelta(1.8, abs($rightArrow['polygon']['base2']['y'] - $rightArrow['polygon']['base1']['y']), 0.001);

        // c) Panah loop kembali (Row 1 Decision 'Tidak' -> Row 0 col 0):
        // Masuk ke right edge Row 0 dari lorong sebelah kanan
        $arrowsRow0 = $rows[0]['arrows'];
        $this->assertNotEmpty($arrowsRow0);
        $leftArrow = array_values(array_filter($arrowsRow0, fn ($a) => $a['direction'] === 'left'))[0];
        $this->assertSame('right', $leftArrow['targetEdge']);

        $sh0 = $rows[0]['shape'];
        $hw0 = $sh0['w'] / 2;
        $cy0 = $sh0['cy'];
        $this->assertEqualsWithDelta($sh0['cx'] + $hw0, $leftArrow['polygon']['tip']['x'], 0.001);
        $this->assertEqualsWithDelta($cy0, $leftArrow['polygon']['tip']['y'], 0.001);
        // Tip (di kiri) memiliki X lebih kecil dari base (di kanan)
        $this->assertLessThan($leftArrow['polygon']['base1']['x'], $leftArrow['polygon']['tip']['x']);
        $this->assertEqualsWithDelta(($sh0['cx'] + $hw0) + 2.4, $leftArrow['polygon']['base1']['x'], 0.001);
        $this->assertEqualsWithDelta(1.8, abs($leftArrow['polygon']['base2']['y'] - $leftArrow['polygon']['base1']['y']), 0.001);
    }

    /**
     * Unit test untuk 4 orientasi panah (down, up, right, left):
     * Memastikan lebar 1.8mm, panjang 2.4mm, titik polygon tanpa satuan mm,
     * dan ujung runcing menyentuh tepi bentuk target.
     */
    public function test_build_arrow_four_orientations(): void
    {
        $router = new FlowchartRouter;
        $shape = [
            'type' => 'process',
            'cx' => 50.0,
            'cy' => '50%',
            'w' => 24.0,
            'h' => 11.0,
            'left' => 38.0,
            'right' => 62.0,
        ];

        // 1. Orientasi 'down' (turun menuju tepi atas bentuk: y = 10 - 5.5 = 4.5)
        $arrowDown = $router->buildArrow($shape, 'down');
        $this->assertSame('down', $arrowDown['direction']);
        $this->assertSame('top', $arrowDown['targetEdge']);
        $this->assertEqualsWithDelta(50.0, $arrowDown['polygon']['tip']['x'], 0.001);
        $this->assertEqualsWithDelta(4.50, $arrowDown['polygon']['tip']['y'], 0.001);
        // Base berjarak panjang 2.4mm (y = 2.1) dan lebar 1.8mm (x = 49.1 dan 50.9)
        $this->assertEqualsWithDelta(2.10, $arrowDown['polygon']['base1']['y'], 0.001);
        $this->assertEqualsWithDelta(2.10, $arrowDown['polygon']['base2']['y'], 0.001);
        $this->assertEqualsWithDelta(49.10, $arrowDown['polygon']['base1']['x'], 0.001);
        $this->assertEqualsWithDelta(50.90, $arrowDown['polygon']['base2']['x'], 0.001);
        $this->assertStringNotContainsString('mm', $arrowDown['points']);
        $this->assertSame('50.00,4.50 49.10,2.10 50.90,2.10', $arrowDown['points']);

        // 2. Orientasi 'up' (naik menuju tepi bawah bentuk: y = 10 + 5.5 = 15.5)
        $arrowUp = $router->buildArrow($shape, 'up');
        $this->assertSame('up', $arrowUp['direction']);
        $this->assertSame('bottom', $arrowUp['targetEdge']);
        $this->assertEqualsWithDelta(50.0, $arrowUp['polygon']['tip']['x'], 0.001);
        $this->assertEqualsWithDelta(15.50, $arrowUp['polygon']['tip']['y'], 0.001);
        // Base berjarak panjang 2.4mm (y = 17.9) dan lebar 1.8mm (x = 49.1 dan 50.9)
        $this->assertEqualsWithDelta(17.90, $arrowUp['polygon']['base1']['y'], 0.001);
        $this->assertEqualsWithDelta(17.90, $arrowUp['polygon']['base2']['y'], 0.001);
        $this->assertEqualsWithDelta(49.10, $arrowUp['polygon']['base1']['x'], 0.001);
        $this->assertEqualsWithDelta(50.90, $arrowUp['polygon']['base2']['x'], 0.001);
        $this->assertStringNotContainsString('mm', $arrowUp['points']);
        $this->assertSame('50.00,15.50 49.10,17.90 50.90,17.90', $arrowUp['points']);

        // 3. Orientasi 'right' (ke kanan menuju tepi kiri bentuk: x = 50 - 12 = 38.0)
        $arrowRight = $router->buildArrow($shape, 'right');
        $this->assertSame('right', $arrowRight['direction']);
        $this->assertSame('left', $arrowRight['targetEdge']);
        $this->assertEqualsWithDelta(38.00, $arrowRight['polygon']['tip']['x'], 0.001);
        $this->assertEqualsWithDelta(10.00, $arrowRight['polygon']['tip']['y'], 0.001);
        // Base berjarak panjang 2.4mm (x = 35.6) dan lebar 1.8mm (y = 9.1 dan 10.9)
        $this->assertEqualsWithDelta(35.60, $arrowRight['polygon']['base1']['x'], 0.001);
        $this->assertEqualsWithDelta(35.60, $arrowRight['polygon']['base2']['x'], 0.001);
        $this->assertEqualsWithDelta(9.10, $arrowRight['polygon']['base1']['y'], 0.001);
        $this->assertEqualsWithDelta(10.90, $arrowRight['polygon']['base2']['y'], 0.001);
        $this->assertStringNotContainsString('mm', $arrowRight['points']);
        $this->assertSame('38.00,10.00 35.60,9.10 35.60,10.90', $arrowRight['points']);

        // 4. Orientasi 'left' (ke kiri menuju tepi kanan bentuk: x = 50 + 12 = 62.0)
        $arrowLeft = $router->buildArrow($shape, 'left');
        $this->assertSame('left', $arrowLeft['direction']);
        $this->assertSame('right', $arrowLeft['targetEdge']);
        $this->assertEqualsWithDelta(62.00, $arrowLeft['polygon']['tip']['x'], 0.001);
        $this->assertEqualsWithDelta(10.00, $arrowLeft['polygon']['tip']['y'], 0.001);
        // Base berjarak panjang 2.4mm (x = 64.4) dan lebar 1.8mm (y = 9.1 dan 10.9)
        $this->assertEqualsWithDelta(64.40, $arrowLeft['polygon']['base1']['x'], 0.001);
        $this->assertEqualsWithDelta(64.40, $arrowLeft['polygon']['base2']['x'], 0.001);
        $this->assertEqualsWithDelta(9.10, $arrowLeft['polygon']['base1']['y'], 0.001);
        $this->assertEqualsWithDelta(10.90, $arrowLeft['polygon']['base2']['y'], 0.001);
        $this->assertStringNotContainsString('mm', $arrowLeft['points']);
        $this->assertSame('62.00,10.00 64.40,9.10 64.40,10.90', $arrowLeft['points']);
    }

    /**
     * 11. Konsistensi Preview dan Print:
     * Memastikan preview dan halaman print memakai data yang sama (single source of truth).
     * Aktivitas di pelaksana ke-2 menghasilkan bentuk di kolom ke-2 (indeks 1) pada keduanya.
     */
    public function test_preview_and_print_share_same_data_and_activity_on_second_executor_maps_to_second_column(): void
    {
        $user = User::factory()->create();
        $sop = Sop::create([
            'user_id' => $user->id,
            'status' => 'draft',
            'current_version' => 1,
            'nama_sop' => 'SOP Uji Konsistensi Cetak',
            'bagian_tim_kerja' => 'Subbagian Umum',
        ]);

        $ex1 = SopExecutor::create(['sop_id' => $sop->id, 'nama' => 'Kepala BPS',     'urutan' => 1]);
        $ex2 = SopExecutor::create(['sop_id' => $sop->id, 'nama' => 'Kasubbag Umum',  'urutan' => 2]);
        $ex3 = SopExecutor::create(['sop_id' => $sop->id, 'nama' => 'Staf Pelaksana', 'urutan' => 3]);

        $act1 = SopActivity::create([
            'sop_id' => $sop->id,
            'urutan' => 1,
            'uraian' => 'Aktivitas oleh Kasubbag (Pelaksana ke-2)',
            'executor_id' => $ex2->id,
            'shape' => 'start',
        ]);

        $act2 = SopActivity::create([
            'sop_id' => $sop->id,
            'urutan' => 2,
            'uraian' => 'Aktivitas oleh Kepala (Pelaksana ke-1)',
            'executor_id' => $ex1->id,
            'shape' => 'end',
        ]);

        $act1->update(['next_activity_id' => $act2->id]);

        // 1. Jalankan router dengan state array seperti di preview Livewire
        $previewResult = FlowchartRouter::route(
            $sop,
            $sop->executors()->orderBy('urutan')->get()->toArray(),
            $sop->activities()->orderBy('urutan')->get()->toArray()
        );

        // 2. Jalankan router langsung dengan model Sop seperti di cetak/print
        $printResult = FlowchartRouter::route($sop);

        // Keduanya harus memiliki 2 baris
        $this->assertCount(2, $previewResult['rows']);
        $this->assertCount(2, $printResult['rows']);

        // Aktivitas pertama (oleh pelaksana ke-2) harus berada di kolom ke-2 (indeks 1) pada keduanya
        $this->assertSame(1, $previewResult['rows'][0]['col']);
        $this->assertSame(1, $printResult['rows'][0]['col']);

        // Aktivitas kedua (oleh pelaksana ke-1) harus berada di kolom ke-1 (indeks 0) pada keduanya
        $this->assertSame(0, $previewResult['rows'][1]['col']);
        $this->assertSame(0, $printResult['rows'][1]['col']);

        // Koordinat CX identik di keduanya
        $this->assertEqualsWithDelta(
            $previewResult['rows'][0]['shape']['cx'],
            $printResult['rows'][0]['shape']['cx'],
            0.001
        );

        // Kedua hasil memiliki panah menuju baris kedua dengan arah 'down' dan titik polygon identik
        $this->assertSame('down', $previewResult['rows'][1]['arrows'][0]['direction']);
        $this->assertSame('down', $printResult['rows'][1]['arrows'][0]['direction']);
        $this->assertSame(
            $previewResult['rows'][1]['arrows'][0]['points'],
            $printResult['rows'][1]['arrows'][0]['points']
        );
    }

    /**
     * Helper assertion: memastikan tidak ada dua segmen collinear yang overlap per baris.
     * Dua segmen horizontal tidak boleh berada pada y yang sama (selisih < 0.6 mm) dengan rentang x beririsan.
     * Dua segmen vertikal tidak boleh berada pada x yang sama (selisih < 0.6 mm) dengan rentang y beririsan.
     */
    public function assertNoCollinearOverlap(array $primitives): void
    {
        $rows = $primitives['rows'] ?? [];
        foreach ($rows as $rIdx => $row) {
            $lines = $row['lines'] ?? [];
            $n = count($lines);
            for ($i = 0; $i < $n; $i++) {
                for ($j = $i + 1; $j < $n; $j++) {
                    $l1 = $lines[$i];
                    $l2 = $lines[$j];

                    $isH1 = abs($l1['y1'] - $l1['y2']) < 0.001;
                    $isH2 = abs($l2['y1'] - $l2['y2']) < 0.001;
                    $isV1 = abs($l1['x1'] - $l1['x2']) < 0.001;
                    $isV2 = abs($l2['x1'] - $l2['x2']) < 0.001;

                    if ($isH1 && $isH2) {
                        $yDiff = abs($l1['y1'] - $l2['y1']);
                        if ($yDiff < 0.6) {
                            $min1 = min($l1['x1'], $l1['x2']);
                            $max1 = max($l1['x1'], $l1['x2']);
                            $min2 = min($l2['x1'], $l2['x2']);
                            $max2 = max($l2['x1'], $l2['x2']);

                            $overlap = min($max1, $max2) - max($min1, $min2);
                            $this->assertLessThanOrEqual(
                                0.01,
                                $overlap,
                                "Baris $rIdx memiliki overlap collinear horizontal sebesar {$overlap}mm di y={$l1['y1']} antara segmen $i dan $j."
                            );
                        }
                    } elseif ($isV1 && $isV2) {
                        $xDiff = abs($l1['x1'] - $l2['x1']);
                        if ($xDiff < 0.6) {
                            $min1 = min($l1['y1'], $l1['y2']);
                            $max1 = max($l1['y1'], $l1['y2']);
                            $min2 = min($l2['y1'], $l2['y2']);
                            $max2 = max($l2['y1'], $l2['y2']);

                            $overlap = min($max1, $max2) - max($min1, $min2);
                            $this->assertLessThanOrEqual(
                                0.01,
                                $overlap,
                                "Baris $rIdx memiliki overlap collinear vertikal sebesar {$overlap}mm di x={$l1['x1']} antara segmen $i dan $j."
                            );
                        }
                    }
                }
            }
        }
    }

    /**
     * 12. Keputusan dengan Ya -> baris berikutnya, Tidak -> baris awal di kolom beda:
     * (SOP dummy: 1 Mulai(Kepala BPS) -> 2 Keputusan(Staf Pelaksana): Ya->3 Selesai(Kepala BPS), Tidak->1 Mulai).
     * - Tidak ada dua segmen yang overlap collinear (assertNoCollinearOverlap).
     * - Titik keluar kedua cabang berbeda.
     * - Ya keluar dari BAWAH belah ketupat (y=17.0mm, ±85% tinggi baris).
     * - Tidak keluar dari sisi yang menghadap target (kiri).
     * - Garis balik Tidak ke Mulai tidak berimpit dengan garis Mulai -> Keputusan.
     */
    public function test_decision_branch_yes_next_row_no_loop_back_different_columns(): void
    {
        $activities = [
            ['id' => 1, 'urutan' => 1, 'executor_id' => 3, 'shape' => 'start',    'next_activity_id' => 2],
            ['id' => 2, 'urutan' => 2, 'executor_id' => 1, 'shape' => 'decision', 'yes_activity_id' => 3, 'no_activity_id' => 1],
            ['id' => 3, 'urutan' => 3, 'executor_id' => 3, 'shape' => 'end',      'next_activity_id' => null],
        ];

        // 3 Pelaksana: 1: Staf Pelaksana (col 0), 2: Kasubbag (col 1), 3: Kepala BPS (col 2)
        $customExecutors = [
            ['id' => 3, 'nama' => 'Kepala BPS',     'urutan' => 1], // col 0
            ['id' => 2, 'nama' => 'Kasubbag Umum',  'urutan' => 2], // col 1
            ['id' => 1, 'nama' => 'Staf Pelaksana', 'urutan' => 3], // col 2
        ];

        $result = FlowchartRouter::route(null, $customExecutors, $activities);
        $rows = $result['rows'];

        // a) assertNoCollinearOverlap
        $this->assertNoCollinearOverlap($result);

        // b) Row 1 adalah Keputusan di col 2
        $rowDec = $rows[1];
        $this->assertSame(2, $rowDec['col']);
        $this->assertSame('decision', $rowDec['shape']['type']);

        // Cabang Ya keluar dari BAWAH: turun >= 4mm dulu dari sudut bawah belah ketupat lalu horizontal
        $yTurnExpected = min($rowDec['shape']['height'] - 0.8, max($rowDec['shape']['bottom'] + 4.0, $rowDec['shape']['height'] * 0.85));
        $yesHLine = array_values(array_filter($rowDec['lines'], fn ($l) => abs($l['y1'] - $yTurnExpected) < 0.001 && abs($l['y2'] - $yTurnExpected) < 0.001));
        $this->assertNotEmpty($yesHLine, "Cabang Ya harus keluar dari bawah (y={$yTurnExpected}mm)");
        $this->assertEqualsWithDelta($rowDec['shape']['cx'], $yesHLine[0]['x1'], 0.001);
        $this->assertEqualsWithDelta($rows[2]['shape']['cx'], $yesHLine[0]['x2'], 0.001);

        // Cabang Tidak keluar dari KIRI (menghadap col 0): garis horizontal di cy bentuk
        $yExitExpected = $rowDec['shape']['cy'];
        $noHLine = array_values(array_filter($rowDec['lines'], fn ($l) => abs($l['y1'] - $yExitExpected) < 0.001 && abs($l['y2'] - $yExitExpected) < 0.001));
        $this->assertNotEmpty($noHLine, "Cabang Tidak harus keluar dari sisi kiri di y={$yExitExpected}mm");
        $this->assertEqualsWithDelta($rowDec['shape']['left'], $noHLine[0]['x1'], 0.001);

        // Titik keluar kedua cabang berbeda
        $this->assertNotEquals($yesHLine[0]['y1'], $noHLine[0]['y1']);

        // c) Garis balik ke Mulai tidak berimpit dengan garis Mulai -> Keputusan di baris 0
        // Mulai -> Keputusan keluar dari port kanan (horizontal), sedangkan Tidak -> Mulai masuk ke port bawah (vertical-up)
        $row0 = $rows[0];
        $outHLineRow0 = array_values(array_filter($row0['lines'], fn ($l) => $l['type'] === 'horizontal'))[0];
        $entryVLineRow0 = array_values(array_filter($row0['lines'], fn ($l) => $l['type'] === 'vertical-up'))[0];

        $this->assertEqualsWithDelta($row0['shape']['right'], $outHLineRow0['x1'], 0.01);
        $this->assertEqualsWithDelta($row0['shape']['cx'], $entryVLineRow0['x1'], 0.01);
        $this->assertEquals('up', $row0['arrows'][0]['direction']);
        $this->assertEquals('bottom', $row0['arrows'][0]['targetEdge']);

        // d) Label Ya dan Tidak ada dan berjarak <= 6mm dari titik keluar masing-masing
        $labelsDec = $rowDec['labels'];
        $labelTexts = array_column($labelsDec, 'text');
        $this->assertContains('Ya', $labelTexts);
        $this->assertContains('Tidak', $labelTexts);

        $yaLbl = array_values(array_filter($labelsDec, fn ($l) => $l['text'] === 'Ya'))[0];
        $tidakLbl = array_values(array_filter($labelsDec, fn ($l) => $l['text'] === 'Tidak'))[0];

        // Ya label dekat titik keluar bawah (<= 6mm)
        $distYa = hypot($yaLbl['x'] - $rowDec['shape']['cx'], $yaLbl['y'] - $rowDec['shape']['bottom']);
        $this->assertLessThanOrEqual(6.0, $distYa);
        // Tidak label dekat titik keluar samping kiri (<= 6mm)
        $distTidak = hypot($tidakLbl['x'] - $rowDec['shape']['left'], $tidakLbl['y'] - $rowDec['shape']['cy']);
        $this->assertLessThanOrEqual(6.0, $distTidak);
    }

    /**
     * 13. Keputusan dengan Ya dan Tidak sama-sama lompat (bukan baris berikutnya):
     * Keduanya harus menggunakan dua sisi yang berbeda (tidak boleh menumpuk di sisi yang sama).
     */
    public function test_decision_both_branches_jump_use_different_sides(): void
    {
        $activities = [
            ['id' => 10, 'urutan' => 1, 'executor_id' => 2, 'shape' => 'process',  'next_activity_id' => 11],
            ['id' => 11, 'urutan' => 2, 'executor_id' => 2, 'shape' => 'decision', 'yes_activity_id' => 13, 'no_activity_id' => 14],
            ['id' => 12, 'urutan' => 3, 'executor_id' => 1, 'shape' => 'process',  'next_activity_id' => 13],
            ['id' => 13, 'urutan' => 4, 'executor_id' => 3, 'shape' => 'process',  'next_activity_id' => 14],
            ['id' => 14, 'urutan' => 5, 'executor_id' => 1, 'shape' => 'end',      'next_activity_id' => null],
        ];

        $result = FlowchartRouter::route(null, $this->executors, $activities);
        $rowDec = $result['rows'][1];

        // Memastikan tidak ada dua segmen collinear yang overlap
        $this->assertNoCollinearOverlap($result);

        // Ya menuju act 13 (col 2, kanan dari col 1) -> keluar sisi kanan
        // Tidak menuju act 14 (col 0, kiri dari col 1) -> keluar sisi kiri
        $hLines = array_values(array_filter($rowDec['lines'], fn ($l) => $l['type'] === 'horizontal'));
        $this->assertGreaterThanOrEqual(2, count($hLines));

        $exitXCoords = array_unique(array_map(fn ($l) => $l['x1'], $hLines));
        $this->assertGreaterThanOrEqual(2, count($exitXCoords), 'Kedua cabang keputusan harus keluar dari sisi berbeda.');
    }

    /**
     * 14. Garis balik ke Mulai tidak berimpit dengan garis Mulai -> Keputusan:
     * Titik sambung masuk dan keluar pada sisi yang sama digeser minimal 1.5 mm.
     */
    public function test_loop_back_to_start_does_not_overlap_start_outgoing_line(): void
    {
        $activities = [
            ['id' => 1, 'urutan' => 1, 'executor_id' => 1, 'shape' => 'start',    'next_activity_id' => 2],
            ['id' => 2, 'urutan' => 2, 'executor_id' => 3, 'shape' => 'decision', 'yes_activity_id' => 3, 'no_activity_id' => 1],
            ['id' => 3, 'urutan' => 3, 'executor_id' => 3, 'shape' => 'end',      'next_activity_id' => null],
        ];

        $result = FlowchartRouter::route(null, $this->executors, $activities);
        $this->assertNoCollinearOverlap($result);

        $row0 = $result['rows'][0];
        $outLine = array_values(array_filter($row0['lines'], fn ($l) => $l['type'] === 'horizontal'))[0];
        $entryLine = array_values(array_filter($row0['lines'], fn ($l) => $l['type'] === 'vertical-up'))[0];

        // Satu-port-satu-garis: keluar dari sisi kanan, masuk dari sisi bawah (tidak berbagi port yang sama)
        $this->assertEqualsWithDelta($row0['shape']['right'], $outLine['x1'], 0.01);
        $this->assertEqualsWithDelta($row0['shape']['cx'], $entryLine['x1'], 0.01);
        $this->assertEquals('up', $row0['arrows'][0]['direction']);
    }

    /**
     * 15. Ukuran label Ya/Tidak pada HTML hasil render:
     * - Memastikan konstanta FlowchartRouter::FONT_SIZE_LABEL_MM = 2.5
     * - Memastikan elemen <text> pada SVG di HTML hasil render memiliki font-size <= 3 (mm)
     * - Memastikan paint-order: stroke dan stroke-width="0.6" diterapkan
     */
    public function test_label_font_size_in_rendered_html_is_less_than_or_equal_to_three_mm(): void
    {
        $this->assertEquals(2.5, FlowchartRouter::FONT_SIZE_LABEL_MM);

        $activities = [
            ['id' => 1, 'urutan' => 1, 'executor_id' => 1, 'shape' => 'start',    'next_activity_id' => 2],
            ['id' => 2, 'urutan' => 2, 'executor_id' => 2, 'shape' => 'decision', 'yes_activity_id' => 3, 'no_activity_id' => 1],
            ['id' => 3, 'urutan' => 3, 'executor_id' => 3, 'shape' => 'end',      'next_activity_id' => null],
        ];

        $html = view('sop.partials.table', [
            'sop' => null,
            'executors' => $this->executors,
            'activities' => $activities,
        ])->render();

        preg_match_all('/<text\s+([^>]+)>(.*?)<\/text>/is', $html, $matches, PREG_SET_ORDER);
        $this->assertNotEmpty($matches, 'Harus ada elemen <text> yang dirender.');

        $foundLabel = false;
        foreach ($matches as $match) {
            $attributes = $match[1];
            $textContent = trim($match[2]);

            // Cek font-size attribute
            if (preg_match('/font-size="([^"]+)"/i', $attributes, $fsMatch)) {
                $fontSize = (float) $fsMatch[1];
                $this->assertLessThanOrEqual(3.0, $fontSize, "font-size ($fontSize) pada teks '{$textContent}' harus <= 3 (mm)");
            }

            if (in_array($textContent, ['Ya', 'Tidak'], true)) {
                $foundLabel = true;
                $this->assertStringContainsString('paint-order="stroke fill"', $attributes);
                $this->assertStringContainsString('stroke="#ffffff"', $attributes);
                $this->assertStringContainsString('stroke-width="0.8"', $attributes);
                $this->assertStringContainsString('font-family="Arial, \'Liberation Sans\', sans-serif"', $attributes);
                $this->assertStringContainsString('font-size="2.5"', $attributes);
            }
        }

        $this->assertTrue($foundLabel, 'Label Ya/Tidak harus ditemukan pada elemen <text>');
    }

    /**
     * 16. Kasus 5 pelaksana:
     * Memastikan x_center tiap bentuk berada tepat di tengah kolom masing-masing dan lebar bentuk >= 12mm.
     */
    public function test_five_executors_centering_and_shape_width_minimum(): void
    {
        $executors = [
            ['id' => 1, 'nama' => 'Staf Pelaksana', 'urutan' => 1],
            ['id' => 2, 'nama' => 'Ketua Tim',     'urutan' => 2],
            ['id' => 3, 'nama' => 'Kasubbag Umum',  'urutan' => 3],
            ['id' => 4, 'nama' => 'PPK',            'urutan' => 4],
            ['id' => 5, 'nama' => 'Kepala BPS',     'urutan' => 5],
        ];

        $activities = [];
        for ($i = 1; $i <= 5; $i++) {
            $activities[] = [
                'id' => $i,
                'urutan' => $i,
                'executor_id' => $i,
                'shape' => ($i === 1) ? 'start' : (($i === 5) ? 'end' : 'process'),
                'next_activity_id' => ($i < 5) ? ($i + 1) : null,
            ];
        }

        $result = FlowchartRouter::route(null, $executors, $activities);
        $rows = $result['rows'];

        $this->assertCount(5, $rows);

        $offset = FlowchartRouter::getExecutorOffset(); // 58.0mm
        $colWidth = FlowchartRouter::TOTAL_EXECUTOR_WIDTH_MM / 5; // 26.2mm

        for ($i = 0; $i < 5; $i++) {
            $shape = $rows[$i]['shape'];
            $expectedCx = $offset + ($i * $colWidth) + ($colWidth / 2.0);

            $this->assertEqualsWithDelta($expectedCx, $shape['cx'], 0.001, "x_center pelaksana {$i} harus tepat di tengah kolom.");
            $this->assertGreaterThanOrEqual(12.0, $shape['w'], "Lebar bentuk pelaksana {$i} tidak boleh < 12mm.");
            $this->assertEqualsWithDelta(min(24.0, max(12.0, $colWidth - 6.0)), $shape['w'], 0.001);
        }
    }

    /**
     * 17. Router halaman 2:
     * Memastikan panah masuk dari halaman 1 tergambar dari batas atas (y=0) ke bentuk pertama.
     */
    public function test_router_page_two_incoming_arrow_from_page_one(): void
    {
        $executors = [
            ['id' => 1, 'nama' => 'Pelaksana 1', 'urutan' => 1],
        ];

        // Halaman 2 hanya berisi aktivitas id 2
        $page2Activities = [
            ['id' => 2, 'urutan' => 2, 'executor_id' => 1, 'shape' => 'process', 'next_activity_id' => null],
        ];

        $activityPageMap = [
            '1' => ['page' => 2, 'local_index' => 0, 'targets' => ['2']],
            '2' => ['page' => 3, 'local_index' => 0, 'targets' => []],
        ];

        // Router dipanggil untuk halaman 3 (halaman kedua dari tabel SOP)
        $result = FlowchartRouter::route(null, $executors, $page2Activities, $activityPageMap, 3);
        $row = $result['rows'][0];

        // Garis masuk dari atas: y1 = 0.0
        $incomingLines = array_filter($row['lines'], fn ($l) => ($l['type'] ?? '') === 'interpage-incoming-down');
        $this->assertNotEmpty($incomingLines, 'Harus ada garis masuk dari batas atas halaman.');
        $inLine = array_values($incomingLines)[0];
        $this->assertEquals(0.0, $inLine['y1']);

        // Panah mengarah ke bawah di tepi atas bentuk
        $this->assertNotEmpty($row['arrows']);
        $this->assertEquals('down', $row['arrows'][0]['direction']);
        $this->assertEquals('top', $row['arrows'][0]['targetEdge']);
    }

    /**
     * 18. Baris terakhir halaman 1:
     * Memastikan panah ke halaman 2 tergambar sampai batas bawah halaman (y = tinggi baris).
     */
    public function test_last_row_page_one_outgoing_arrow_to_page_two(): void
    {
        $executors = [
            ['id' => 1, 'nama' => 'Pelaksana 1', 'urutan' => 1],
        ];

        // Halaman 1 berisi aktivitas id 1
        $page1Activities = [
            ['id' => 1, 'urutan' => 1, 'executor_id' => 1, 'shape' => 'start', 'next_activity_id' => 2],
        ];

        $activityPageMap = [
            '1' => ['page' => 2, 'local_index' => 0, 'targets' => ['2']],
            '2' => ['page' => 3, 'local_index' => 0, 'targets' => []],
        ];

        // Router dipanggil untuk halaman 2 (halaman pertama dari tabel SOP)
        $result = FlowchartRouter::route(null, $executors, $page1Activities, $activityPageMap, 2);
        $row = $result['rows'][0];

        // Garis keluar ke batas bawah: y2 = row height (18.0mm)
        $outgoingLines = array_filter($row['lines'], fn ($l) => ($l['type'] ?? '') === 'interpage-down');
        $this->assertNotEmpty($outgoingLines, 'Harus ada garis keluar ke batas bawah halaman.');
        $outLine = array_values($outgoingLines)[0];
        $this->assertEquals(FlowchartRouter::DEFAULT_MIN_ROW_HEIGHT_MM, $outLine['y2']);
    }

    /**
     * 19. Unit test fungsi arrowhead(xt, yt, arah) untuk keempat arah:
     * - Titik tengah alas segitiga == ujung garis (selisih <= 0.01mm)
     * - Jarak ujung panah ke ujung garis == 2.4mm
     * - Lebar alas == 1.8mm
     */
    public function test_arrowhead_function_all_four_directions(): void
    {
        $xt = 100.0;
        $yt = 12.0;

        $cases = [
            'turun' => ['expected_base' => ['x' => 100.0, 'y' => 9.6]],
            'naik' => ['expected_base' => ['x' => 100.0, 'y' => 14.4]],
            'kanan' => ['expected_base' => ['x' => 97.6, 'y' => 12.0]],
            'kiri' => ['expected_base' => ['x' => 102.4, 'y' => 12.0]],
        ];

        foreach ($cases as $arah => $cfg) {
            $arr = FlowchartRouter::arrowhead($xt, $yt, $arah);

            $tip = $arr['tip'];
            $b1 = $arr['base1'];
            $b2 = $arr['base2'];
            $baseCenter = $arr['baseCenter'];

            $this->assertEqualsWithDelta($xt, $tip['x'], 0.001);
            $this->assertEqualsWithDelta($yt, $tip['y'], 0.001);

            // Midpoint of triangle base == baseCenter (line end) within <= 0.01mm
            $midX = ($b1['x'] + $b2['x']) / 2.0;
            $midY = ($b1['y'] + $b2['y']) / 2.0;
            $this->assertEqualsWithDelta($cfg['expected_base']['x'], $midX, 0.01, "Midpoint X gagal untuk arah {$arah}");
            $this->assertEqualsWithDelta($cfg['expected_base']['y'], $midY, 0.01, "Midpoint Y gagal untuk arah {$arah}");
            $this->assertEqualsWithDelta($midX, $baseCenter['x'], 0.01);
            $this->assertEqualsWithDelta($midY, $baseCenter['y'], 0.01);

            // Distance from tip to line end (baseCenter) == 2.4mm
            $dist = hypot($tip['x'] - $baseCenter['x'], $tip['y'] - $baseCenter['y']);
            $this->assertEqualsWithDelta(2.4, $dist, 0.01, "Jarak tip ke baseCenter harus 2.4mm untuk arah {$arah}");

            // Base width == 1.8mm
            $width = hypot($b2['x'] - $b1['x'], $b2['y'] - $b1['y']);
            $this->assertEqualsWithDelta(1.8, $width, 0.01, "Lebar alas harus 1.8mm untuk arah {$arah}");
        }
    }

    /**
     * 20. Pemilihan sisi otomatis dan manual pada belah ketupat (keputusan):
     * - Bila Ya menuju kolom kanan dan Tidak menuju kolom kiri, Ya keluar dari kanan dan Tidak dari kiri.
     * - Pengaturan manual yes_side dan no_side dihormati oleh router; bila satu cabang manual dan cabang lain otomatis,
     *   cabang otomatis menghindari sisi yang sudah dipakai.
     */
    public function test_decision_automatic_and_manual_side_selection(): void
    {
        // Kasus A: Otomatis - Keputusan di col 1 (Kasubbag), Ya -> col 2 (kanan), Tidak -> col 0 (kiri)
        $activitiesAuto = [
            ['id' => 1, 'urutan' => 1, 'executor_id' => 2, 'shape' => 'decision', 'yes_activity_id' => 2, 'no_activity_id' => 3],
            ['id' => 2, 'urutan' => 2, 'executor_id' => 3, 'shape' => 'process',  'next_activity_id' => 3],
            ['id' => 3, 'urutan' => 3, 'executor_id' => 1, 'shape' => 'end',      'next_activity_id' => null],
        ];

        $resAuto = FlowchartRouter::route(null, $this->executors, $activitiesAuto);
        $decAuto = $resAuto['rows'][0];

        $yaAuto = collect($decAuto['labels'])->firstWhere('text', 'Ya');
        $tidakAuto = collect($decAuto['labels'])->firstWhere('text', 'Tidak');
        $this->assertNotNull($yaAuto);
        $this->assertNotNull($tidakAuto);
        // Ya di kanan (> cx), Tidak di kiri (< cx)
        $this->assertGreaterThan($decAuto['shape']['cx'], $yaAuto['x'], 'Label Ya harus keluar dari sisi kanan');
        $this->assertLessThan($decAuto['shape']['cx'], $tidakAuto['x'], 'Label Tidak harus keluar dari sisi kiri');

        // Kasus B: Manual override - Ya dipaksa keluar dari 'bawah', Tidak otomatis (menghindari bawah -> keluar kiri)
        $activitiesManual = [
            [
                'id' => 1,
                'urutan' => 1,
                'executor_id' => 2,
                'shape' => 'decision',
                'yes_activity_id' => 2,
                'no_activity_id' => 3,
                'yes_side' => 'bawah',
                'no_side' => null,
            ],
            ['id' => 2, 'urutan' => 2, 'executor_id' => 3, 'shape' => 'process', 'next_activity_id' => 3],
            ['id' => 3, 'urutan' => 3, 'executor_id' => 1, 'shape' => 'end',     'next_activity_id' => null],
        ];

        $resManual = FlowchartRouter::route(null, $this->executors, $activitiesManual);
        $decManual = $resManual['rows'][0];

        $yaManual = collect($decManual['labels'])->firstWhere('text', 'Ya');
        $tidakManual = collect($decManual['labels'])->firstWhere('text', 'Tidak');
        $this->assertNotNull($yaManual);
        $this->assertNotNull($tidakManual);

        // Ya keluar dari bawah (y > shape bottom), Tidak keluar dari kiri (x < shape left)
        $this->assertGreaterThan($decManual['shape']['bottom'], $yaManual['y'], 'Ya manual bawah harus di bawah sudut bawah belah ketupat');
        $this->assertLessThan($decManual['shape']['left'], $tidakManual['x'], 'Tidak otomatis harus keluar dari sisi kiri');
    }

    /**
     * 21. Penempatan label berbasis deteksi tabrakan pada SOP dummy cuti dan SOP dua keputusan berurutan:
     * - Tidak ada label yang berpotongan dengan bentuk apa pun, segmen garis mana pun, atau label lain.
     * - Semua label berada di dalam batas .sop-page.
     * - Label "Ya" dan "Tidak" berada pada posisi yang berbeda dan masing-masing berjarak <= 6mm dari titik keluar cabangnya.
     */
    public function test_collision_free_labels_on_dummy_cuti_and_two_consecutive_decisions(): void
    {
        // Skenario 1: SOP Dummy Cuti (5 aktivitas dengan 1 keputusan)
        $cutiActivities = [
            ['id' => 1, 'urutan' => 1, 'executor_id' => 1, 'shape' => 'start',    'next_activity_id' => 2],
            ['id' => 2, 'urutan' => 2, 'executor_id' => 2, 'shape' => 'decision', 'yes_activity_id' => 3, 'no_activity_id' => 1],
            ['id' => 3, 'urutan' => 3, 'executor_id' => 3, 'shape' => 'decision', 'yes_activity_id' => 4, 'no_activity_id' => 2],
            ['id' => 4, 'urutan' => 4, 'executor_id' => 2, 'shape' => 'process',  'next_activity_id' => 5],
            ['id' => 5, 'urutan' => 5, 'executor_id' => 1, 'shape' => 'end',      'next_activity_id' => null],
        ];

        // Skenario 2: Dua keputusan berurutan di kolom yang sama dengan cabang saling silang
        $consecutiveDecisions = [
            ['id' => 10, 'urutan' => 1, 'executor_id' => 1, 'shape' => 'start',    'next_activity_id' => 11],
            ['id' => 11, 'urutan' => 2, 'executor_id' => 2, 'shape' => 'decision', 'yes_activity_id' => 12, 'no_activity_id' => 13],
            ['id' => 12, 'urutan' => 3, 'executor_id' => 2, 'shape' => 'decision', 'yes_activity_id' => 14, 'no_activity_id' => 10],
            ['id' => 13, 'urutan' => 4, 'executor_id' => 3, 'shape' => 'process',  'next_activity_id' => 14],
            ['id' => 14, 'urutan' => 5, 'executor_id' => 1, 'shape' => 'end',      'next_activity_id' => null],
        ];

        foreach ([$cutiActivities, $consecutiveDecisions] as $sIdx => $acts) {
            $result = FlowchartRouter::route(null, $this->executors, $acts);
            $this->assertNoCollinearOverlap($result);

            foreach ($result['rows'] as $rIdx => $row) {
                $labels = $row['labels'] ?? [];
                if (empty($labels)) {
                    continue;
                }

                $rowH = (float) ($row['height'] ?? 22.0);
                $shape = $row['shape'];

                // Pastikan ada Ya dan Tidak pada posisi berbeda
                $this->assertCount(2, $labels, "Baris keputusan {$rIdx} (skenario {$sIdx}) harus memiliki 2 label");
                $l0 = $labels[0];
                $l1 = $labels[1];
                $this->assertNotEquals(
                    [$l0['x'], $l0['y']],
                    [$l1['x'], $l1['y']],
                    'Label Ya dan Tidak harus berada pada posisi yang berbeda'
                );

                // Tidak saling berpotongan antar label
                $box0 = FlowchartRouter::getLabelBoundingBox($l0);
                $box1 = FlowchartRouter::getLabelBoundingBox($l1);
                $labelsOverlap = ($box0['left'] < $box1['right'])
                    && ($box0['right'] > $box1['left'])
                    && ($box0['top'] < $box1['bottom'])
                    && ($box0['bottom'] > $box1['top']);
                $this->assertFalse($labelsOverlap, "Label Ya dan Tidak tidak boleh saling bertabrakan di baris {$rIdx}");

                $ports = [
                    ['x' => $shape['left'],  'y' => $shape['cy']],
                    ['x' => $shape['right'], 'y' => $shape['cy']],
                    ['x' => $shape['cx'],    'y' => $shape['bottom']],
                ];

                foreach ($labels as $lbl) {
                    $box = FlowchartRouter::getLabelBoundingBox($lbl);

                    // 1. Di dalam batas .sop-page (0..277 x 0..rowH)
                    $this->assertGreaterThanOrEqual(0.0, $box['left'], "Label {$lbl['text']} keluar batas kiri halaman");
                    $this->assertLessThanOrEqual(277.0, $box['right'], "Label {$lbl['text']} keluar batas kanan halaman");
                    $this->assertGreaterThanOrEqual(0.0, $box['top'], "Label {$lbl['text']} keluar batas atas baris");
                    $this->assertLessThanOrEqual($rowH, $box['bottom'], "Label {$lbl['text']} keluar batas bawah baris");

                    // 2. Tidak berpotongan dengan bounding box bentuk pada baris
                    $intersectsShape = ($box['left'] < $shape['right'])
                        && ($box['right'] > $shape['left'])
                        && ($box['top'] < $shape['bottom'])
                        && ($box['bottom'] > $shape['top']);
                    $this->assertFalse($intersectsShape, "Label {$lbl['text']} tidak boleh menabrak bentuk keputusan di baris {$rIdx}");

                    // 3. Tidak memotong segmen garis mana pun
                    foreach ($row['lines'] as $line) {
                        $segLeft = min($line['x1'], $line['x2']);
                        $segRight = max($line['x1'], $line['x2']);
                        $segTop = min($line['y1'], $line['y2']);
                        $segBottom = max($line['y1'], $line['y2']);

                        $intersectsLine = ($segRight > $box['left'])
                            && ($segLeft < $box['right'])
                            && ($segBottom > $box['top'])
                            && ($segTop < $box['bottom']);
                        $this->assertFalse($intersectsLine, "Label {$lbl['text']} tidak boleh memotong garis di baris {$rIdx}");
                    }

                    // 4. Jarak <= 6mm dari titik keluar cabangnya (port kiri/kanan/bawah)
                    $minDistToPort = min(array_map(fn ($p) => hypot($lbl['x'] - $p['x'], $lbl['y'] - $p['y']), $ports));
                    $this->assertLessThanOrEqual(6.0, $minDistToPort, "Label {$lbl['text']} harus berjarak <= 6mm dari port keluarnya");
                }
            }
        }
    }

    /**
     * 22. Kasus uji dari layar (8 aktivitas, 5 kolom pelaksana) dan seluruh invarian perutean (a)-(i):
     * baris 1 Mulai (kolom 1) -> 2 proses (kolom 2) -> 3 proses (kolom 5) -> 4 proses (kolom 3)
     * -> 5 proses (kolom 4) -> 6 proses (kolom 2) -> 7 KEPUTUSAN (kolom 3): Ya -> baris 8 (kolom 3), Tidak -> baris 5 (kolom 4).
     */
    public function test_eight_activities_five_executors_screen_case_and_all_invariants(): void
    {
        $executors5 = [
            ['id' => 1, 'nama' => 'Pelaksana 1', 'urutan' => 1],
            ['id' => 2, 'nama' => 'Pelaksana 2', 'urutan' => 2],
            ['id' => 3, 'nama' => 'Pelaksana 3', 'urutan' => 3],
            ['id' => 4, 'nama' => 'Pelaksana 4', 'urutan' => 4],
            ['id' => 5, 'nama' => 'Pelaksana 5', 'urutan' => 5],
        ];

        $screenActivities = [
            ['id' => 1, 'urutan' => 1, 'executor_id' => 1, 'shape' => 'start',    'next_activity_id' => 2],
            ['id' => 2, 'urutan' => 2, 'executor_id' => 2, 'shape' => 'process',  'next_activity_id' => 3],
            ['id' => 3, 'urutan' => 3, 'executor_id' => 5, 'shape' => 'process',  'next_activity_id' => 4],
            ['id' => 4, 'urutan' => 4, 'executor_id' => 3, 'shape' => 'process',  'next_activity_id' => 5],
            ['id' => 5, 'urutan' => 5, 'executor_id' => 4, 'shape' => 'process',  'next_activity_id' => 6],
            ['id' => 6, 'urutan' => 6, 'executor_id' => 2, 'shape' => 'process',  'next_activity_id' => 7],
            ['id' => 7, 'urutan' => 7, 'executor_id' => 3, 'shape' => 'decision', 'yes_activity_id' => 8, 'no_activity_id' => 5],
            ['id' => 8, 'urutan' => 8, 'executor_id' => 3, 'shape' => 'end',      'next_activity_id' => null],
        ];

        $result = FlowchartRouter::route(null, $executors5, $screenActivities);
        $paths = $result['paths'];
        $rows = $result['rows'];

        // (a) Cabang Tidak (7 -> 5) memiliki 2 segmen (1 belokan, rute L),
        //     port asal = kanan pada bentuk 7, port tujuan = bawah pada bentuk 5,
        //     kepala panah menghadap atas ('up').
        $pathTidak = collect($paths)->first(fn ($p) => $p['from_row'] === 6 && $p['to_row'] === 4 && $p['branch_label'] === 'Tidak');
        $this->assertNotNull($pathTidak, 'Jalur Tidak (7 -> 5) harus ada.');
        $this->assertSame(2, $pathTidak['segments'], 'Cabang Tidak (7 -> 5) harus memiliki tepat 2 segmen (rute L).');
        $this->assertSame(1, $pathTidak['turns'], 'Cabang Tidak (7 -> 5) harus memiliki tepat 1 belokan.');
        $this->assertSame('L', $pathTidak['kind']);
        $this->assertSame('right', $pathTidak['source_port'], 'Port asal cabang Tidak pada bentuk 7 harus kanan.');
        $this->assertSame('bottom', $pathTidak['target_port'], 'Port tujuan cabang Tidak pada bentuk 5 harus bawah.');
        $this->assertSame('up', $pathTidak['arrow_direction'], 'Kepala panah cabang Tidak pada bentuk 5 harus menghadap atas.');

        // Verifikasi juga kepala panah di baris 5 (index 4) menghadap atas dan menempel di tepi bawah bentuk 5
        $upArrowsRow5 = array_values(array_filter($rows[4]['arrows'], fn ($a) => $a['direction'] === 'up'));
        $this->assertCount(1, $upArrowsRow5);
        $this->assertEquals('bottom', $upArrowsRow5[0]['targetEdge']);
        $this->assertEqualsWithDelta($rows[4]['shape']['cx'], $upArrowsRow5[0]['polygon']['tip']['x'], 0.01);
        $this->assertEqualsWithDelta($rows[4]['shape']['bottom'], $upArrowsRow5[0]['polygon']['tip']['y'], 0.01);

        // (b), (c), (d), (e) Invarian jalur, port, segmen, dan bebas tabrakan bentuk
        $this->assertRoutingInvariantsBToE($result, 'screen_case_8_activities');

        // (f) Panah maju 1->2..6->7 dan Ya (7->8) tetap memiliki jumlah titik dan koordinat yang tepat
        $expectedForwardSpecs = [
            ['from' => 0, 'to' => 1, 'src_port' => 'right',  'tgt_port' => 'top', 'pts_count' => 3],
            ['from' => 1, 'to' => 2, 'src_port' => 'right',  'tgt_port' => 'top', 'pts_count' => 3],
            ['from' => 2, 'to' => 3, 'src_port' => 'left',   'tgt_port' => 'top', 'pts_count' => 3],
            ['from' => 3, 'to' => 4, 'src_port' => 'right',  'tgt_port' => 'top', 'pts_count' => 3],
            ['from' => 4, 'to' => 5, 'src_port' => 'left',   'tgt_port' => 'top', 'pts_count' => 3],
            ['from' => 5, 'to' => 6, 'src_port' => 'right',  'tgt_port' => 'top', 'pts_count' => 3],
            ['from' => 6, 'to' => 7, 'src_port' => 'bottom', 'tgt_port' => 'top', 'pts_count' => 2],
        ];
        foreach ($expectedForwardSpecs as $spec) {
            $fp = collect($paths)->first(fn ($p) => $p['from_row'] === $spec['from'] && $p['to_row'] === $spec['to']);
            $this->assertNotNull($fp, "Panah maju {$spec['from']} -> {$spec['to']} harus ada.");
            $this->assertSame($spec['src_port'], $fp['source_port']);
            $this->assertSame($spec['tgt_port'], $fp['target_port']);
            $this->assertCount($spec['pts_count'], $fp['points']);
        }

        // (g) Label Ya dan Tidak tidak berpotongan dengan bentuk, segmen garis, atau label lain, dan di dalam .sop-page
        $decRow = $rows[6];
        $this->assertCount(2, $decRow['labels']);
        foreach ($decRow['labels'] as $lbl) {
            $box = FlowchartRouter::getLabelBoundingBox($lbl);
            $this->assertGreaterThanOrEqual(0.0, $box['left']);
            $this->assertLessThanOrEqual(277.0, $box['right']);
            $this->assertGreaterThanOrEqual(0.0, $box['top']);
            $this->assertLessThanOrEqual($decRow['height'], $box['bottom']);

            $shape = $decRow['shape'];
            $hitsShape = ($box['left'] < $shape['right']) && ($box['right'] > $shape['left'])
                && ($box['top'] < $shape['bottom']) && ($box['bottom'] > $shape['top']);
            $this->assertFalse($hitsShape, "Label {$lbl['text']} tidak boleh memotong bentuk keputusan.");

            foreach ($decRow['lines'] as $line) {
                $sL = min($line['x1'], $line['x2']);
                $sR = max($line['x1'], $line['x2']);
                $sT = min($line['y1'], $line['y2']);
                $sB = max($line['y1'], $line['y2']);
                $hitsLine = ($sR > $box['left']) && ($sL < $box['right']) && ($sB > $box['top']) && ($sT < $box['bottom']);
                $this->assertFalse($hitsLine, "Label {$lbl['text']} tidak boleh memotong segmen garis.");
            }
        }

        // Label Tidak harus menempel di atas segmen horizontal pertama (y < cy keputusan)
        $lblTidak = collect($decRow['labels'])->firstWhere('text', 'Tidak');
        $this->assertLessThan($decRow['shape']['cy'], $lblTidak['y']);
        $this->assertSame('start', $lblTidak['anchor']);

        // (h) SOP dummy cuti, SOP dengan dua keputusan berurutan, keputusan kembali ke kolom sama, dan keputusan kembali ke kolom kiri
        //     semuanya lolos pemeriksaan (b) s.d. (e)
        $cutiActivities = [
            ['id' => 1, 'urutan' => 1, 'executor_id' => 1, 'shape' => 'start',    'next_activity_id' => 2],
            ['id' => 2, 'urutan' => 2, 'executor_id' => 2, 'shape' => 'decision', 'yes_activity_id' => 3, 'no_activity_id' => 1],
            ['id' => 3, 'urutan' => 3, 'executor_id' => 3, 'shape' => 'decision', 'yes_activity_id' => 4, 'no_activity_id' => 2],
            ['id' => 4, 'urutan' => 4, 'executor_id' => 2, 'shape' => 'process',  'next_activity_id' => 5],
            ['id' => 5, 'urutan' => 5, 'executor_id' => 1, 'shape' => 'end',      'next_activity_id' => null],
        ];
        $this->assertRoutingInvariantsBToE(FlowchartRouter::route(null, $this->executors, $cutiActivities), 'sop_dummy_cuti');

        $consecutiveDecisions = [
            ['id' => 10, 'urutan' => 1, 'executor_id' => 1, 'shape' => 'start',    'next_activity_id' => 11],
            ['id' => 11, 'urutan' => 2, 'executor_id' => 2, 'shape' => 'decision', 'yes_activity_id' => 12, 'no_activity_id' => 13],
            ['id' => 12, 'urutan' => 3, 'executor_id' => 2, 'shape' => 'decision', 'yes_activity_id' => 14, 'no_activity_id' => 10],
            ['id' => 13, 'urutan' => 4, 'executor_id' => 3, 'shape' => 'process',  'next_activity_id' => 14],
            ['id' => 14, 'urutan' => 5, 'executor_id' => 1, 'shape' => 'end',      'next_activity_id' => null],
        ];
        $this->assertRoutingInvariantsBToE(FlowchartRouter::route(null, $this->executors, $consecutiveDecisions), 'two_consecutive_decisions');

        // Keputusan kembali ke aktivitas di atas pada kolom yang sama & kolom kiri
        $sameAndLeftLoopActivities = [
            ['id' => 1, 'urutan' => 1, 'executor_id' => 2, 'shape' => 'start',    'next_activity_id' => 2],
            ['id' => 2, 'urutan' => 2, 'executor_id' => 3, 'shape' => 'process',  'next_activity_id' => 3],
            ['id' => 3, 'urutan' => 3, 'executor_id' => 3, 'shape' => 'decision', 'yes_activity_id' => 4, 'no_activity_id' => 2],
            ['id' => 4, 'urutan' => 4, 'executor_id' => 3, 'shape' => 'decision', 'yes_activity_id' => 5, 'no_activity_id' => 1],
            ['id' => 5, 'urutan' => 5, 'executor_id' => 1, 'shape' => 'end',      'next_activity_id' => null],
        ];
        $this->assertRoutingInvariantsBToE(FlowchartRouter::route(null, $this->executors, $sameAndLeftLoopActivities), 'same_and_left_loop_back');
    }

    /**
     * Helper untuk memverifikasi invarian (b), (c), (d), (e) pada hasil FlowchartRouter::route().
     */
    protected function assertRoutingInvariantsBToE(array $result, string $contextLabel = ''): void
    {
        $rows = $result['rows'];
        $paths = $result['paths'] ?? [];
        $this->assertNotEmpty($paths, "Paths tidak boleh kosong ({$contextLabel})");

        $rowStartY = [];
        $cumY = 0.0;
        foreach ($rows as $idx => $r) {
            $rowStartY[$idx] = $cumY;
            $cumY += (float) $r['height'];
        }

        // (c) Setiap port dari setiap bentuk hanya dipakai oleh <= 1 ujung garis
        $portUsage = [];
        foreach ($paths as $pIdx => $path) {
            $srcKey = "row_{$path['from_row']}_{$path['source_port']}";
            $tgtKey = "row_{$path['to_row']}_{$path['target_port']}";
            $portUsage[$srcKey] = ($portUsage[$srcKey] ?? 0) + 1;
            $portUsage[$tgtKey] = ($portUsage[$tgtKey] ?? 0) + 1;
        }
        foreach ($portUsage as $portKey => $count) {
            $this->assertLessThanOrEqual(1, $count, "[{$contextLabel}] Port {$portKey} dipakai {$count} kali (harus <= 1).");
        }

        // (b), (d), (e) Periksa setiap jalur dan segmen
        $verticalSegments = [];
        foreach ($paths as $pIdx => $path) {
            $pts = $path['points'];
            $numSegs = count($pts) - 1;
            $srcRow = $rows[$path['from_row']];
            $tgtRow = $rows[$path['to_row']];
            $srcShape = $srcRow['shape'];
            $tgtShape = $tgtRow['shape'];

            // (d) Ujung awal garis berada tepat di port asal (selisih <= 0.01mm dari tengah sisi/sudut)
            $expectedStart = match ($path['source_port']) {
                'top' => ['x' => $srcShape['cx'], 'y' => $rowStartY[$path['from_row']] + $srcShape['top']],
                'bottom' => ['x' => $srcShape['cx'], 'y' => $rowStartY[$path['from_row']] + $srcShape['bottom']],
                'left' => ['x' => $srcShape['left'], 'y' => $rowStartY[$path['from_row']] + $srcShape['cy']],
                'right' => ['x' => $srcShape['right'], 'y' => $rowStartY[$path['from_row']] + $srcShape['cy']],
            };
            $this->assertEqualsWithDelta($expectedStart['x'], $pts[0]['x'], 0.01, "[{$contextLabel}] Start X pada jalur {$pIdx}");
            $this->assertEqualsWithDelta($expectedStart['y'], $pts[0]['y'], 0.01, "[{$contextLabel}] Start Y pada jalur {$pIdx}");

            if ($tgtShape !== null) {
                $expectedEnd = match ($path['target_port']) {
                    'top' => ['x' => $tgtShape['cx'], 'y' => $rowStartY[$path['to_row']] + $tgtShape['top']],
                    'bottom' => ['x' => $tgtShape['cx'], 'y' => $rowStartY[$path['to_row']] + $tgtShape['bottom']],
                    'left' => ['x' => $tgtShape['left'], 'y' => $rowStartY[$path['to_row']] + $tgtShape['cy']],
                    'right' => ['x' => $tgtShape['right'], 'y' => $rowStartY[$path['to_row']] + $tgtShape['cy']],
                };
                $this->assertEqualsWithDelta($expectedEnd['x'], $pts[$numSegs]['x'], 0.01, "[{$contextLabel}] End X pada jalur {$pIdx}");
                $this->assertEqualsWithDelta($expectedEnd['y'], $pts[$numSegs]['y'], 0.01, "[{$contextLabel}] End Y pada jalur {$pIdx}");
            }

            for ($i = 0; $i < $numSegs; $i++) {
                $p1 = $pts[$i];
                $p2 = $pts[$i + 1];
                $len = hypot($p2['x'] - $p1['x'], $p2['y'] - $p1['y']);

                // (b) Tidak ada segmen di tengah jalur yang lebih pendek dari 3mm
                if ($numSegs > 1) {
                    $this->assertGreaterThanOrEqual(2.95, $len, "[{$contextLabel}] Segmen {$i} pada jalur {$pIdx} terlalu pendek ({$len}mm < 3mm).");
                }

                if (abs($p1['x'] - $p2['x']) < 0.01) {
                    $verticalSegments[] = [
                        'path_idx' => $pIdx,
                        'x' => $p1['x'],
                        'min_y' => min($p1['y'], $p2['y']),
                        'max_y' => max($p1['y'], $p2['y']),
                    ];
                }

                // (e) Tidak ada segmen garis yang memotong bagian dalam kotak batas bentuk lain
                foreach ($rows as $rIdx => $r) {
                    if (empty($r['shape'])) {
                        continue;
                    }
                    if ($rIdx === $path['from_row'] && $i === 0) {
                        continue;
                    }
                    if ($rIdx === $path['to_row'] && $i === $numSegs - 1) {
                        continue;
                    }
                    $s = $r['shape'];
                    $rY0 = $rowStartY[$rIdx];
                    $segLeft = min($p1['x'], $p2['x']);
                    $segRight = max($p1['x'], $p2['x']);
                    $segTop = min($p1['y'], $p2['y']);
                    $segBottom = max($p1['y'], $p2['y']);

                    $intersectsInterior = ($segRight > $s['left'] + 0.05)
                        && ($segLeft < $s['right'] - 0.05)
                        && ($segBottom > $rY0 + $s['top'] + 0.05)
                        && ($segTop < $rY0 + $s['bottom'] - 0.05);

                    $this->assertFalse(
                        $intersectsInterior,
                        "[{$contextLabel}] Segmen {$i} jalur {$pIdx} memotong bentuk pada baris {$rIdx}."
                    );
                }
            }
        }

        // (b) Tidak ada dua segmen vertikal dari jalur berbeda yang berjarak < 2mm dengan rentang Y bertumpukan
        $vCount = count($verticalSegments);
        for ($i = 0; $i < $vCount; $i++) {
            for ($j = $i + 1; $j < $vCount; $j++) {
                $v1 = $verticalSegments[$i];
                $v2 = $verticalSegments[$j];
                if ($v1['path_idx'] === $v2['path_idx']) {
                    continue;
                }
                $yOverlap = min($v1['max_y'], $v2['max_y']) - max($v1['min_y'], $v2['min_y']);
                if ($yOverlap > 0.05) {
                    $xDist = abs($v1['x'] - $v2['x']);
                    $this->assertGreaterThanOrEqual(
                        1.95,
                        $xDist,
                        "[{$contextLabel}] Dua segmen vertikal dari jalur {$v1['path_idx']} dan {$v2['path_idx']} berjarak {$xDist}mm (< 2mm) dengan Y overlap {$yOverlap}mm."
                    );
                }
            }
        }

        // (d) Titik tengah alas segitiga kepala panah berada pada sumbu garis masuk (selisih <= 0.01mm)
        foreach ($rows as $rIdx => $r) {
            foreach ($r['arrows'] ?? [] as $aIdx => $arr) {
                $b1 = $arr['polygon']['base1'];
                $b2 = $arr['polygon']['base2'];
                $midX = ($b1['x'] + $b2['x']) / 2.0;
                $midY = ($b1['y'] + $b2['y']) / 2.0;
                $this->assertEqualsWithDelta($midX, $arr['baseCenter']['x'], 0.01);
                $this->assertEqualsWithDelta($midY, $arr['baseCenter']['y'], 0.01);

                // Cari segmen garis yang berakhir di baseCenter pada baris ini
                $matchingLines = array_filter($r['lines'], fn ($l) => hypot($l['x2'] - $midX, $l['y2'] - $midY) <= 0.02);
                $this->assertNotEmpty($matchingLines, "[{$contextLabel}] Baris {$rIdx} panah {$aIdx} harus memiliki segmen garis yang berakhir tepat di tengah alas kepala panah.");
            }
        }
    }
}
