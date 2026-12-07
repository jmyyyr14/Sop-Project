# SOPACAK

**Sistem Optimalisasi Prosedural dan Cara Alur Kerja**

> _SOP Tertata, Alur Kerja Terjaga, Kinerja Optimal._

## Tentang SOPACAK

SOPACAK adalah sistem penyusunan dan pengelolaan Standar Operasional Prosedur (SOP) berbasis web untuk BPS Kabupaten Bangka Barat yang dirancang sesuai format PermenPAN-RB No. 35 Tahun 2012 dan Pedoman Tata Naskah BPS (Perka BPS No. 19 Tahun 2013).

---

## 1. Persyaratan Sistem

- **OS**: Windows (Laragon disarankan) atau Linux
- **Web Server**: Apache / Nginx
- **PHP**: >= 8.2 (ekstensi: pdo, pdo_mysql, mbstring, openssl, tokenizer, xml, ctype, json, fileinfo)
- **Database**: MySQL / MariaDB (atau SQLite untuk pengujian)
- **Node.js**: >= 20.x dan **NPM**
- **Headless Chrome / Puppeteer**: untuk ekspor dokumen PDF pixel-perfect

---

## 2. Panduan Instalasi dari Nol di Laragon (Windows)

1. **Letakkan Proyek**:
   Salin atau clone proyek ini ke dalam folder root web Laragon:

    ```sh
    c:\laragon\www\SopProject
    ```

2. **Buka Terminal Laragon**:
   Klik kanan di mana saja pada jendela Laragon &rarr; **Laragon** &rarr; **Terminal**.

3. **Pasang Dependensi PHP & Node.js**:

    ```sh
    composer install
    npm install
    ```

4. **Konfigurasi Berkas Lingkungan (.env)**:
   Salin `.env.example` menjadi `.env`:

    ```sh
    cp .env.example .env
    php artisan key:generate
    ```

    Sesuaikan parameter database di `.env` (misal untuk Laragon MySQL):

    ```env
    APP_NAME="SOPACAK"
    APP_ENV=local
    APP_DEBUG=true
    APP_URL=http://sopproject.test

    APP_LOCALE=id
    APP_FALLBACK_LOCALE=id

    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=sop_builder
    DB_USERNAME=root
    DB_PASSWORD=

    # Kredensial akun awal seeder (minimal 12 karakter)
    SEED_ADMIN_EMAIL=admin@example.com
    SEED_ADMIN_PASSWORD=isi_password_admin_minimal_12_karakter
    SEED_PEGAWAI_EMAIL=pegawai@example.com
    SEED_PEGAWAI_PASSWORD=isi_password_pegawai_minimal_12_karakter
    ```

5. **Pasang Binary Chrome untuk Browsershot (Ekspor PDF)**:

    ```sh
    npx puppeteer browsers install chrome
    ```

    Lalu pastikan path Chrome dan Node.js pada `.env` sudah sesuai (gunakan forward slash `/`):

    ```env
    BROWSERSHOT_CHROME_PATH="C:/Users/<Username>/.cache/puppeteer/chrome/win64-<versi>/chrome-win64/chrome.exe"
    BROWSERSHOT_NODE_BINARY="C:/laragon/bin/nodejs/node-<versi>-win-x64/node.exe"
    BROWSERSHOT_NPM_BINARY="C:/laragon/bin/nodejs/node-<versi>-win-x64/npm.cmd"
    ```

6. **Migrasi Database & Seeding Awal**:

    ```sh
    php artisan migrate
    php artisan db:seed
    ```

    > **Catatan Seeder**: `DatabaseSeeder` hanya membuat akun resmi Admin, Pegawai, dan pengaturan awal (tanpa data dummy).

7. **Kompilasi Aset Frontend**:
    ```sh
    npm run build
    ```
    Untuk mode pengembangan (live reload):
    ```sh
    npm run dev
    ```

---

## 3. Data Dummy / Contoh (DemoSeeder)

Jika Anda ingin mengisi database dengan contoh SOP peragaan (misalnya SOP Cuti Pegawai), jalankan perintah manual berikut:

```sh
php artisan db:seed --class=DemoSeeder
```

---

## 4. Manajemen Akun Pegawai

Anda dapat menambah akun pegawai baru secara langsung melalui perintah Artisan tanpa harus masuk ke database atau tinker:

