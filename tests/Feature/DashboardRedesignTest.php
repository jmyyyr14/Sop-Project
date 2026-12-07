<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Models\Sop;
use App\Models\SopRevision;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardRedesignTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'name' => 'Ahmad Dahlan',
            'email' => 'ahmad@bps.go.id',
            'role' => 'admin',
        ]);

        $this->otherUser = User::factory()->create([
            'name' => 'Siti Nurhaliza',
            'email' => 'siti@bps.go.id',
            'role' => 'pegawai',
        ]);
    }

    /**
     * 1. Dashboard menampilkan satu kartu per tim aktif.
     */
    public function test_dashboard_displays_one_card_per_active_team(): void
    {
        $team1 = Team::create(['nama' => 'Tim Statistik Sosial', 'jenis' => 'teknis', 'urutan' => 1, 'aktif' => true]);
        $team2 = Team::create(['nama' => 'Tim Subbagian Umum', 'jenis' => 'non_teknis', 'urutan' => 2, 'aktif' => true]);
        $inactiveTeam = Team::create(['nama' => 'Tim Cadangan', 'jenis' => 'teknis', 'urutan' => 3, 'aktif' => false]);

        Livewire::actingAs($this->user)
            ->test(Dashboard::class)
            ->assertSee('Statistik Sosial')
            ->assertSee('Subbagian Umum')
            ->assertDontSee('Cadangan');
    }

    /**
     * 2. Kartu terakhir span 2 kolom saat jumlah kartu tim ganjil (sm:col-span-2).
     */
    public function test_last_team_card_spans_two_columns_when_team_count_is_odd(): void
    {
        // 3 tim aktif (ganjil)
        Team::create(['nama' => 'Tim Statistik Sosial', 'jenis' => 'teknis', 'urutan' => 1, 'aktif' => true]);
        Team::create(['nama' => 'Tim Statistik Produksi', 'jenis' => 'teknis', 'urutan' => 2, 'aktif' => true]);
        Team::create(['nama' => 'Tim Statistik Distribusi', 'jenis' => 'teknis', 'urutan' => 3, 'aktif' => true]);

        Livewire::actingAs($this->user)
            ->test(Dashboard::class)
            ->assertSeeHtml('sm:col-span-2');

        // Tambah 1 tim (menjadi 4 tim = genap, tanpa unassigned)
        Team::create(['nama' => 'Tim Subbagian Umum', 'jenis' => 'non_teknis', 'urutan' => 4, 'aktif' => true]);

        Livewire::actingAs($this->user)
            ->test(Dashboard::class)
            ->assertDontSeeHtml('sm:col-span-2');
    }

    /**
     * 3. Panel draft hanya memuat milik pengguna dan maksimal 3 item.
     */
    public function test_draft_panel_displays_only_current_user_drafts_and_maximum_3(): void
    {
        $team = Team::create(['nama' => 'Tim Statistik Sosial', 'jenis' => 'teknis', 'urutan' => 1, 'aktif' => true]);

        // Buat 4 draft milik user saat ini dengan timestamp terurut
        for ($i = 1; $i <= 4; $i++) {
            Sop::create([
                'user_id' => $this->user->id,
                'team_id' => $team->id,
                'kategori' => 'reguler',
                'status' => 'draft',
                'current_version' => 1,
                'nomor_sop' => "SOP-DRAFT-0{$i}",
                'nama_sop' => "Draft User {$i}",
                'bagian_tim_kerja' => $team->nama,
                'updated_at' => now()->addMinutes($i),
            ]);
        }

        // Buat 1 draft milik pengguna lain
        Sop::create([
            'user_id' => $this->otherUser->id,
            'team_id' => $team->id,
            'kategori' => 'reguler',
            'status' => 'draft',
            'current_version' => 1,
            'nomor_sop' => 'SOP-DRAFT-OTHER',
            'nama_sop' => 'Draft Milik Orang Lain',
            'bagian_tim_kerja' => $team->nama,
            'updated_at' => now()->addMinutes(10),
        ]);

        $test = Livewire::actingAs($this->user)->test(Dashboard::class);

        // Hanya maksimal 3 yang tampil di panel
        $test->assertSee('Draft User 4')
            ->assertSee('Draft User 3')
            ->assertSee('Draft User 2')
            ->assertDontSee('Draft User 1')
            ->assertDontSee('Draft Milik Orang Lain')
            ->assertSee('Lihat semua draft saya (4)');
    }

    /**
     * 4. Aktivitas maksimal 5 revisi.
     */
    public function test_activity_panel_displays_at_most_5_revisions(): void
    {
        $team = Team::create(['nama' => 'Tim Humas', 'jenis' => 'non_teknis', 'urutan' => 1, 'aktif' => true]);

        $sop = Sop::create([
            'user_id' => $this->user->id,
            'team_id' => $team->id,
            'kategori' => 'reguler',
            'status' => 'final',
            'current_version' => 1,
            'nomor_sop' => 'SOP-AKTIVITAS-01',
            'nama_sop' => 'SOP Aktivitas Test',
            'bagian_tim_kerja' => $team->nama,
        ]);

        // Buat 7 revisi
        for ($i = 1; $i <= 7; $i++) {
            SopRevision::create([
                'sop_id' => $sop->id,
                'user_id' => $this->user->id,
                'version' => $i,
                'action' => 'finalized',
                'catatan' => "Catatan revisi {$i}",
            ]);
        }

        $test = Livewire::actingAs($this->user)->test(Dashboard::class);

        // Hanya 5 revisi terakhir yang tampil (v7, v6, v5, v4, v3)
        $test->assertSee('v7')
            ->assertSee('v6')
            ->assertSee('v5')
            ->assertSee('v4')
            ->assertSee('v3');

        $activities = $test->viewData('recentActivity');
        $this->assertCount(5, $activities);
        $this->assertEquals([7, 6, 5, 4, 3], $activities->pluck('version')->all());
    }

    /**
     * 5. Tidak ada ikon fallback cadangan di HTML dashboard dan layout sidebar,
     *    serta verifikasi fallback aman (kotak kecil + log warning, bukan '?').
     */
    public function test_no_fallback_icon_rendered_in_dashboard_and_fallback_behavior_is_safe(): void
    {
        Log::spy();

        Team::create(['nama' => 'Tim Humas & Protokol', 'jenis' => 'non_teknis', 'urutan' => 1, 'aktif' => true]);

        $response = $this->actingAs($this->user)->get(route('dashboard'));
        $response->assertOk();

        $content = $response->getContent();

        // Pastikan tidak ada ikon fallback netral (kotak kecil) yang di-render di dashboard
        $this->assertStringNotContainsString('<rect x="5" y="5" width="14" height="14"', $content);

        // Pastikan tidak ada warning log ikon yang hilang saat render dashboard
        Log::shouldNotHaveReceived('warning');

        // Test perilaku aman fallback: bila ikon tidak terdaftar, JANGAN tampil '?' dan log warning
        $renderedFallback = Blade::render('<x-icon name="ikon-acak-yang-tidak-terdaftar" />');
        $this->assertStringNotContainsString('M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0', $renderedFallback);
        $this->assertStringContainsString('<rect x="5" y="5" width="14" height="14"', $renderedFallback);
        Log::shouldHaveReceived('warning')->once();
    }

    /**
     * 6. Scan seluruh nama ikon yang dipakai di view dan pastikan semuanya terdaftar di icon.blade.php.
     */
    public function test_all_icon_names_in_views_are_registered_in_icon_component(): void
    {
        $iconBladePath = resource_path('views/components/icon.blade.php');
        $this->assertFileExists($iconBladePath);
        $iconBladeContent = file_get_contents($iconBladePath);

        // Ambil semua @case('nama') dari icon.blade.php
        preg_match_all("/@case\(['\"]([^'\"]+)['\"]\)/", $iconBladeContent, $matches);
        $registeredIcons = array_unique($matches[1]);

        // Pindai semua file blade di resources/views
        $viewsDir = resource_path('views');
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($viewsDir));

        $usedIcons = [];
        foreach ($iterator as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $content = file_get_contents($file->getPathname());
            // Cocokkan name="..." tanpa didahului :
            if (preg_match_all('/<x-icon\s+[^>]*(?<!:)name=["\']([^"\']+)["\']/', $content, $m)) {
                foreach ($m[1] as $iconName) {
                    $usedIcons[$iconName][] = $file->getFilename();
                }
            }
        }

        // Sidebar dynamic icons
        $sidebarIcons = ['home', 'document-text', 'clock', 'question-mark-circle', 'user-group', 'cog-6-tooth'];
        foreach ($sidebarIcons as $sIcon) {
            $usedIcons[$sIcon][] = 'app.blade.php';
        }

        $unregistered = [];
        foreach (array_keys($usedIcons) as $icon) {
            if (! in_array($icon, $registeredIcons, true)) {
                $unregistered[] = $icon;
            }
        }

        $this->assertEmpty($unregistered, 'Terdapat ikon yang belum terdaftar di icon.blade.php: '.implode(', ', $unregistered));
        $this->assertContains('folder-minus', $registeredIcons, 'Ikon folder-minus harus terdaftar di icon.blade.php');
    }
}
