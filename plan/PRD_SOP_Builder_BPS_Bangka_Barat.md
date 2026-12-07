# PRD — Aplikasi Pembuatan SOP Berbasis Web
**BPS Kabupaten Bangka Barat**

| | |
|---|---|
| Versi dokumen | 1.0 (draft) |
| Tanggal | 19 Oktober 2026 |
| Stack | Laravel, Livewire, Alpine.js, MySQL (Laragon) |
| Referensi | e-SOP Setda Depok, template SOP BPS (cover + flowchart) |

---

## 1. Latar Belakang

Pembuatan SOP di BPS Bangka Barat saat ini dilakukan manual (Word/Excel), terutama bagian flowchart yang memakan waktu dan hasilnya tidak seragam. Dibutuhkan aplikasi web yang memandu pegawai mengisi data SOP langkah demi langkah, menggambar flowchart otomatis, dan menghasilkan dokumen siap cetak sesuai template BPS.

## 2. Tujuan

1. Pegawai dari divisi mana pun bisa membuat SOP tanpa keahlian desain.
2. Hasil SOP selalu seragam dan sesuai template BPS (cover + tabel flowchart).
3. Output berupa PDF (cover + SOP) yang bisa dicetak atau disimpan.
4. Setiap pembuatan dan revisi tercatat (riwayat).

**Bukan tujuan (out of scope v1):** alur persetujuan/verifikasi berjenjang, multi-instansi, editor flowchart drag-and-drop bebas, SOP bersarang (SOP dalam SOP), notifikasi email.

## 3. Pengguna

| Peran | Deskripsi | Hak akses |
|---|---|---|
| Admin | Pengelola aplikasi | Semua SOP, kelola akun (via seeder/DB), ubah default cover |
| Pegawai | Pegawai divisi mana pun di BPS Bangka Barat | Buat, edit, lihat, cetak SOP |

- Akun dibuat lewat **seeder Laravel**. Tidak ada halaman registrasi.
- Pengguna semi-teknis, banyak yang berusia lanjut. **Antarmuka harus sangat sederhana**: tombol besar, teks jelas, langkah berurutan, pesan error mudah dipahami.

## 4. Alur Utama

```
Login → Dashboard → Buat SOP (wizard 4 langkah) → Simpan → Cetak / PDF
                                  │
                                  ├─ 1. Cover        (live preview)
                                  ├─ 2. Pelaksana
                                  ├─ 3. Aktivitas + Flowchart + Mutu Baku (live preview)
                                  └─ 4. Preview Final
```

## 5. Kebutuhan Fungsional

### 5.1 Login
- Login dengan email + password (Laravel Breeze, tampilan login saja).
- Logout, sesi aman, tanpa registrasi dan tanpa lupa password pada v1.

### 5.2 Dashboard
Mengikuti referensi Setda Depok, disesuaikan untuk BPS:
- **Kartu statistik:** Total SOP, SOP Draft, SOP Final, Jumlah Bagian/Tim Kerja.
- **Daftar SOP:** tabel dengan pencarian, urutan terbaru, kolom: No, Nomor SOP, Nama SOP, Bagian/Tim Kerja, Tgl Pembuatan, Versi, Status, Aksi (Lihat, Edit, Cetak, Riwayat).
- **Aktivitas terbaru:** 10 riwayat terakhir (siapa membuat/merevisi SOP apa, kapan).
- Tombol besar **"+ Buat SOP Baru"**.

### 5.3 Wizard Buat SOP
Empat langkah dengan indikator progres di atas. Tombol **Kembali / Lanjut / Simpan Draft** selalu terlihat. Data tersimpan otomatis sebagai draft saat pindah langkah.

#### Langkah 1 — Cover (dengan Live Preview)
Layout dua kolom: form di kiri, preview cover di kanan. Preview berubah **seketika** saat user mengetik.

**Aturan: semua field wajib diisi.** Field daftar wajib punya minimal 1 butir. Tombol Lanjut aktif hanya jika semua valid; field kosong ditandai merah dengan pesan jelas.

