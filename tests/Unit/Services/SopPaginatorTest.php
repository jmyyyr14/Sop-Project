<?php

namespace Tests\Unit\Services;

use App\Models\Sop;
use App\Services\SopPaginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SopPaginatorTest extends TestCase
{
    use RefreshDatabase;

    protected SopPaginator $paginator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->paginator = new SopPaginator(config('sop_layout'));
    }

    public function test_three_short_activities_fit_one_page()
    {
        $sop = Sop::factory()->create();

        $activities = [
            ['id' => 1, 'uraian' => 'Aktivitas 1', 'input' => '', 'waktu' => '', 'output' => '', 'keterangan' => '', 'executor_id' => 1, 'shape' => 'process'],
            ['id' => 2, 'uraian' => 'Aktivitas 2', 'input' => '', 'waktu' => '', 'output' => '', 'keterangan' => '', 'executor_id' => 1, 'shape' => 'process'],
            ['id' => 3, 'uraian' => 'Aktivitas 3', 'input' => '', 'waktu' => '', 'output' => '', 'keterangan' => '', 'executor_id' => 1, 'shape' => 'process'],
        ];

        $result = $this->paginator->paginate($sop, [], $activities);

        $this->assertCount(1, $result['pages']);
        $this->assertEquals(1, $result['total_pages']);
        $this->assertEquals(2, $result['first_table_page']);
    }

    public function test_many_activities_create_multiple_pages()
    {
        $sop = Sop::factory()->create();

        $activities = [];
        for ($i = 1; $i <= 30; $i++) {
            $activities[] = [
                'id' => $i,
                'uraian' => "Aktivitas $i dengan deskripsi yang cukup panjang",
                'input' => "Input $i",
                'waktu' => '1 jam',
                'output' => "Output $i",
                'keterangan' => "Keterangan $i",
                'executor_id' => 1,
                'shape' => 'process',
            ];
        }

        $result = $this->paginator->paginate($sop, [], $activities);

        $this->assertGreaterThan(1, $result['total_pages']);
        $totalActivities = 0;
        foreach ($result['pages'] as $page) {
            foreach ($page['rows'] as $row) {
                if ($row['type'] === 'activity') {
                    $totalActivities++;
                }
            }
        }
        $this->assertEquals(30, $totalActivities, 'Semua aktivitas harus teralokasi ke halaman');
    }

    public function test_row_heights_do_not_exceed_page_limit()
    {
        $sop = Sop::factory()->create();

        $activities = [];
        for ($i = 1; $i <= 30; $i++) {
            $activities[] = [
                'id' => $i,
                'uraian' => "Aktivitas $i dengan uraian yang sangat panjang sehingga akan menghasilkan multiple baris teks dan tinggi baris akan lebih dari minimum",
                'input' => 'Input ini juga panjang untuk test estimasi tinggi dengan beberapa kata',
                'waktu' => '2-3 jam',
                'output' => 'Output yang deskriptif',
                'keterangan' => 'Keterangan tambahan yang panjang',
                'executor_id' => 1,
                'shape' => 'process',
            ];
        }

        $result = $this->paginator->paginate($sop, [], $activities);

        $maxRowHeight = config('sop_layout.row.max_height_mm');
        foreach ($result['pages'] as $pageIdx => $page) {
            $totalHeight = 0;
            foreach ($page['rows'] as $row) {
                $this->assertLessThanOrEqual($maxRowHeight, $row['height_mm'],
                    "Baris di halaman {$page['page_number']} melebihi tinggi maksimum");
                $totalHeight += $row['height_mm'];
            }

            $headerHeight = config('sop_layout.header.row1_height_mm')
                + config('sop_layout.header.row2_height_mm')
                + config('sop_layout.header.row3_height_mm');
            $availableHeight = config('sop_layout.page_height_mm') - $headerHeight;

            $this->assertLessThanOrEqual($availableHeight + 0.5, $totalHeight,
                "Total tinggi baris di halaman {$page['page_number']} melebihi tinggi tersedia (tolerance 0.5mm)");
        }
    }

    public function test_single_very_tall_row_does_not_error()
    {
        $sop = Sop::factory()->create();

        $activities = [
            [
                'id' => 1,
                'uraian' => str_repeat('Lorem ipsum dolor sit amet consectetur adipiscing elit sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. ', 10),
                'input' => str_repeat('Input text ', 20),
                'waktu' => '5 jam',
                'output' => str_repeat('Output text ', 20),
                'keterangan' => str_repeat('Keterangan text ', 15),
                'executor_id' => 1,
                'shape' => 'process',
            ],
        ];

        $result = $this->paginator->paginate($sop, [], $activities);

        $this->assertCount(1, $result['pages']);
        $this->assertCount(1, $result['pages'][0]['rows']);
        $rowHeight = $result['pages'][0]['rows'][0]['height_mm'];
        $this->assertLessThanOrEqual(config('sop_layout.row.max_height_mm'), $rowHeight);
    }

    public function test_page_number_starts_at_2()
    {
        $sop = Sop::factory()->create();
        $activities = [
            ['id' => 1, 'uraian' => 'Test', 'input' => '', 'waktu' => '', 'output' => '', 'keterangan' => '', 'executor_id' => 1, 'shape' => 'process'],
        ];

        $result = $this->paginator->paginate($sop, [], $activities);

        $this->assertEquals(2, $result['pages'][0]['page_number'], 'Halaman tabel pertama harus bernomor 2 (cover = 1)');
    }

    public function test_row_structure_has_type_activity()
    {
        $sop = Sop::factory()->create();
        $activities = [
            ['id' => 1, 'uraian' => 'Test', 'input' => '', 'waktu' => '', 'output' => '', 'keterangan' => '', 'executor_id' => 1, 'shape' => 'process'],
        ];

        $result = $this->paginator->paginate($sop, [], $activities);
        $pageRow = $result['pages'][0]['rows'][0];

        $this->assertEquals('activity', $pageRow['type']);
        $this->assertNotNull($pageRow['activity']);
        $this->assertIsNumeric($pageRow['height_mm']);
    }
}
