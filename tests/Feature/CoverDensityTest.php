<?php

namespace Tests\Feature;

use App\Support\Cover;
use Tests\TestCase;

class CoverDensityTest extends TestCase
{
    public function test_kelas_kepadatan_daftar_thresholds(): void
    {
        $this->assertSame(
            'sop-cover-density-normal',
            Cover::kelasKepadatanDaftar(
                ['Dasar 1', 'Dasar 2', 'Dasar 3'],
                ['Kualifikasi 1'],
                ['Terkait 1'],
                ['Komputer'],
                ['Peringatan 1'],
                ['Catatan 1']
            )
        );

        $padatDasar = array_map(fn ($i) => str_repeat('Undang-Undang Nomor '.$i.' Tahun 2023 ', 3), range(1, 8));
        $this->assertSame(
            'sop-cover-density-padat',
            Cover::kelasKepadatanDaftar(
                $padatDasar,
                ['Kualifikasi 1', 'Kualifikasi 2'],
                ['SOP 1', 'SOP 2', 'SOP 3'],
                ['Komputer', 'Printer', 'Berita Acara'],
                ['Peringatan penting'],
                ['Pencatatan data']
            )
        );

        $sangatPadatDasar = array_map(fn ($i) => str_repeat('Peraturan Kepala BPS Nomor '.$i.' ', 4), range(1, 10));
        $this->assertSame(
            'sop-cover-density-sangat-padat',
            Cover::kelasKepadatanDaftar(
                $sangatPadatDasar,
                ['Kualifikasi 1', 'Kualifikasi 2'],
                ['SOP 1', 'SOP 2', 'SOP 3', 'SOP 4'],
                ['Komputer', 'Printer', 'Berita Acara'],
                ['Peringatan 1', 'Peringatan 2'],
                ['Catatan 1', 'Catatan 2']
            )
        );

        $ekstremDasar = array_map(fn ($i) => str_repeat('Regulasi Teknis Lengkap Nomor '.$i.' ', 5), range(1, 14));
        $this->assertSame(
            'sop-cover-density-ekstrem',
            Cover::kelasKepadatanDaftar(
                $ekstremDasar,
                ['Kualifikasi 1', 'Kualifikasi 2'],
                ['SOP 1', 'SOP 2', 'SOP 3', 'SOP 4', 'SOP 5'],
                ['Komputer', 'Printer', 'Berita Acara', 'Scanner'],
                ['Peringatan 1', 'Peringatan 2', 'Peringatan 3'],
                ['Catatan 1', 'Catatan 2', 'Catatan 3']
            )
        );
    }

    public function test_cover_blade_renders_density_class_and_bottom_boxes_with_many_items(): void
    {
        $dasarHukum = array_map(
            fn ($i) => "Undang-Undang Nomor {$i} Tahun 2023 tentang Penyelenggaraan Kegiatan Statistik Nasional dan Tata Kelola Data",
            range(1, 8)
        );

        $html = view('sop.partials.cover', [
            'data' => [
                'bagian_tim_kerja' => 'Tim Kerja Sistem Informasi Statistik',
                'nama_sop' => 'Pengelolaan Data Perangkat Teknologi Informasi',
                'nomor_sop' => 'SOP-0-01/19036/2026',
                'tgl_pembuatan' => '2026-03-09',
                'tgl_revisi' => '2026-03-09',
                'tgl_efektif' => '2026-03-09',
                'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
                'pengesah_nama' => 'M. Hendy Saputra, S.ST., M.M.',
                'pengesah_nip' => '198701192009121002',
                'dasar_hukum' => $dasarHukum,
                'kualifikasi_pelaksana' => ['Pegawai pada seksi jaringan', 'Minimal D3 Komputer'],
                'keterkaitan' => ['SOP 19562.004', 'SOP 19562.005', 'SOP 19562.006'],
                'peralatan' => ['Komputer dan Printer', 'Surat/Memo', 'Berita Acara'],
                'peringatan' => ['Apabila tidak dilaksanakan maka layanan TI terganggu'],
                'pencatatan_pendataan' => ['Disimpan dalam arsip digital dan log pemeliharaan'],
            ],
        ])->render();

        $this->assertStringContainsString('sop-cover-density-padat', $html);
        $this->assertStringContainsString('Apabila tidak dilaksanakan maka layanan TI terganggu', $html);
        $this->assertStringContainsString('Disimpan dalam arsip digital dan log pemeliharaan', $html);
    }
}
