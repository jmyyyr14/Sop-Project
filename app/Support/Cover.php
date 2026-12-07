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
}
