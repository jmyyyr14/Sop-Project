<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Baris Bahasa untuk Validasi
    |--------------------------------------------------------------------------
    |
    | Baris bahasa berikut berisi pesan standar yang ramah dan sopan
    | dalam Bahasa Indonesia untuk formulir aplikasi SOP BPS Bangka Barat.
    |
    */

    'accepted' => ':attribute harus disetujui.',
    'active_url' => ':attribute bukan tautan URL yang valid.',
    'after' => ':attribute harus berupa tanggal setelah :date.',
    'after_or_equal' => ':attribute harus berupa tanggal setelah atau sama dengan :date.',
    'alpha' => ':attribute hanya boleh berisi huruf.',
    'alpha_dash' => ':attribute hanya boleh berisi huruf, angka, setrip, dan garis bawah.',
    'alpha_num' => ':attribute hanya boleh berisi huruf dan angka.',
    'array' => ':attribute harus berupa daftar pilihan.',
    'before' => ':attribute harus berupa tanggal sebelum :date.',
    'before_or_equal' => ':attribute harus berupa tanggal sebelum atau sama dengan :date.',
    'between' => [
        'numeric' => ':attribute harus bernilai antara :min dan :max.',
        'file' => ':attribute harus berukuran antara :min dan :max kilobita.',
        'string' => ':attribute harus berisi antara :min dan :max karakter.',
        'array' => ':attribute harus memiliki antara :min dan :max butir.',
    ],
    'boolean' => ':attribute harus bernilai ya atau tidak.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Kata sandi saat ini tidak sesuai.',
    'date' => ':attribute bukan format tanggal yang benar.',
    'date_equals' => ':attribute harus berupa tanggal yang sama dengan :date.',
    'date_format' => ':attribute tidak cocok dengan format :format.',
    'different' => ':attribute dan :other harus berbeda.',
    'digits' => ':attribute harus terdiri dari :digits angka.',
    'digits_between' => ':attribute harus terdiri dari :min sampai :max angka.',
    'dimensions' => ':attribute memiliki dimensi gambar yang tidak sesuai.',
    'distinct' => ':attribute memiliki nilai duplikat.',
    'email' => ':attribute harus berupa alamat surel (email) yang valid.',
    'ends_with' => ':attribute harus diakhiri salah satu dari berikut: :values.',
    'exists' => ':attribute yang dipilih tidak ditemukan.',
    'file' => ':attribute harus berupa berkas.',
    'filled' => ':attribute wajib diisi.',
    'gt' => [
        'numeric' => ':attribute harus lebih besar dari :value.',
        'file' => ':attribute harus lebih besar dari :value kilobita.',
        'string' => ':attribute harus lebih panjang dari :value karakter.',
        'array' => ':attribute harus memiliki lebih dari :value butir.',
    ],
    'gte' => [
        'numeric' => ':attribute harus lebih besar atau sama dengan :value.',
        'file' => ':attribute minimal harus berukuran :value kilobita.',
        'string' => ':attribute minimal harus berisi :value karakter.',
        'array' => ':attribute minimal harus memiliki :value butir.',
    ],
    'image' => ':attribute harus berupa gambar.',
    'in' => ':attribute yang dipilih tidak valid.',
    'in_array' => ':attribute tidak terdapat dalam :other.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'ip' => ':attribute harus berupa alamat IP yang valid.',
    'ipv4' => ':attribute harus berupa alamat IPv4 yang valid.',
    'ipv6' => ':attribute harus berupa alamat IPv6 yang valid.',
    'json' => ':attribute harus berupa format JSON yang valid.',
    'lt' => [
        'numeric' => ':attribute harus lebih kecil dari :value.',
        'file' => ':attribute harus lebih kecil dari :value kilobita.',
        'string' => ':attribute harus lebih pendek dari :value karakter.',
        'array' => ':attribute harus memiliki kurang dari :value butir.',
    ],
    'lte' => [
        'numeric' => ':attribute harus lebih kecil atau sama dengan :value.',
        'file' => ':attribute maksimal berukuran :value kilobita.',
        'string' => ':attribute maksimal berisi :value karakter.',
        'array' => ':attribute tidak boleh memiliki lebih dari :value butir.',
    ],
    'max' => [
        'numeric' => ':attribute tidak boleh lebih besar dari :max.',
        'file' => ':attribute tidak boleh lebih besar dari :max kilobita.',
        'string' => ':attribute tidak boleh lebih dari :max karakter.',
        'array' => ':attribute tidak boleh lebih dari :max butir.',
    ],
    'mimes' => ':attribute harus berupa berkas berjenis: :values.',
    'mimetypes' => ':attribute harus berupa berkas berjenis: :values.',
    'min' => [
        'numeric' => ':attribute minimal bernilai :min.',
        'file' => ':attribute minimal berukuran :min kilobita.',
        'string' => ':attribute minimal berisi :min karakter.',
        'array' => ':attribute minimal harus memiliki :min butir.',
    ],
    'not_in' => ':attribute yang dipilih tidak valid.',
    'not_regex' => 'Format :attribute tidak valid.',
    'numeric' => ':attribute harus berupa angka.',
    'password' => [
        'letters' => ':attribute harus mengandung setidaknya satu huruf.',
        'mixed' => ':attribute harus mengandung huruf besar dan huruf kecil.',
        'numbers' => ':attribute harus mengandung setidaknya satu angka.',
        'symbols' => ':attribute harus mengandung setidaknya satu simbol.',
        'uncompromised' => ':attribute yang dimasukkan terdeteksi tidak aman, gunakan kata sandi lain.',
    ],
    'present' => ':attribute wajib ada.',
    'regex' => 'Format :attribute tidak sesuai.',
    'required' => ':attribute wajib diisi.',
    'required_if' => ':attribute wajib diisi bila :other adalah :value.',
    'required_unless' => ':attribute wajib diisi kecuali :other memiliki nilai :values.',
    'required_with' => ':attribute wajib diisi bila ada :values.',
    'required_with_all' => ':attribute wajib diisi bila ada :values.',
    'required_without' => ':attribute wajib diisi bila :values tidak ada.',
    'required_without_all' => ':attribute wajib diisi bila tidak ada satupun dari :values.',
    'same' => ':attribute dan :other harus sama.',
    'size' => [
        'numeric' => ':attribute harus berukuran :size.',
        'file' => ':attribute harus berukuran :size kilobita.',
        'string' => ':attribute harus berisi :size karakter.',
        'array' => ':attribute harus mengandung :size butir.',
    ],
    'starts_with' => ':attribute harus diawali dengan salah satu dari: :values.',
    'string' => ':attribute harus berupa teks.',
    'timezone' => ':attribute harus berupa zona waktu yang valid.',
    'unique' => ':attribute sudah digunakan sebelumnya.',
    'uploaded' => ':attribute gagal diunggah.',
    'url' => 'Format tautan :attribute tidak valid.',
    'uuid' => ':attribute harus berupa UUID yang valid.',

    /*
    |--------------------------------------------------------------------------
    | Kustomisasi Nama Atribut (Attributes)
    |--------------------------------------------------------------------------
    |
    | Memberikan nama atribut yang ramah dan mudah dipahami dalam Bahasa Indonesia.
    |
    */

    'attributes' => [
        'name' => 'Nama Lengkap',
        'email' => 'Alamat Surel (Email)',
        'password' => 'Kata Sandi',
        'current_password' => 'Kata Sandi Saat Ini',
        'password_confirmation' => 'Konfirmasi Kata Sandi',
        'role' => 'Peran Pengguna',
        'nomor_sop' => 'Nomor SOP',
        'nama_sop' => 'Nama SOP',
        'bagian_tim_kerja' => 'Bagian / Tim Kerja',
        'tgl_pembuatan' => 'Tanggal Pembuatan',
        'tgl_revisi' => 'Tanggal Revisi',
        'tgl_efektif' => 'Tanggal Efektif',
        'pengesah_jabatan' => 'Jabatan Pengesah',
        'pengesah_nama' => 'Nama Pejabat Pengesah',
        'pengesah_nip' => 'NIP Pengesah',
        'dasar_hukum' => 'Dasar Hukum',
        'kualifikasi_pelaksana' => 'Kualifikasi Pelaksana',
        'keterkaitan' => 'Keterkaitan',
        'peralatan' => 'Peralatan / Perlengkapan',
        'peringatan' => 'Peringatan',
        'pencatatan_pendataan' => 'Pencatatan dan Pendataan',
        'executors' => 'Daftar Pelaksana',
        'activities' => 'Daftar Aktivitas',
        'catatan' => 'Catatan',
        'catatanRevisi' => 'Catatan Revisi',
        'uraian' => 'Uraian Aktivitas',
        'waktu' => 'Waktu Pelaksanaan',
        'input' => 'Kelengkapan / Masukan (Input)',
        'output' => 'Hasil / Keluaran (Output)',
        'keterangan' => 'Keterangan',
    ],

];