| # | Field | Tipe | Catatan |
|---|---|---|---|
| 1 | Logo BPS | gambar | Tetap, otomatis |
| 2 | Nama instansi | teks tetap | "BADAN PUSAT STATISTIK / BPS Kabupaten Bangka Barat". Tetap, tidak diinput user |
| 3 | Bagian/Tim Kerja | teks | |
| 4 | Nomor SOP | teks | Format mengikuti template, mis. `SOP-.../19.../2011`. Input bebas dengan contoh format |
| 5 | Nama SOP | teks | |
| 6 | Tgl Pembuatan | tanggal | |
| 7 | Tgl Revisi | tanggal | |
| 8 | Tgl Efektif | tanggal | |
| 9 | Disahkan oleh — Jabatan | teks | Default: "Kepala BPS Kabupaten Bangka Barat" |
| 10 | Disahkan oleh — Nama | teks | |
| 11 | Disahkan oleh — NIP | teks | |
| 12 | Dasar Hukum | daftar bernomor | Default terisi: Perpres 86/2007; Perka BPS 19/2013; Perka BPS 5/2023. Bisa diubah/tambah/hapus |
| 13 | Kualifikasi Pelaksana | daftar bernomor | |
| 14 | Keterkaitan | daftar bernomor | |
| 15 | Peralatan/Perlengkapan | daftar bernomor | |
| 16 | Peringatan | daftar bernomor | |
| 17 | Pencatatan dan Pendataan | daftar bernomor | |

Komponen **daftar bernomor**: tombol "+ Tambah butir", tombol hapus per butir, penomoran otomatis.

#### Langkah 2 — Pelaksana
- User menginput sendiri nama-nama pelaksana (mis. Kepala BPS, Kasubbag Umum, Ketua Tim, Petugas Lapangan).
- Tombol "+ Tambah Pelaksana", hapus, urutkan dengan tombol naik/turun.
- Urutan pelaksana = urutan kolom pada tabel flowchart (kolom (3), (4), dst).
- Minimal 1 pelaksana. Disarankan maksimal 8 agar muat di A4 landscape (peringatan jika lebih).
- Preview header tabel "Pelaksana" tampil langsung.

#### Langkah 3 — Aktivitas, Flowchart, dan Mutu Baku
Satu aktivitas = satu baris pada tabel akhir. Model input berbasis **form per aktivitas**, bukan kanvas gambar.

Per aktivitas, user mengisi:

| Field | Keterangan |
|---|---|
| Uraian aktivitas | Teks bebas multi-baris (fleksibel panjang/pendek) |
| Pelaksana | Dipilih dari daftar pelaksana langkah 2 (tombol/pilihan besar) |
| Bentuk | Tiga tombol bergambar: **Mulai/Selesai** (lonjong), **Proses** (kotak), **Keputusan** (belah ketupat) |
| Lanjut ke | Default otomatis ke aktivitas berikutnya. Opsional pilih nomor lain (lompat) |
| Jika Ya → no. / Jika Tidak → no. | Muncul hanya untuk bentuk Keputusan |
| Input | Teks (mutu baku) |
| Waktu | Teks (mis. "30 menit", "1 hari") |
| Output | Teks |
| Keterangan | Teks |

Fitur:
- Tambah, hapus, duplikat aktivitas.
- Ubah urutan dengan tombol naik/turun; nomor dan panah **update otomatis**.
- **Live preview flowchart** di samping/bawah form, memakai renderer yang sama dengan PDF.
- Validasi: harus ada tepat satu Mulai dan minimal satu Selesai; keputusan wajib punya Ya dan Tidak; pelaksana wajib dipilih; semua kolom mutu baku wajib diisi.

**Aturan panah flowchart (otomatis):**
1. Aktivitas biasa → panah ke aktivitas berikutnya (atau ke tujuan "Lanjut ke" bila diatur).
2. Keputusan → dua panah berlabel **Ya** dan **Tidak** ke tujuan masing-masing.
3. Panah antar kolom berbeda: garis siku (horizontal-vertikal) dengan ujung panah.
4. Panah ke atas (kembali/loop) digambar melalui jalur samping agar tidak menimpa kotak.
5. Mulai/Selesai tidak punya panah keluar jika bentuk Selesai.

#### Langkah 4 — Preview Final
- Tampilan persis seperti dokumen cetak: halaman cover lalu halaman tabel SOP.
- Tombol: **Cetak**, **Simpan sebagai PDF**, **Simpan & Selesai** (status Final), **Kembali Edit**.

