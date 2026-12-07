<?php

namespace Tests\Feature;

use App\Models\Sop;
use App\Models\SopActivity;
use App\Models\SopExecutor;
use App\Models\User;
use App\Services\FlowchartRouter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SopFlowchartArrowTest extends TestCase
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

    /**
     * Memastikan partial table merender elemen <polygon> untuk setiap panah yang dihasilkan FlowchartRouter,
     * serta tidak ada nested SVG dan CSS print-color-adjust diterapkan dengan benar.
     */
    public function test_table_html_contains_polygons_matching_router_arrow_count(): void
    {
        $sop = Sop::create([
            'user_id' => $this->user->id,
            'status' => 'draft',
            'current_version' => 1,
            'nama_sop' => 'SOP Uji Panah Flowchart',
            'bagian_tim_kerja' => 'Tim TI',
        ]);

        $ex1 = SopExecutor::create(['sop_id' => $sop->id, 'nama' => 'Pemohon', 'urutan' => 1]);
        $ex2 = SopExecutor::create(['sop_id' => $sop->id, 'nama' => 'Pemeriksa', 'urutan' => 2]);
        $ex3 = SopExecutor::create(['sop_id' => $sop->id, 'nama' => 'Penyetuju', 'urutan' => 3]);

        // Row 1: Start (Pemohon, col 0) -> Row 2
        $act1 = SopActivity::create([
            'sop_id' => $sop->id,
            'urutan' => 1,
            'uraian' => 'Aktivitas Mulai',
            'executor_id' => $ex1->id,
            'shape' => 'start',
        ]);

        // Row 2: Process (Pemeriksa, col 1) -> Row 3
        $act2 = SopActivity::create([
            'sop_id' => $sop->id,
            'urutan' => 2,
            'uraian' => 'Aktivitas Verifikasi',
            'executor_id' => $ex2->id,
            'shape' => 'process',
        ]);

        // Row 3: Decision (Penyetuju, col 2) -> Ya: Row 4 (Selesai), Tidak: Row 2 (Pemeriksa)
        $act3 = SopActivity::create([
            'sop_id' => $sop->id,
            'urutan' => 3,
            'uraian' => 'Aktivitas Keputusan',
            'executor_id' => $ex3->id,
            'shape' => 'decision',
        ]);

        // Row 4: End (Penyetuju, col 2)
        $act4 = SopActivity::create([
            'sop_id' => $sop->id,
            'urutan' => 4,
            'uraian' => 'Aktivitas Selesai',
            'executor_id' => $ex3->id,
            'shape' => 'end',
        ]);

        $act1->update(['next_activity_id' => $act2->id]);
        $act2->update(['next_activity_id' => $act3->id]);
        $act3->update(['yes_activity_id' => $act4->id, 'no_activity_id' => $act2->id]);

        // 1. Hitung panah dari FlowchartRouter
        $routerResult = FlowchartRouter::route($sop);
        $expectedArrowCount = 0;
        foreach ($routerResult['rows'] as $row) {
            $expectedArrowCount += count($row['arrows']);
        }

        // Terdapat 4 panah:
        // Act 1 -> Act 2 (1 panah)
        // Act 2 -> Act 3 (1 panah)
        // Act 3 Ya -> Act 4 (1 panah)
        // Act 3 Tidak -> Act 2 (1 panah loop kembali)
        $this->assertSame(4, $expectedArrowCount);

        // 2. Render partial table ke HTML
        $html = view('sop.partials.table', [
            'sop' => $sop,
            'executors' => $sop->executors()->orderBy('urutan')->get(),
            'activities' => $sop->activities()->orderBy('urutan')->get(),
        ])->render();

        // 3. Pastikan tidak ada nested <svg x="
        $this->assertStringNotContainsString('<svg x=', $html);

        // 4. Hitung <polygon fill="#000000" (yaitu arrowhead polygons)
        $arrowPolygonCount = preg_match_all('/<polygon[^>]*fill="#000000"[^>]*>/i', $html, $matches);
        $this->assertSame($expectedArrowCount, $arrowPolygonCount);

        // 5. Total <polygon> = panah (4) + bentuk decision wajik (1) = 5
        $totalPolygons = substr_count($html, '<polygon');
        $this->assertSame($expectedArrowCount + 1, $totalPolygons);

        // 6. Pastikan setiap arrowhead polygon tidak mengandung satuan 'mm' di dalam points
        foreach ($matches[0] as $polyTag) {
            $this->assertStringNotContainsString('mm"', $polyTag);
            $this->assertStringNotContainsString('mm,', $polyTag);
            $this->assertStringNotContainsString('mm ', $polyTag);
            $this->assertStringContainsString('print-color-adjust: exact', $polyTag);
            $this->assertStringContainsString('-webkit-print-color-adjust: exact', $polyTag);
        }

        // 7. Pastikan CSS overflow: visible diterapkan pada .sop-cell-executor
        $this->assertStringContainsString('.sop-cell-executor', $html);
        $this->assertStringContainsString('overflow: visible !important', $html);
    }

    /**
     * Memastikan halaman cetak /print merender semua panah flowchart dengan benar.
     */
    public function test_print_page_renders_all_flowchart_arrow_polygons(): void
    {
        $sop = Sop::create([
            'user_id' => $this->user->id,
            'status' => 'draft',
            'current_version' => 1,
            'nama_sop' => 'SOP Cetak Panah',
            'bagian_tim_kerja' => 'Tim TI',
        ]);

        $ex1 = SopExecutor::create(['sop_id' => $sop->id, 'nama' => 'Staff', 'urutan' => 1]);

        $act1 = SopActivity::create([
            'sop_id' => $sop->id,
            'urutan' => 1,
            'uraian' => 'Mulai Aktivitas',
            'executor_id' => $ex1->id,
            'shape' => 'start',
        ]);

        $act2 = SopActivity::create([
            'sop_id' => $sop->id,
            'urutan' => 2,
            'uraian' => 'Selesai Aktivitas',
            'executor_id' => $ex1->id,
            'shape' => 'end',
        ]);

        $act1->update(['next_activity_id' => $act2->id]);

        $response = $this->actingAs($this->user)->get(route('sop.print', $sop));
        $response->assertOk();

        // 1 panah dari act1 ke act2
        $content = $response->getContent();
        $this->assertSame(1, preg_match_all('/<polygon[^>]*fill="#000000"[^>]*>/i', $content));
        $this->assertStringContainsString('print-color-adjust: exact', $content);
    }
}
