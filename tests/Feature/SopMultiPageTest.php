<?php

namespace Tests\Feature;

use App\Models\Sop;
use App\Models\SopActivity;
use App\Models\SopExecutor;
use App\Models\User;
use App\Services\SopPaginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SopMultiPageTest extends TestCase
{
    use RefreshDatabase;

    protected function createSopWithActivities(int $activityCount): Sop
    {
        $user = User::factory()->create();
        $sop = Sop::factory()->create(['user_id' => $user->id]);

        $executor = SopExecutor::factory()->create([
            'sop_id' => $sop->id,
            'nama' => 'Test Executor',
        ]);

        for ($i = 1; $i <= $activityCount; $i++) {
            SopActivity::factory()->create([
                'sop_id' => $sop->id,
                'urutan' => $i,
                'uraian' => "Aktivitas $i dengan deskripsi yang cukup panjang untuk test pagination",
                'executor_id' => $executor->id,
                'shape' => 'process',
            ]);
        }

        return $sop->fresh(['activities', 'executors']);
    }

    public function test_sop_show_displays_all_page_labels()
    {
        $sop = $this->createSopWithActivities(25);
        $user = User::factory()->create();

        $paginator = app(SopPaginator::class);
        $pagination = $paginator->paginateMemoized($sop);
        $expectedPageCount = 1 + $pagination['total_pages'];

        $response = $this->actingAs($user)->get(route('sop.show', $sop));

        $response->assertStatus(200);

        $content = $response->content();
        $lembarCount = substr_count($content, 'Lembar');

        $this->assertGreaterThanOrEqual($expectedPageCount, $lembarCount,
            "Harus ada minimal $expectedPageCount label Lembar (1 cover + {$pagination['total_pages']} tabel)");
    }

    public function test_print_html_contains_correct_number_of_sop_pages()
    {
        $sop = $this->createSopWithActivities(25);
        $user = User::factory()->create();

        $paginator = app(SopPaginator::class);
        $pagination = $paginator->paginateMemoized($sop);
        $expectedPageCount = 1 + $pagination['total_pages'];

        $response = $this->actingAs($user)->get(route('sop.print', $sop));

        $response->assertStatus(200);

        $content = $response->content();
        $sopPageCount = substr_count($content, 'class="sop-page');

        $this->assertEquals($expectedPageCount, $sopPageCount,
            "HTML cetak harus memuat $expectedPageCount elemen .sop-page (1 cover + {$pagination['total_pages']} tabel)");
    }

    public function test_pagination_with_few_activities()
    {
        $sop = $this->createSopWithActivities(5);

        $paginator = app(SopPaginator::class);
        $pagination = $paginator->paginateMemoized($sop);

        $this->assertEquals(1, $pagination['total_pages'], '5 aktivitas pendek harus muat di 1 halaman');
    }

    public function test_pagination_with_many_activities()
    {
        $sop = $this->createSopWithActivities(30);

        $paginator = app(SopPaginator::class);
        $pagination = $paginator->paginateMemoized($sop);

        $this->assertGreaterThan(1, $pagination['total_pages'], '30 aktivitas harus memerlukan beberapa halaman');

        $totalActivities = 0;
        foreach ($pagination['pages'] as $page) {
            foreach ($page['rows'] as $row) {
                if ($row['type'] === 'activity') {
                    $totalActivities++;
                }
            }
        }
        $this->assertEquals(30, $totalActivities, 'Semua aktivitas harus teralokasi');
    }

    public function test_all_pages_have_consistent_structure()
    {
        $sop = $this->createSopWithActivities(25);

        $paginator = app(SopPaginator::class);
        $pagination = $paginator->paginateMemoized($sop);

        foreach ($pagination['pages'] as $page) {
            $this->assertArrayHasKey('page_number', $page);
            $this->assertArrayHasKey('total_pages', $page);
            $this->assertArrayHasKey('rows', $page);
            $this->assertIsArray($page['rows']);

            foreach ($page['rows'] as $row) {
                $this->assertArrayHasKey('type', $row);
                $this->assertArrayHasKey('height_mm', $row);
                $this->assertContains($row['type'], ['activity', 'connector']);
            }
        }
    }
}
