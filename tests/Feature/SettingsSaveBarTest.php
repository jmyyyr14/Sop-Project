<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsSaveBarTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);
    }

    public function test_settings_page_contains_only_one_simpan_pengaturan_button(): void
    {
        $response = $this->actingAs($this->admin)->get(route('settings'));

        $response->assertStatus(200);

        // Pastikan hanya ada tepat 1 tombol "Simpan Pengaturan" di seluruh dokumen HTML
        $content = $response->getContent();
        $buttonCount = substr_count($content, 'Simpan Pengaturan');
        $this->assertSame(1, $buttonCount, "Diharapkan hanya ada 1 tombol 'Simpan Pengaturan', tetapi ditemukan: {$buttonCount}");

        // Pastikan save bar ter-render dengan komponen x-save-bar
        $response->assertSee('Ada perubahan yang belum disimpan');
        $response->assertSee('Batalkan');
    }

    public function test_modifying_a_field_marks_component_as_dirty(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Settings::class)
            ->assertSet('isDirty', false)
            ->set('pengesah_jabatan', 'Kepala BPS Kabupaten Perubahan')
            ->assertSet('isDirty', true);
    }

    public function test_clicking_cancel_resets_form_values_and_clears_dirty_state(): void
    {
        $originalJabatan = Setting::get('pengesah_jabatan', 'Kepala BPS Kabupaten Bangka Barat');

        Livewire::actingAs($this->admin)
            ->test(Settings::class)
            ->assertSet('pengesah_jabatan', $originalJabatan)
            ->assertSet('isDirty', false)
            ->set('pengesah_jabatan', 'Jabatan Baru Sementara')
            ->assertSet('isDirty', true)
            ->call('resetForm')
            ->assertSet('pengesah_jabatan', $originalJabatan)
            ->assertSet('isDirty', false);
    }

    public function test_saving_settings_updates_database_clears_dirty_and_flashes_status(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Settings::class)
            ->set('pengesah_nama', 'Dr. Budi Santoso, M.Si.')
            ->assertSet('isDirty', true)
            ->call('save')
            ->assertSet('isDirty', false)
            ->assertSee('Pengaturan sistem berhasil disimpan.')
            ->assertDispatched('settings-saved');

        $this->assertSame('Dr. Budi Santoso, M.Si.', Setting::get('pengesah_nama'));
    }

    public function test_adding_and_removing_dasar_hukum_updates_dirty_state(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Settings::class)
            ->assertSet('isDirty', false)
            ->set('new_dasar_hukum', 'Peraturan Baru Tahun 2026')
            ->call('addDasarHukum')
            ->assertSet('isDirty', true)
            ->call('resetForm')
            ->assertSet('isDirty', false)
            ->call('removeDasarHukum', 0)
            ->assertSet('isDirty', true);
    }

    public function test_adding_and_removing_pelaksana_updates_dirty_state(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Settings::class)
            ->assertSet('isDirty', false)
            ->set('new_pelaksana', 'Statistisi Ahli Pertama')
            ->call('addPelaksana')
            ->assertSet('isDirty', true)
            ->call('resetForm')
            ->assertSet('isDirty', false)
            ->call('removePelaksana', 0)
            ->assertSet('isDirty', true);
    }
}