```sh
# Tambah akun pegawai baru (kata sandi dibuatkan acak otomatis):
php artisan sop:user-create "Contoh Pegawai" "contoh@example.com"

# Tambah akun pegawai dengan kata sandi khusus:
php artisan sop:user-create "Contoh Pegawai" "contoh@example.com" --password="PasswordKuat123!"

# Tambah akun administrator baru:
php artisan sop:user-create "Admin Tambahan" "admin2@example.com" --role=admin
```

Setiap pengguna yang telah masuk dapat mengubah kata sandinya secara mandiri melalui menu **Profil & Kata Sandi** (pojok kanan atas).

---

## 5. Pencadangan Database (Backup)

Sistem menyediakan perintah Artisan untuk mencadangkan seluruh isi database:

```sh
php artisan sop:backup
```

- Berkas cadangan otomatis disimpan ke folder `storage/app/backups/`.
- Format berkas: `sopacak-backup-{tanggal}.sql` (contoh: `sopacak-backup-2026-01-15_08-30-00.sql`).
- Anda dapat menyetel jadwal cron atau Task Scheduler Windows untuk menjalankan perintah ini secara berkala.

---

## 6. Fitur Pengaturan Sistem (Khusus Administrator)

Menu **Pengaturan** pada bilah samping (sidebar) hanya dapat diakses oleh akun dengan peran **admin**:

- **Nilai Standar Pengesahan**: Jabatan, Nama Lengkap, dan NIP Kepala BPS.
- **Pola Contoh Nomor SOP**: Format panduan penomoran dokumen.
- **Dasar Hukum Default**: Peraturan standar yang otomatis terisi pada setiap SOP baru.
- **Daftar Saran Pelaksana (Chips)**: Pilihan cepat pelaksana yang memudahkan pegawai saat menyusun alur.

---

## 7. Checklist Kesiapan Produksi (Go-Live)

Sebelum aplikasi digunakan secara operasional di kantor, lakukan checklist berikut:

1. **Atur Mode Lingkungan di `.env`**:
    ```env
    APP_ENV=production
    APP_DEBUG=false
    ```
2. **Ganti Kata Sandi Awal**:
   Masuk ke aplikasi dan ubah kata sandi akun `admin@bpsbangkabarat.go.id` dan akun default lainnya dengan kata sandi yang kuat.
3. **Kompilasi Aset Frontend Produksi**:
    ```sh
    npm run build
    ```
4. **Optimasi Cache Laravel**:
    ```sh
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    ```
5. **Uji Ekspor PDF**:
   Buka salah satu SOP berstatus Final dan pastikan fitur **Unduh PDF** berjalan lancar.
6. **Pastikan Hak Akses Folder**:
   Pastikan folder `storage` dan `bootstrap/cache` memiliki izin tulis (writable) oleh web server.

---

## 8. Deployment & Konfigurasi Fitur PDF (Browsershot)

