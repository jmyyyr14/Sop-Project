<?php

namespace Tests\Feature;

use App\Models\Sop;
use App\Models\SopActivity;
use App\Models\SopExecutor;
use App\Models\User;
use App\Services\FlowchartRouter;
use App\Services\SopPaginator;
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

    /**
     * Memastikan pada kasus 4 pelaksana dengan cabang decision kanan & loop balik kiri,
     * garis koridor tetap berada di dalam batas kolom pelaksana dan label tidak menabrak garis kolom.
     */
    public function test_four_executors_decision_corridors_and_labels_stay_within_column_bounds(): void
    {
        $sop = Sop::create([
            'user_id' => $this->user->id,
            'status' => 'draft',
            'current_version' => 1,
            'nama_sop' => 'SOP Uji Koridor 4 Pelaksana',
            'bagian_tim_kerja' => 'Tim TI',
        ]);

        $ex1 = SopExecutor::create(['sop_id' => $sop->id, 'nama' => 'Pelaksana 1', 'urutan' => 1]);
        $ex2 = SopExecutor::create(['sop_id' => $sop->id, 'nama' => 'Pelaksana 2', 'urutan' => 2]);
        $ex3 = SopExecutor::create(['sop_id' => $sop->id, 'nama' => 'Pelaksana 3', 'urutan' => 3]);
        $ex4 = SopExecutor::create(['sop_id' => $sop->id, 'nama' => 'Pelaksana 4', 'urutan' => 4]);

        $act1 = SopActivity::create([
            'sop_id' => $sop->id,
            'urutan' => 1,
            'uraian' => 'Mulai',
            'executor_id' => $ex1->id,
            'shape' => 'start',
        ]);
        $act2 = SopActivity::create([
            'sop_id' => $sop->id,
            'urutan' => 2,
            'uraian' => 'Terima berkas',
            'executor_id' => $ex1->id,
            'shape' => 'process',
        ]);
        $act3 = SopActivity::create([
            'sop_id' => $sop->id,
            'urutan' => 3,
            'uraian' => 'Menentukan kelayakan',
            'executor_id' => $ex1->id,
            'shape' => 'decision',
        ]);
        $act4 = SopActivity::create([
            'sop_id' => $sop->id,
            'urutan' => 4,
            'uraian' => 'Meminta kelengkapan data',
            'executor_id' => $ex1->id,
            'shape' => 'process',
        ]);
        $act5 = SopActivity::create([
            'sop_id' => $sop->id,
            'urutan' => 5,
            'uraian' => 'Memeriksa kesesuaian',
            'executor_id' => $ex3->id,
            'shape' => 'decision',
        ]);
        $act6 = SopActivity::create([
            'sop_id' => $sop->id,
            'urutan' => 6,
            'uraian' => 'Selesai',
            'executor_id' => $ex4->id,
            'shape' => 'end',
        ]);

        $act1->update(['next_activity_id' => $act2->id]);
        $act2->update(['next_activity_id' => $act3->id]);
        $act3->update(['yes_activity_id' => $act5->id, 'no_activity_id' => $act4->id]);
        $act4->update(['next_activity_id' => $act5->id]);
        $act5->update(['yes_activity_id' => $act6->id, 'no_activity_id' => $act3->id]);

        $routed = FlowchartRouter::route($sop);
        $colWidth = (float) $routed['colWidth'];
        $offset = FlowchartRouter::getExecutorOffset();
        $gridLeft = $offset;
        $gridRight = $offset + (4 * $colWidth);

        foreach ($routed['rows'] as $rowIdx => $row) {
            foreach ($row['lines'] ?? [] as $line) {
                $this->assertGreaterThanOrEqual($gridLeft + 0.5, (float) $line['x1'], "Baris {$rowIdx} x1 keluar batas kiri kolom pelaksana");
                $this->assertGreaterThanOrEqual($gridLeft + 0.5, (float) $line['x2'], "Baris {$rowIdx} x2 keluar batas kiri kolom pelaksana");
                $this->assertLessThanOrEqual($gridRight - 0.5, (float) $line['x1'], "Baris {$rowIdx} x1 keluar batas kanan grid");
                $this->assertLessThanOrEqual($gridRight - 0.5, (float) $line['x2'], "Baris {$rowIdx} x2 keluar batas kanan grid");
            }

            foreach ($row['labels'] ?? [] as $lbl) {
                $box = FlowchartRouter::getLabelBoundingBox($lbl);
                for ($k = 0; $k <= 4; $k++) {
                    $borderX = $offset + ($k * $colWidth);
                    $crossesBorder = ($box['left'] < $borderX + 0.2) && ($box['right'] > $borderX - 0.2);
                    $this->assertFalse(
                        $crossesBorder,
                        "Label '{$lbl['text']}' di baris {$rowIdx} menabrak garis vertikal kolom ke-{$k} (x={$borderX})"
                    );
                }
            }
        }
    }

    public function test_paginator_accounts_for_word_wrap_so_row_height_matches_svg(): void
    {
        $sop = Sop::create([
            'user_id' => $this->user->id,
            'kategori' => 'reguler',
            'bagian_tim_kerja' => 'Statistik Sosial',
            'nama_sop' => 'SOP Uji Tinggi Baris Word Wrap',
            'status' => 'draft',
            'current_version' => 1,
        ]);

        $exec = SopExecutor::create(['sop_id' => $sop->id, 'nama' => 'Petugas', 'urutan' => 1]);
        $act1 = SopActivity::create([
            'sop_id' => $sop->id,
            'executor_id' => $exec->id,
            'urutan' => 1,
            'uraian' => 'Melakukan receiving dan batching dokumen masuk',
            'shape' => 'process',
            'input' => 'Dokumen/Kuesioner, Aplikasi Sipmen, Excel',
            'waktu' => '7 Hari',
            'output' => 'Dokumen Hasil Batching',
        ]);
        $act2 = SopActivity::create([
            'sop_id' => $sop->id,
            'executor_id' => $exec->id,
            'urutan' => 2,
            'uraian' => 'Selesai',
            'shape' => 'end',
        ]);
        $act1->update(['next_activity_id' => $act2->id]);

        $pagination = app(SopPaginator::class)->paginate($sop->fresh());
        $firstRowHeight = (float) $pagination['pages'][0]['rows'][0]['height_mm'];

        // 5 baris * 3.6mm + 4mm padding vertikal = 22.0mm (sebelumnya hanya 18.5mm sehingga SVG putus)
        $this->assertGreaterThanOrEqual(22.0, $firstRowHeight);

        $html = view('sop.partials.table', [
            'sop' => $sop->fresh(),
            'executors' => $sop->executors()->orderBy('urutan')->get(),
            'activities' => $sop->activities()->orderBy('urutan')->get(),
            'pagination' => $pagination,
        ])->render();

        $this->assertStringContainsString('<div class="header-cell header-cell-top">No.</div>', $html);
        $this->assertStringContainsString('<div class="header-cell header-cell-top">Kegiatan</div>', $html);
        $this->assertStringContainsString('<th colspan="3"', $html);
        $this->assertStringContainsString('<div class="header-cell header-cell-top">Keterangan</div>', $html);
    }
}
