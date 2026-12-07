<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * DatabaseSeeder Standar Produksi
 *
 * Hanya membuat akun pengguna resmi (Admin & Pegawai) dan konfigurasi awal sistem.
 * TIDAK membuat data dummy SOP.
 * Untuk menyisipkan data dummy/contoh, gunakan:
 *   php artisan db:seed --class=DemoSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. Akun Administrator ─────────────────────────────────────
        // Kredensial diambil dari .env (SEED_ADMIN_EMAIL & SEED_ADMIN_PASSWORD)
        $adminEmail = env('SEED_ADMIN_EMAIL', 'admin@bpsbangkabarat.go.id');
        $adminPassword = env('SEED_ADMIN_PASSWORD', 'Bps!2026');

        if (strlen($adminPassword) < 8) {
            $adminPassword = str_pad($adminPassword, 8, '!');
        }

        User::updateOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'Administrator SOP',
                'password' => Hash::make($adminPassword),
                'role' => 'admin',
            ]
        );

        // ── 2. Pengaturan Awal Sistem (Tabel settings) ────────────────
        Setting::set('pengesah_jabatan', 'Kepala BPS Kabupaten Bangka Barat');
        Setting::set('pengesah_nama', 'M. Hendy Saputra, S.ST., M.M.');
        Setting::set('pengesah_nip', '198701192009121002');

        Setting::set('nomor_sop_format', 'SOP-0-01/1903/2026');
        Setting::firstOrCreate(['key' => 'sop_kode_satker'], ['value' => '1903']);

        Setting::set('dasar_hukum', [
            'Undang-Undang Nomor 16 Tahun 1997 tentang Statistik',
            'Peraturan Pemerintah Nomor 51 Tahun 1999 tentang Penyelenggaraan Statistik',
            'Peraturan Kepala BPS Nomor 19 Tahun 2013 tentang Pedoman Penyusunan Standar Operasional Prosedur Administrasi Pemerintahan di Lingkungan Badan Pusat Statistik',
        ]);

        Setting::set('pelaksana_saran', [
            'Kepala BPS',
            'Kepala Subbagian Umum',
            'Ketua Tim Kerja',
            'Staf Pelaksana',
            'Pengadministrasi Umum',
        ]);

        // ── 4. Data Tim Kerja SOP (Golongan Teknis & Non Teknis) ──────
        $this->call(TeamSeeder::class);

        if (app()->environment('local')) {
            $this->call(TestingUserSeeder::class);
        }
    }
}