Fitur ekspor PDF menggunakan library [Spatie Browsershot](https://github.com/spatie/browsershot) berbasis headless Chrome/Chromium. Seluruh path dibaca secara dinamis dari `config/services.php` (variabel lingkungan `.env`) dengan mekanisme deteksi otomatis berurutan (_fallback auto-detection_) saat variabel kosong.

### A. Persyaratan Server

Untuk menjalankan fitur ekspor PDF otomatis pada server:

- **Node.js**: Versi 20 LTS atau lebih baru
- **NPM**: Paket manajer Node
- **Chromium / Google Chrome**: Mesin rendering headless browser
- **Puppeteer**: Terpasang di dependensi `package.json`
- **Font Sistem**: Paket `fonts-liberation` (agar tipografi dokumen SOP konsisten dan proporsional)

### B. Perintah Instalasi Server Ubuntu / Debian

Jalankan perintah berikut pada terminal server:

```sh
# 1. Pasang Node.js, NPM, Chromium, dan font Liberation
sudo apt update
sudo apt install -y nodejs npm chromium fonts-liberation

# Paket dependensi rendering headless Linux tambahan (bila diperlukan):
sudo apt install -y libnss3 libatk1.0-0 libatk-bridge2.0-0 libcups2 libdrm2 libxcomposite1 libxdamage1 libxfixes3 libxrandr2 libgbm1 libasound2

# 2. Pasang dependensi JavaScript proyek (Puppeteer)
cd /path/ke/proyek/SopProject
npm install puppeteer
```

### C. Konfigurasi Lingkungan (.env)

> **Penting**: File `.env` bersifat spesifik per lingkungan dan **TIDAK boleh disalin langsung antar server/mesin**. Path file di Windows tidak akan berfungsi di Linux, dan sebaliknya.

Semua path yang dituliskan di `.env` **wajib menggunakan garis miring biasa (_forward slash_ `/`)**, bahkan pada sistem operasi Windows.

#### Opsi 1: Mode Deteksi Otomatis (Direkomendasikan)

Biarkan variabel `BROWSERSHOT_*` kosong di `.env`. Aplikasi akan mendeteksi Node/NPM dari PATH sistem (`which`/`where`) dan Chrome dari lokasi standar server Linux (`/usr/bin/chromium`, `/usr/bin/google-chrome-stable`) atau Windows (`Program Files`, cache Puppeteer):

```env
BROWSERSHOT_CHROME_PATH=
BROWSERSHOT_NODE_BINARY=
BROWSERSHOT_NPM_BINARY=
BROWSERSHOT_TIMEOUT=60
BROWSERSHOT_TEMP_DIR=
BROWSERSHOT_NO_SANDBOX=true
```

#### Opsi 2: Konfigurasi Manual Windows (Laragon)

```env
BROWSERSHOT_CHROME_PATH="C:/Users/<Username>/.cache/puppeteer/chrome/win64-<versi>/chrome-win64/chrome.exe"
BROWSERSHOT_NODE_BINARY="C:/laragon/bin/nodejs/node-<versi>-win-x64/node.exe"
BROWSERSHOT_NPM_BINARY="C:/laragon/bin/nodejs/node-<versi>-win-x64/npm.cmd"
BROWSERSHOT_TIMEOUT=60
BROWSERSHOT_TEMP_DIR="storage/app/browsershot-tmp"
BROWSERSHOT_NO_SANDBOX=true
```

#### Opsi 3: Konfigurasi Manual Linux Server (Ubuntu/Debian)

```env
BROWSERSHOT_CHROME_PATH="/usr/bin/chromium"
BROWSERSHOT_NODE_BINARY="/usr/bin/node"
BROWSERSHOT_NPM_BINARY="/usr/bin/npm"
BROWSERSHOT_TIMEOUT=60
BROWSERSHOT_TEMP_DIR="storage/app/browsershot-tmp"
BROWSERSHOT_NO_SANDBOX=true
```

### D. Menjalankan Perintah Pemeriksaan (Diagnostic Check)

Jalankan perintah Artisan berikut untuk menguji kesiapan dependensi dan memastikan render PDF berfungsi normal:

```sh
php artisan sop:pdf-check
```

Perintah ini akan:

1. Memeriksa path dan versi Node.js, NPM, serta Chromium yang aktif/terdeteksi.
2. Memastikan direktori temp (`storage/app/browsershot-tmp`) ada dan dapat ditulisi (_writable_).
3. Menguji render dokumen PDF sementara (`<h1>Tes</h1>`) ke folder temp, memvalidasi integritas berkas, lalu otomatis menghapusnya (tanpa menyimpan file sisa di root proyek).
4. Menampilkan status **OK** atau **GAGAL** disertai saran perbaikan konkret jika ada dependensi yang belum terpenuhi.

### E. Izin Folder (Permissions)

Pastikan folder `storage` dan `bootstrap/cache` dapat ditulisi oleh web server:

```sh
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

### F. Opsi Cadangan (Fallback Shared Hosting)

Jika aplikasi ditempatkan pada shared hosting tanpa izin menjalankan headless Chromium/Node:

- Sistem tidak akan mengalami error 500.
- Tombol **Unduh PDF** otomatis dinonaktifkan dengan pesan tooltip ramah:
    > _"PDF otomatis tidak tersedia di server ini. Gunakan Cetak lalu Simpan sebagai PDF."_
- Pengguna tetap dapat mengunduh dokumen dengan menekan tombol **Cetak SOP**, lalu memilih opsi tujuan **"Simpan sebagai PDF" (_Save as PDF_)** pada kotak dialog cetak browser (Ctrl+P).

---

## 9. Lisensi

Hak Cipta &copy; 2026 Badan Pusat Statistik Kabupaten Bangka Barat.
