<?php

namespace App\Support;

class Cover
{
    /**
     * Format nama tim untuk ditampilkan pada cover dan layar:
     * Membuang awalan "SOP Tim ", "SOP ", atau "Tim " di depan teks
     * (tanpa membedakan huruf besar-kecil, hanya di awal, sekali).
     */
    public static function namaTimTampil(?string $nilai): string
    {
        $trimmed = trim((string) ($nilai ?? ''));
        if ($trimmed === '') {
            return '';
        }

        $cleaned = preg_replace('/^(?:SOP\s+Tim\s+|SOP\s+|Tim\s+)/iu', '', $trimmed, 1);

        return trim((string) ($cleaned ?? $trimmed));
    }

    /**
     * Tentukan kelas ukuran huruf untuk sel Nama SOP pada cover berdasarkan panjang karakter.
     */
    public static function kelasNamaSop(?string $nama): string
    {
        $length = mb_strlen(trim((string) ($nama ?? '')));

        if ($length <= 80) {
            return 'sop-nama-normal';
        }

        if ($length <= 140) {
            return 'sop-nama-sedang';
        }

        if ($length <= 220) {
            return 'sop-nama-padat';
        }

        return 'sop-nama-sangat-panjang';
    }

    /**
     * Tentukan kelas kepadatan daftar cover agar seluruh 6 kotak tetap muat dalam 1 halaman A4 landscape.
     *
     * @param  array<int, mixed>  $dasarHukum
     * @param  array<int, mixed>  $kualifikasi
     * @param  array<int, mixed>  $keterkaitan
     * @param  array<int, mixed>  $peralatan
     * @param  array<int, mixed>  $peringatan
     * @param  array<int, mixed>  $pencatatan
     */
    public static function kelasKepadatanDaftar(
        array $dasarHukum,
        array $kualifikasi,
        array $keterkaitan,
        array $peralatan,
        array $peringatan,
        array $pencatatan
    ): string {
        $estimateLines = static function (array $items): int {
            $lines = 0;
            foreach ($items as $item) {
                $trimmed = trim((string) $item);
                if ($trimmed === '') {
                    continue;
                }
                $lines += max(1, (int) ceil(mb_strlen($trimmed) / 72));
            }

            return max(1, $lines);
        };

        $totalLines = max($estimateLines($dasarHukum), $estimateLines($kualifikasi))
            + max($estimateLines($keterkaitan), $estimateLines($peralatan))
            + max($estimateLines($peringatan), $estimateLines($pencatatan));

        if ($totalLines <= 18) {
            return 'sop-cover-density-normal';
        }

        if ($totalLines <= 25) {
            return 'sop-cover-density-padat';
        }

        if ($totalLines <= 34) {
            return 'sop-cover-density-sangat-padat';
        }

        return 'sop-cover-density-ekstrem';
    }
}
