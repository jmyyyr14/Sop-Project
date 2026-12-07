<?php

namespace Database\Seeders;

use App\Models\Team;
use Illuminate\Database\Seeder;

class TeamSeeder extends Seeder
{
    public function run(): void
    {
        $teams = [
            // Pimpinan & Non Teknis
            ['nama' => 'Kepala BPS', 'kode' => '19030', 'jenis' => 'non_teknis', 'urutan' => 0],
            ['nama' => 'Tim Subbagian Umum', 'kode' => '19031', 'jenis' => 'non_teknis', 'urutan' => 1],

            // Golongan Teknis
            ['nama' => 'Tim Statistik Sosial', 'kode' => '19032', 'jenis' => 'teknis', 'urutan' => 2],
            ['nama' => 'Tim Statistik Produksi', 'kode' => '19033', 'jenis' => 'teknis', 'urutan' => 3],
            ['nama' => 'Tim Statistik Distribusi', 'kode' => '19034', 'jenis' => 'teknis', 'urutan' => 4],
            ['nama' => 'Tim Neraca Wilayah dan Analisis Statistik & Penjaminan Kualitas', 'kode' => '19035', 'jenis' => 'teknis', 'urutan' => 5],
            ['nama' => 'Tim Sistem Informasi Statistik', 'kode' => '19036', 'jenis' => 'teknis', 'urutan' => 6],
            ['nama' => 'Tim Pembinaan dan Pelaksanaan Statistik Sektoral', 'kode' => '19039', 'jenis' => 'teknis', 'urutan' => 7],
            ['nama' => 'Tim Sensus, Manajemen Lapangan, dan Mitra', 'kode' => '19030', 'jenis' => 'teknis', 'urutan' => 8],

            // Non Teknis lainnya
            ['nama' => 'Tim Humas & Protokol', 'kode' => '19030', 'jenis' => 'non_teknis', 'urutan' => 9],
            ['nama' => 'Tim Reformasi Birokrasi', 'kode' => '19030', 'jenis' => 'non_teknis', 'urutan' => 10],
        ];

        foreach ($teams as $team) {
            Team::updateOrCreate(
                ['nama' => $team['nama']],
                [
                    'kode' => $team['kode'],
                    'jenis' => $team['jenis'],
                    'urutan' => $team['urutan'],
                    'aktif' => true,
                ]
            );
        }
    }
}
