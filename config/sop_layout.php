<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SOP Layout Configuration
    |--------------------------------------------------------------------------
    |
    | Konfigurasi tata letak halaman SOP untuk A4 Landscape.
    | Semua ukuran dalam milimeter (mm).
    |
    */

    // Ukuran halaman konten (aman 2mm di bawah 190mm agar tidak melahirkan halaman kosong)
    'page_width_mm' => 277,
    'page_height_mm' => 188,

    // Cadangan aman tinggi halaman (tinggi halaman efektif = 188 - 3 = 185mm)
    'safety_margin_mm' => 3,
    'effective_page_height_mm' => 185,

    // Tinggi header tetap (3 baris, total 22mm)
    'header' => [
        'row1_height_mm' => 7,   // No / Aktivitas / Pelaksana / Mutu Baku
        'row2_height_mm' => 10,  // Nama pelaksana
        'row3_height_mm' => 5,   // Nomor kolom
        'total_height_mm' => 22,
    ],

    // Tinggi baris aktivitas
    'row' => [
        'min_height_mm' => 18,            // Tinggi minimum baris aktivitas
        'decision_min_height_mm' => 22,   // Tinggi minimum baris keputusan (belah ketupat)
        'connector_height_mm' => 12,      // Tinggi baris konektor (disiapkan untuk prompt B)
        'max_height_mm' => 120,           // Batas maksimum tinggi baris (potong dengan "…")
    ],

    // Tipografi sel
    'typography' => [
        'font_size_pt' => 8.5,
        'line_height_mm' => 3.6,
        'vertical_padding_mm' => 2,
        'char_width_factor' => 0.56,  // Faktor lebar karakter konservatif (Arial)
    ],

    // Lebar kolom
    'columns' => [
        'no_mm' => 8,
        'aktivitas_mm' => 50,
        'mutu_baku_mm' => 22,         // Masing-masing kolom Mutu Baku (Input, Waktu, Output, Keterangan)
        'executor_min_mm' => 18,      // Minimal lebar kolom pelaksana
        'border_mm' => 0.3,           // Estimasi ketebalan border
    ],

    // Estimasi karakter per baris
    'estimation' => [
        // karakterPerBaris = floor((lebarKolomMm - 3) / (fontPt × 0.3528 × faktorLebar))
        'horizontal_padding_mm' => 3, // Padding horizontal total (kiri+kanan) untuk estimasi
    ],

    // Cover page (sama tinggi dengan halaman tabel)
    'cover' => [
        'height_mm' => 188,
    ],
];