### 5.4 Output
- Dokumen: **A4 landscape**. Isi: halaman cover, lalu tabel SOP flowchart.
- Tabel SOP yang panjang otomatis berlanjut ke halaman berikutnya; **header tabel diulang** di setiap halaman, baris tidak terpotong di tengah.
- Dua jalur output: (a) tombol Cetak browser dengan CSS `@page`, (b) unduh PDF dari server (Browsershot/Chromium). Hasil kedua jalur harus identik secara visual.
- Struktur tabel SOP mengikuti template BPS:
  `No (1) | Aktivitas (2) | Pelaksana (3…n) | Mutu Baku: Input, Waktu, Output, Keterangan` dengan baris nomor kolom di bawah header.

### 5.5 Riwayat Pembuatan
- Setiap SOP baru dicatat: "Dibuat oleh {user}, {tanggal-jam}".
- Setiap simpan perubahan pada SOP final dicatat sebagai **revisi** baru dengan nomor versi (v1, v2, …) dan **catatan revisi** (wajib diisi singkat).
- Halaman riwayat per SOP: daftar versi, pembuat, waktu, catatan.
- Bisa **melihat** dan **mencetak** versi lama. Memulihkan versi lama = membuat versi baru dari snapshot tersebut.
- Dashboard menampilkan aktivitas terbaru lintas SOP.

### 5.6 Kelola SOP
- Lihat, edit (menghasilkan revisi), hapus (konfirmasi dua langkah; soft delete), duplikat SOP sebagai dasar SOP baru.
- Pencarian dan filter: nama/nomor SOP, bagian/tim kerja, status.

## 6. Desain Antarmuka

- **Identitas BPS:** palet biru BPS sebagai warna utama, aksen oranye dan hijau dari logo untuk status/tombol sekunder. Logo BPS di header.
- **Layout:** sidebar kiri (Dashboard, Daftar SOP, Riwayat), topbar dengan nama user, area konten lebar.
- **Ramah pengguna usia lanjut:**
  - Ukuran huruf dasar ≥ 16 px, kontras tinggi.
  - Tombol besar dengan label teks (bukan ikon saja).
  - Satu tugas utama per layar, wizard dengan progres jelas.
  - Bahasa Indonesia sederhana; pesan error spesifik ("Nama SOP belum diisi").
  - Konfirmasi sebelum hapus; simpan draft otomatis.
  - Tooltip/contoh isian pada field yang membingungkan (mis. format nomor SOP).
- **Responsif:** prioritas desktop/laptop; tablet tetap layak dipakai.
- **Preview dokumen** meniru template BPS: garis tabel, huruf, abu-abu header "DASAR HUKUM:", dll.

## 7. Model Data

```
users
  id, name, email, password, role (admin|pegawai), timestamps

sops
  id, user_id, status (draft|final), current_version
  bagian_tim_kerja, nomor_sop, nama_sop
  tgl_pembuatan, tgl_revisi, tgl_efektif
  pengesah_jabatan, pengesah_nama, pengesah_nip
  dasar_hukum JSON, kualifikasi_pelaksana JSON, keterkaitan JSON,
  peralatan JSON, peringatan JSON, pencatatan_pendataan JSON
  timestamps, soft_deletes

sop_executors
  id, sop_id, nama, urutan

sop_activities
  id, sop_id, urutan, uraian, executor_id,
  shape (start_end|process|decision),
  next_activity_id (nullable), yes_activity_id (nullable), no_activity_id (nullable),
  input, waktu, output, keterangan

sop_revisions
  id, sop_id, user_id, version, catatan, snapshot JSON, created_at
```

Relasi: `User 1-n Sop`, `Sop 1-n SopExecutor`, `Sop 1-n SopActivity`, `Sop 1-n SopRevision`.
Snapshot revisi berisi seluruh data SOP (cover, pelaksana, aktivitas) saat disimpan.

## 8. Struktur Halaman & Rute

| Rute | Fungsi |
|---|---|
| `/login` | Login |
| `/dashboard` | Statistik, daftar SOP, aktivitas terbaru |
| `/sop` | Daftar semua SOP + filter |
| `/sop/create` | Wizard (langkah 1–4) |
| `/sop/{id}` | Lihat SOP |
| `/sop/{id}/edit` | Edit (wizard, simpan = revisi) |
| `/sop/{id}/history` | Riwayat versi |
| `/sop/{id}/version/{v}` | Lihat versi lama |
| `/sop/{id}/pdf` | Unduh PDF |
| `/sop/{id}/print` | Halaman cetak (CSS print) |

