<?php

namespace Tests\Feature;

use App\Livewire\Sop\Wizard;
use App\Models\Sop;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CoverOptionalSoftWarningTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Team $team;

    protected Sop $sop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->team = Team::create([
            'nama' => 'Tim Statistik Sosial',
            'jenis' => 'teknis',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $this->sop = Sop::create([
            'user_id' => $this->admin->id,
            'status' => 'draft',
            'current_version' => 1,
            'team_id' => $this->team->id,
            'kategori' => 'reguler',
            'nomor_sop' => 'SOP-001/TEST/2026',
            'nama_sop' => 'SOP Uji Peringatan Lunak Cover',
            'bagian_tim_kerja' => 'Tim Statistik Sosial',
            'tgl_pembuatan' => '2026-10-19',
            'tgl_revisi' => '2026-10-19',
            'tgl_efektif' => '2026-11-01',
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'pengesah_nama' => 'Budi Santoso',
            'pengesah_nip' => '19800101 200501 1 001',
            'dasar_hukum' => ['UU No. 16 Tahun 1997 tentang Statistik'],
            'kualifikasi_pelaksana' => [],
            'keterkaitan' => [],
            'peralatan' => [],
            'peringatan' => [],
            'pencatatan_pendataan' => [],
        ]);
    }

    /**
     * a. 5 daftar kosong -> langkah 1 valid, muncul peringatan kuning dan teks ringkasan di tombol.
     */
    public function test_case_a_empty_optional_lists_show_soft_warning_and_summary_near_button(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $this->sop])
            ->assertSet('step', 1)
            ->assertSee('5 bagian cover masih kosong (opsional)')
            ->assertSee('Bagian ini masih kosong. Boleh dikosongkan bila memang tidak ada.')
            ->assertSee('(opsional)')
            ->assertHasNoErrors();
    }

    /**
     * b. Klik Lanjut saat kosong -> modal konfirmasi muncul.
     */
    public function test_case_b_clicking_next_step_with_empty_optional_lists_shows_confirmation_modal(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $this->sop])
            ->assertSet('step', 1)
            ->call('lanjut')
            ->assertHasNoErrors()
            ->assertSet('step', 1)
            ->assertSet('showEmptyCoverModal', true)
            ->assertDispatched('open-modal', 'confirm-empty-cover')
            ->assertSee('Ada bagian cover yang masih kosong')
            ->assertSee('Bagian ini bersifat opsional. Anda boleh melanjutkan tanpa mengisinya.')
            ->assertSee('Kualifikasi Pelaksana')
            ->assertSee('Keterkaitan')
            ->assertSee('Peralatan / Perlengkapan')
            ->assertSee('Peringatan')
            ->assertSee('Pencatatan dan Pendataan')
            ->assertSee('Isi Sekarang')
            ->assertSee('Lanjut Tanpa Mengisi')
            ->assertSee('Jangan tanyakan lagi untuk SOP ini');
    }

    /**
     * c. Part A: lanjutTanpaMengisi() pindah ke langkah 2; jika field wajib kosong gagal dengan error & toast.
     */
    public function test_case_c_lanjut_tanpa_mengisi_validates_and_proceeds_while_missing_fields_fail_with_toast(): void
    {
        // 1. Uji field wajib kosong -> gagal validasi, tetap di langkah 1, muncul toast
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $this->sop])
            ->set('nama_sop', '')
            ->call('lanjutTanpaMengisi')
            ->assertHasErrors(['nama_sop'])
            ->assertSet('step', 1)
            ->assertSet('showEmptyCoverModal', false)
            ->assertDispatched('show-toast', message: 'Masih ada isian wajib yang belum lengkap')
            ->assertDispatched('focus-error-field', field: 'nama_sop');

        // 2. Uji field wajib terisi + centang jangan tanyakan lagi -> pindah ke langkah 2
        $component = Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $this->sop])
            ->call('lanjut')
            ->assertSet('showEmptyCoverModal', true)
            ->set('dontAskAgainForThisSop', true)
            ->call('lanjutTanpaMengisi')
            ->assertSet('showEmptyCoverModal', false)
            ->assertSet('step', 2);

        // Kembali ke langkah 1
        $component->call('goToStep', 1)
            ->assertSet('step', 1);

        // Klik Lanjut lagi -> langsung ke langkah 2 tanpa memunculkan modal lagi
        $component->call('lanjut')
            ->assertSet('showEmptyCoverModal', false)
            ->assertSet('step', 2);
    }

    /**
     * Uji tombol "Isi Sekarang" menutup modal dan memfokuskan tombol tambah butir.
     */
    public function test_isi_sekarang_closes_modal_and_focuses_first_empty_list_add_button(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $this->sop])
            ->call('lanjut')
            ->assertSet('showEmptyCoverModal', true)
            ->call('isiSekarang')
            ->assertSet('showEmptyCoverModal', false)
            ->assertDispatched('close-modal', 'confirm-empty-cover')
            ->assertDispatched('focus-add-item-cover-list', list: 'kualifikasi_pelaksana');
    }

    /**
     * d. Isi salah satu daftar -> peringatan pada daftar itu hilang; daftar lain yang kosong tetap memiliki peringatan.
     */
    public function test_case_d_filling_one_optional_list_removes_its_warning_while_others_remain(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $this->sop])
            ->assertSet('step', 1)
            // Awal: 5 kosong
            ->assertSee('5 bagian cover masih kosong (opsional)')
            // Isi kualifikasi_pelaksana
            ->set('kualifikasi_pelaksana', ['Mampu mengoperasikan CSPro'])
            // Ringkasan berkurang menjadi 4
            ->assertSee('4 bagian cover masih kosong (opsional)')
            ->assertDontSee('5 bagian cover masih kosong (opsional)')
            // Peringatan umum tetap tampil untuk 4 daftar lainnya
            ->assertSee('Bagian ini masih kosong. Boleh dikosongkan bila memang tidak ada.');
    }

    /**
     * e. Isi semua 5 daftar -> tidak ada peringatan kuning, klik Lanjut langsung ke langkah 2 tanpa modal.
     */
    public function test_case_e_filling_all_five_optional_lists_removes_all_warnings_and_next_goes_directly_to_step_2(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $this->sop])
            ->set('kualifikasi_pelaksana', ['Minimal D3 Statistika'])
            ->set('keterkaitan', ['SOP Pengumpulan Data'])
            ->set('peralatan', ['Laptop dan koneksi internet'])
            ->set('peringatan', ['Data harus dijaga kerahasiaannya'])
            ->set('pencatatan_pendataan', ['Log kegiatan survei'])
            ->assertDontSee('bagian cover masih kosong (opsional)')
            ->assertDontSee('Bagian ini masih kosong. Boleh dikosongkan bila memang tidak ada.')
            ->call('lanjut')
            ->assertSet('showEmptyCoverModal', false)
            ->assertSet('step', 2);
    }

    /**
     * f. Di langkah 4: 5 daftar kosong -> cover tetap centang hijau, ada catatan kuning, bisa Simpan & Selesai.
     */
    public function test_case_f_step_4_empty_optional_lists_display_amber_note_and_allow_finalize(): void
    {
        $component = Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $this->sop])
            // Loloskan langkah 1
            ->call('lanjut')
            ->call('lanjutTanpaMengisi')
            ->assertSet('step', 2)
            // Langkah 2: pelaksana
            ->set('executors', [
                ['id' => null, 'temp_id' => 'e1', 'nama' => 'Petugas Lapangan', 'urutan' => 1],
            ])
            ->call('nextStep')
            ->assertSet('step', 3)
            // Langkah 3: aktivitas
            ->call('fillSampleActivities')
            ->call('nextStep')
            ->assertSet('step', 4);

        // Langkah 4: Cover berstatus lengkap (centang hijau) dengan catatan kuning
        $component->assertSee('Cover: 5 bagian opsional masih kosong')
            ->assertSee('Isi sekarang')
            ->assertSee('Identitas &amp; Pengesahan', false)
            ->assertDontSee('Perbaiki Cover &rarr;');

        // Tautan "Isi sekarang" memanggil goToCoverList
        $component->call('goToCoverList', 'kualifikasi_pelaksana')
            ->assertSet('step', 1)
            ->assertDispatched('focus-cover-list', list: 'kualifikasi_pelaksana');

        // Kembali ke langkah 4 dan finalisasi SOP
        $component->call('goToStep', 4)
            ->assertSet('step', 4)
            ->call('finalize');

        // SOP berhasil difinalkan
        $this->sop->refresh();
        $this->assertEquals('final', $this->sop->status);

        // Dokumen cover (pratinjau/cetak/PDF) tetap bersih tanpa kotak peringatan lunak
        $response = $this->actingAs($this->admin)->get(route('sop.print', $this->sop));
        $response->assertOk();
        $response->assertDontSee('Bagian ini masih kosong');
        $response->assertDontSee('bagian cover masih kosong');
        $response->assertDontSee('opsional masih kosong');
    }

    /**
     * Part B: Contoh isian tampil di form saat kosong, hilang saat ada butir, placeholder dinamis,
     * dan kalimat definisi lama tidak ada lagi.
     */
    public function test_part_b_examples_rendered_when_empty_and_placeholders_used_when_items_added(): void
    {
        // 1. Saat kosong: memuat "Contoh isian:", contoh nyata dari config, dan tidak memuat definisi lama
        $component = Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $this->sop])
            ->assertSee('Contoh isian:')
            ->assertSee('Mampu mengoperasikan komputer dan aplikasi pengolah data')
            ->assertSee('SOP Pencacahan Updating Direktori Perusahaan Pertanian')
            ->assertSee('Surat Tugas')
            ->assertSee('Jika pelaksanaan survei tidak mengikuti SOP')
            ->assertSee('Disimpan dalam bentuk hardfile dan softfile.')
            // Kalimat definisi lama tidak ada lagi
            ->assertDontSee('Kompetensi atau keahlian yang dibutuhkan agar SOP terlaksana dengan baik.')
            ->assertDontSee('SOP lain yang berhubungan atau berkaitan langsung dengan alur ini.')
            ->assertDontSee('Sarana dan prasarana penunjang yang dibutuhkan.')
            ->assertDontSee('Dampak jika aktivitas tidak dijalankan sesuai standar operasional.')
            ->assertDontSee('Dokumentasi, arsip, atau rekaman kegiatan yang disimpan.');

        // 2. Klik tambah butir pada kualifikasi_pelaksana -> memuat placeholder contoh 1
        $component->call('addListItem', 'kualifikasi_pelaksana');
        $component->assertSee('Contoh: Mampu mengoperasikan komputer dan aplikasi pengolah data');

        // Tambah butir kedua -> memuat placeholder contoh 2
        $component->call('addListItem', 'kualifikasi_pelaksana');
        $component->assertSee('Contoh: Memahami konsep dan definisi kegiatan statistik');

        // 3. Dokumen cetak / print tidak memuat teks contoh
        $response = $this->actingAs($this->admin)->get(route('sop.print', $this->sop));
        $response->assertOk();
        $response->assertDontSee('Contoh isian:');
        $response->assertDontSee('Mampu mengoperasikan komputer dan aplikasi pengolah data');
    }

    /**
     * Test modal konfirmasi batal dan stabilitas accordion di langkah 1.
     */
    public function test_cancel_modal_redesign_and_accordion_attributes(): void
    {
        $component = Livewire::actingAs($this->admin)
            ->test(Wizard::class, ['sop' => $this->sop]);

        // Modal Batal: judul, isi, dan tombol yang dirancang ulang
        $component->assertSee('Batalkan pengisian cover?')
            ->assertSee('Perubahan yang belum disimpan akan hilang dan tidak dapat dikembalikan.')
            ->assertSee('Lanjut Edit')
            ->assertSee('Ya, Batalkan')
            ->assertDontSee('Buang Perubahan?')
            ->assertDontSee('Batalkan Pembuatan SOP?');

        // Static cover cards stay visible and have no accordion or navigation behavior.
        $html = $component->html();
        foreach (['dasar_hukum', 'kualifikasi_pelaksana', 'keterkaitan', 'peralatan', 'peringatan', 'pencatatan_pendataan'] as $list) {
            $this->assertStringContainsString('wire:key="card-'.$list.'"', $html);
        }
        $this->assertStringNotContainsString('toggleList', $html);
        $this->assertStringNotContainsString('x-collapse', $html);
        $this->assertStringNotContainsString('wire:navigate', $html);

        // Pastikan atribut x-data utama pada wizard utuh (tidak terpotong oleh tanda kutip ganda)
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new \DOMXPath($dom);
        $rootDiv = $xpath->query('//div[@x-data]')->item(0);
        $this->assertNotNull($rootDiv);
        $xDataAttr = $rootDiv->getAttribute('x-data');
        $this->assertStringContainsString('handleCancel()', $xDataAttr);
        $this->assertStringContainsString('focus-error-field', $xDataAttr);
        $this->assertStringEndsWith('}', trim($xDataAttr));

        // Ya, Batalkan memanggil cancelCreation dan menghapus draft jika belum selesai lalu redirect
        $component->call('cancelCreation')
            ->assertRedirect(route('sop.index'));

        $this->assertSoftDeleted('sops', ['id' => $this->sop->id]);
    }
}
