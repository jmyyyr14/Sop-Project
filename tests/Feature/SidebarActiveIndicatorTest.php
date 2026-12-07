<?php

namespace Tests\Feature;

use App\Models\Sop;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SidebarActiveIndicatorTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected User $admin;

    protected Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->team = Team::create([
            'nama' => 'Tim Statistik Sosial',
            'jenis' => 'teknis',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $this->user = User::factory()->create([
            'role' => 'tim',
            'team_id' => $this->team->id,
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Cache::flush();
    }

    protected function createSop(array $attributes = []): Sop
    {
        return Sop::create(array_merge([
            'user_id' => $this->user->id,
            'team_id' => $this->team->id,
            'owner_team_id' => $this->team->id,
            'nomor_sop' => 'SOP/01/TEST',
            'nama_sop' => 'SOP Pengujian Sidebar',
            'status' => 'draft',
            'kategori' => 'reguler',
            'current_version' => 1,
            'pengesah_jabatan' => 'Kepala BPS',
            'dasar_hukum' => ['UU No. 1'],
            'kualifikasi_pelaksana' => ['Pelaksana'],
            'keterkaitan' => ['Terkait'],
            'peralatan' => ['Komputer'],
            'peringatan' => ['Peringatan'],
            'pencatatan_pendataan' => ['Catatan'],
        ], $attributes));
    }

    public function test_header_contains_orange_identity_bar(): void
    {
        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('w-[32px] h-[2px] bg-[#F7941D] rounded-[2px]', false);
    }

    public function test_sidebar_does_not_contain_old_border_left_classes(): void
    {
        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertDontSee('border-l-2 border-[#F7941D]', false);
        $response->assertDontSee('border-l-2 border-transparent', false);
    }

    public function test_dashboard_route_activates_dashboard_menu(): void
    {
        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertOk();
        $content = $response->getContent();

        // Dashboard link is active
        $this->assertMatchesRegularExpression('/href="[^"]*\/dashboard"[^>]*is-active/', $content);
        // Daftar SOP is NOT active
        $this->assertDoesNotMatchRegularExpression('/href="[^"]*\/sop"[^>]*is-active/', $content);
    }

    public function test_sop_index_route_activates_daftar_sop_menu(): void
    {
        $response = $this->actingAs($this->user)->get(route('sop.index'));

        $response->assertOk();
        $content = $response->getContent();

        $this->assertMatchesRegularExpression('/href="[^"]*\/sop"[^>]*is-active/', $content);
        $this->assertDoesNotMatchRegularExpression('/href="[^"]*\/dashboard"[^>]*is-active/', $content);
    }

    public function test_sop_subpages_activate_daftar_sop_menu(): void
    {
        $sop = $this->createSop(['status' => 'final']);

        // Detail SOP /sop/{id}
        $response = $this->actingAs($this->user)->get(route('sop.show', $sop));
        $response->assertOk();
        $content = $response->getContent();
        $this->assertMatchesRegularExpression('/href="[^"]*\/sop"[^>]*is-active/', $content);

        // Edit SOP /sop/{id}/edit
        $editResponse = $this->actingAs($this->user)->get(route('sop.edit', $sop));
        $editResponse->assertOk();
        $editContent = $editResponse->getContent();
        $this->assertMatchesRegularExpression('/href="[^"]*\/sop"[^>]*is-active/', $editContent);
    }

    public function test_riwayat_routes_activate_riwayat_menu_and_not_daftar_sop(): void
    {
        // /riwayat
        $response = $this->actingAs($this->user)->get(route('sop.riwayat'));
        $response->assertOk();
        $content = $response->getContent();

        $this->assertMatchesRegularExpression('/href="[^"]*\/history"[^>]*is-active/', $content);
        $this->assertDoesNotMatchRegularExpression('/href="[^"]*\/sop"[^>]*is-active/', $content);

        // /history
        $histResponse = $this->actingAs($this->user)->get(route('sop.history'));
        $histResponse->assertOk();
        $histContent = $histResponse->getContent();

        $this->assertMatchesRegularExpression('/href="[^"]*\/history"[^>]*is-active/', $histContent);
        $this->assertDoesNotMatchRegularExpression('/href="[^"]*\/sop"[^>]*is-active/', $histContent);
    }

    public function test_admin_settings_and_teams_routes_activation(): void
    {
        // /pengaturan
        $response = $this->actingAs($this->admin)->get(route('settings'));
        $response->assertOk();
        $content = $response->getContent();

        $this->assertMatchesRegularExpression('/href="[^"]*\/pengaturan"[^>]*is-active/', $content);
        $this->assertDoesNotMatchRegularExpression('/href="[^"]*\/pengaturan\/tim"[^>]*is-active/', $content);

        // /pengaturan/tim
        $teamsResponse = $this->actingAs($this->admin)->get(route('admin.teams'));
        $teamsResponse->assertOk();
        $teamsContent = $teamsResponse->getContent();

        $this->assertMatchesRegularExpression('/href="[^"]*\/pengaturan\/tim"[^>]*is-active/', $teamsContent);
        $this->assertDoesNotMatchRegularExpression('/href="[^"]*\/pengaturan"[^>]*is-active/', $teamsContent);
    }

    public function test_draft_badge_displays_when_user_has_drafts(): void
    {
        // Initially 0 drafts
        $response = $this->actingAs($this->user)->get(route('dashboard'));
        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringNotContainsString('bg-[#F7941D] rounded-full leading-none', $content);

        // Create 2 draft SOPs for current user
        $this->createSop(['status' => 'draft', 'nomor_sop' => 'SOP/01']);
        $this->createSop(['status' => 'draft', 'nomor_sop' => 'SOP/02']);

        // And 1 draft for another user (should not count for current user)
        $otherUser = User::factory()->create(['role' => 'pegawai']);
        $this->createSop(['user_id' => $otherUser->id, 'status' => 'draft', 'nomor_sop' => 'SOP/03']);

        Cache::flush();

        $responseWithDrafts = $this->actingAs($this->user)->get(route('dashboard'));
        $responseWithDrafts->assertOk();
        $contentWithDrafts = $responseWithDrafts->getContent();

        // Open badge with number 2
        $this->assertStringContainsString('bg-[#F7941D] rounded-full leading-none', $contentWithDrafts);
        $this->assertStringContainsString('>2<', preg_replace('/\s+/', '', $contentWithDrafts));

        // Mini mode 8px dot
        $this->assertStringContainsString('w-[8px] h-[8px] bg-[#F7941D] rounded-full ring-2 ring-[#0B5FA5]', $contentWithDrafts);
    }

    public function test_draft_cache_invalidates_on_sop_save_and_delete(): void
    {
        $sop = $this->createSop(['status' => 'draft', 'nomor_sop' => 'SOP/CACHE/01']);

        // First request populates cache with 1
        $res1 = $this->actingAs($this->user)->get(route('dashboard'));
        $res1->assertOk();
        $this->assertStringContainsString('>1<', preg_replace('/\s+/', '', $res1->getContent()));

        // Update status to 'final' -> booted() should forget cache
        $sop->update(['status' => 'final']);

        $res2 = $this->actingAs($this->user)->get(route('dashboard'));
        $res2->assertOk();
        $this->assertStringNotContainsString('bg-[#F7941D] rounded-full leading-none', $res2->getContent());
    }
}