## 9. Arsitektur Teknis

- **Backend:** Laravel (versi stabil terkini), MySQL, dijalankan lewat Laragon.
- **Auth:** Laravel Breeze (login saja), user dari `DatabaseSeeder`.
- **Frontend:** Blade + Livewire (wizard, live preview) + Alpine.js + Tailwind CSS.
- **Renderer dokumen:** satu set partial Blade (`cover`, `sop-table`) dipakai oleh live preview, halaman cetak, dan PDF, sehingga hasil identik.
- **Flowchart:** SVG dihitung server-side dari matriks baris × kolom pelaksana (service class `FlowchartRenderer`). Jalur panah dihitung dengan aturan pada 5.3.
- **PDF:** Spatie Browsershot (butuh Node + Chromium/Puppeteer). Fallback: cetak browser. DomPDF tidak dipakai karena lemah pada SVG.
- **Riwayat:** service `SopRevisionService` membuat snapshot JSON dalam transaksi saat simpan.
- **Validasi:** Form Request / aturan Livewire per langkah.

## 10. Kebutuhan Non-Fungsional

- Live preview responsif (< 300 ms setelah ketikan, dengan debounce).
- Hasil PDF konsisten dengan preview; teks tidak terpotong, tabel tidak keluar halaman.
- Keamanan: CSRF, validasi input, escaping output, hash password, hak akses via policy.
- Data tidak hilang: autosave draft; soft delete.
- Dapat dijalankan di Laragon (Windows) dan di server Linux biasa.

## 11. Kriteria Penerimaan

1. Pegawai bisa login, membuat SOP lengkap dari cover sampai PDF tanpa bantuan teknis.
2. Cover live preview berubah seketika saat mengetik; tidak bisa lanjut bila ada field kosong.
3. Pelaksana yang diinput tampil sebagai kolom header tabel, sesuai urutan.
4. Flowchart (lonjong, kotak, belah ketupat, panah, label Ya/Tidak) tergambar benar dan otomatis mengikuti urutan/lompatan.
5. PDF A4 landscape berisi cover + tabel SOP, header berulang antar halaman; cetak browser memberi hasil sama.
6. Riwayat mencatat pembuatan dan setiap revisi beserta catatan, versi lama bisa dibuka.
7. Tampilan mencerminkan identitas BPS dan nyaman dipakai pengguna non-teknis.

## 12. Rencana Pengerjaan

| Tahap | Isi |
|---|---|
| 1 | Setup Laravel di Laragon, Breeze, Livewire, Tailwind, seeder user |
| 2 | Migration + model + relasi |
| 3 | Layout BPS + Dashboard |
| 4 | Wizard langkah 1: Cover + live preview |
| 5 | Wizard langkah 2: Pelaksana |
| 6 | Wizard langkah 3: Aktivitas + renderer flowchart SVG |
| 7 | Preview final + print CSS + PDF (Browsershot) |
| 8 | Riwayat/revisi + kelola SOP (edit, hapus, duplikat) |
| 9 | Polesan UI ramah pengguna, uji dengan pegawai, perbaikan |

## 13. Risiko & Catatan

| Risiko | Mitigasi |
|---|---|
| Rute panah rumit pada flowchart dengan banyak loop | Aturan jalur sederhana dan terdokumentasi; uji dengan SOP nyata (contoh Setda Depok) |
| Browsershot butuh Node/Chromium | Dokumentasikan instalasi di Laragon; sediakan cetak browser sebagai cadangan |
| Pengguna kesulitan memahami "lompat" dan keputusan | Contoh, tooltip, preview langsung, label bahasa sehari-hari |
| Terlalu banyak pelaksana tidak muat A4 | Peringatan di langkah 2 (disarankan ≤ 8) |
| Semua field cover wajib, pengguna terhambat | Beri nilai default (instansi, jabatan pengesah, dasar hukum umum) dan pesan error jelas |

## 14. Pertanyaan Terbuka

1. Format baku nomor SOP BPS Bangka Barat (agar bisa dibuat pola/placeholder otomatis).
2. Nama dan NIP pengesah: tetap per periode (disimpan sebagai default admin) atau diinput tiap SOP?
3. Contoh SOP BPS nyata untuk uji coba renderer flowchart.
