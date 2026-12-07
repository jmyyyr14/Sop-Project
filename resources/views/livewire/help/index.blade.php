<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="bg-gradient-to-r from-sky-800 to-sky-900 rounded-2xl text-white p-6 sm:p-8 shadow-sm">
        <div class="flex items-center gap-3 text-sky-200 text-sm font-medium mb-2">
            <x-icon name="question-mark-circle" class="w-5 h-5" />
            <span>Pusat Bantuan & Panduan</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Panduan {{ config('sopacak.nama') }}</h1>
        <p class="mt-1 text-sky-200 text-sm font-medium">
            {{ config('sopacak.kepanjangan') }}
        </p>
        <p class="mt-2 text-sky-100 text-base max-w-2xl leading-relaxed">
            {{ config('sopacak.nama') }} membantu Anda menyusun SOP, menyesuaikan diagram alir, mencetak, dan merevisi
            Standar Operasional Prosedur di {{ config('sopacak.instansi') }}.
        </p>
    </div>

    <!-- Accordion Wrapper -->
    <div x-data="{
        active: window.location.hash === '#konektor' ? 5 : (window.location.hash === '#garis-panah' ? 6 : 1),
        syncFromHash() {
            if (window.location.hash === '#konektor') {
                this.active = 5;
            } else if (window.location.hash === '#garis-panah') {
                this.active = 6;
            }
        }
    }" x-init="syncFromHash()" @hashchange.window="syncFromHash()" class="space-y-3">

        <!-- 1. Membuat SOP Baru -->
        <div class="bg-surface rounded-2xl border border-line overflow-hidden shadow-sm transition-all">
            <button type="button" @click="active = (active === 1 ? null : 1)"
                :aria-expanded="(active === 1).toString()"
                class="w-full flex items-center justify-between p-5 sm:p-6 text-left cursor-pointer hover:bg-surface-2 focus:outline-none transition-colors">
                <div class="flex items-center gap-4">
                    <span
                        class="flex items-center justify-center w-9 h-9 rounded-xl bg-accent-muted text-accent-text font-bold text-base">
                        1
                    </span>
                    <div>
                        <h2 class="text-lg font-bold text-body">Membuat SOP Baru</h2>
                        <p class="text-sm text-muted">Mulai dokumen dari tombol di dashboard atau menu SOP.</p>
                    </div>
                </div>
                <x-icon name="chevron-down" class="w-5 h-5 text-muted transition-transform duration-200 icon-fixed"
                    x-bind:class="active === 1 ? 'rotate-180 text-accent-text' : ''" />
            </button>

            <div x-show="active === 1" x-collapse
                class="px-6 pb-6 pt-2 border-t border-line text-body space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="p-4 rounded-xl bg-surface-2 border border-line">
                        <span
                            class="inline-block px-2.5 py-1 rounded bg-accent-muted text-accent-text text-xs font-semibold mb-2">Langkah
                            1</span>
                        <h3 class="font-bold text-body text-sm">Klik Tombol Buat SOP</h3>
                        <p class="text-xs text-muted mt-1">Tekan tombol biru <strong>"Buat SOP Baru"</strong> di
                            Dashboard atau di halaman Daftar SOP.</p>
                    </div>
                    <div class="p-4 rounded-xl bg-surface-2 border border-line">
                        <span
                            class="inline-block px-2.5 py-1 rounded bg-accent-muted text-accent-text text-xs font-semibold mb-2">Langkah
                            2</span>
                        <h3 class="font-bold text-body text-sm">Draft Otomatis Siap</h3>
                        <p class="text-xs text-muted mt-1">Sistem membuat draf awal versi 1 dan langsung membuka
                            formulir penyusunan berurutan (wizard).</p>
                    </div>
                    <div class="p-4 rounded-xl bg-surface-2 border border-line">
                        <span
                            class="inline-block px-2.5 py-1 rounded bg-accent-muted text-accent-text text-xs font-semibold mb-2">Langkah
                            3</span>
                        <h3 class="font-bold text-body text-sm">Autosave Otomatis</h3>
                        <p class="text-xs text-muted mt-1">Setiap ketikan Anda tersimpan otomatis. Anda tidak perlu
                            takut kehilangan data jika listrik padam.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Mengisi Cover Dokumen -->
        <div class="bg-surface rounded-2xl border border-line overflow-hidden shadow-sm transition-all">
            <button type="button" @click="active = (active === 2 ? null : 2)"
                :aria-expanded="(active === 2).toString()"
                class="w-full flex items-center justify-between p-5 sm:p-6 text-left cursor-pointer hover:bg-surface-2 focus:outline-none transition-colors">
                <div class="flex items-center gap-4">
                    <span
                        class="flex items-center justify-center w-9 h-9 rounded-xl bg-accent-muted text-accent-text font-bold text-base">
                        2
                    </span>
                    <div>
                        <h2 class="text-lg font-bold text-body">Mengisi Cover Dokumen SOP</h2>
                        <p class="text-sm text-muted">Kelengkapan identitas, dasar hukum, dan pengesahan.</p>
                    </div>
                </div>
                <x-icon name="chevron-down" class="w-5 h-5 text-muted transition-transform duration-200 icon-fixed"
                    x-bind:class="active === 2 ? 'rotate-180 text-accent-text' : ''" />
            </button>

            <div x-show="active === 2" x-collapse
                class="px-6 pb-6 pt-2 border-t border-line text-body space-y-4">
                <ul class="space-y-3 text-sm">
                    <li class="flex items-start gap-3">
                        <span class="w-2 h-2 rounded-full bg-accent mt-2 shrink-0"></span>
                        <div>
                            <strong>Nomor & Judul SOP:</strong> Gunakan judul dengan kata kerja aktif yang jelas,
                            misalnya <em>"Prosedur Pengajuan Cuti Pegawai"</em>.
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="w-2 h-2 rounded-full bg-accent mt-2 shrink-0"></span>
                        <div>
                            <strong>Tanggal Pembuatan & Pengesahan:</strong> Tanggal pembuatan minimal terisi tanggal
                            hari kerja saat SOP disusun.
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="w-2 h-2 rounded-full bg-accent mt-2 shrink-0"></span>
                        <div>
                            <strong>Pengesah Dokumen:</strong> Default terisi Kepala BPS Kabupaten Bangka Barat berserta
                            NIP resmi. Anda dapat menyesuaikannya bila pengesah berbeda.
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="w-2 h-2 rounded-full bg-accent mt-2 shrink-0"></span>
                        <div>
                            <strong>6 Bagian Pelengkap:</strong> Dasar Hukum, Kualifikasi Pelaksana, Keterkaitan,
                            Peralatan/Perlengkapan, Peringatan, dan Pencatatan/Pendataan. Klik tombol <em>"+ Tambah
                                Butir"</em> untuk menambah baris pada masing-masing bagian.
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <!-- 3. Menambah Pelaksana -->
        <div class="bg-surface rounded-2xl border border-line overflow-hidden shadow-sm transition-all">
            <button type="button" @click="active = (active === 3 ? null : 3)"
                :aria-expanded="(active === 3).toString()"
                class="w-full flex items-center justify-between p-5 sm:p-6 text-left cursor-pointer hover:bg-surface-2 focus:outline-none transition-colors">
                <div class="flex items-center gap-4">
                    <span
                        class="flex items-center justify-center w-9 h-9 rounded-xl bg-accent-muted text-accent-text font-bold text-base">
                        3
                    </span>
                    <div>
                        <h2 class="text-lg font-bold text-body">Menambah Pelaksana (Aktor Alur)</h2>
                        <p class="text-sm text-muted">Jabatan atau peran yang menjadi kolom pelaksana pada tabel
                            flowchart.</p>
                    </div>
                </div>
                <x-icon name="chevron-down" class="w-5 h-5 text-muted transition-transform duration-200 icon-fixed"
                    x-bind:class="active === 3 ? 'rotate-180 text-accent-text' : ''" />
            </button>

            <div x-show="active === 3" x-collapse
                class="px-6 pb-6 pt-2 border-t border-line text-body space-y-4">
                <p class="text-sm leading-relaxed">
                    Setiap pelaksana yang Anda daftarkan di Langkah 2 akan menjadi kolom vertikal di tabel SOP. Minimal
                    1 pelaksana, disarankan 2 hingga 5 pelaksana.
                </p>
                <div class="bg-surface-2 p-4 rounded-xl border border-line space-y-2 text-sm">
                    <div class="font-semibold text-body">Tips Pengisian Cepat:</div>
                    <ul class="list-disc list-inside space-y-1 text-muted text-xs sm:text-sm">
                        <li><strong>Tombol Saran:</strong> Klik salah satu tombol saran (misalnya <em>"Kepala BPS"</em>,
                            <em>"Ketua Tim Kerja"</em>) untuk langsung menambahkannya.</li>
                        <li><strong>Tombol Enter:</strong> Saat mengetik nama pelaksana di kotak input, tekan tombol
                            <strong>Enter</strong> di keyboard untuk langsung menyimpannya.</li>
                        <li><strong>Urutkan:</strong> Gunakan tombol panah Naik atau Turun untuk memindahkan urutan
                            kolom dari kiri ke kanan.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 4. Membuat Flowchart (Arti Simbol & Percabangan) -->
        <div class="bg-surface rounded-2xl border border-line overflow-hidden shadow-sm transition-all">
            <button type="button" @click="active = (active === 4 ? null : 4)"
                :aria-expanded="(active === 4).toString()"
                class="w-full flex items-center justify-between p-5 sm:p-6 text-left cursor-pointer hover:bg-surface-2 focus:outline-none transition-colors">
                <div class="flex items-center gap-4">
                    <span
                        class="flex items-center justify-center w-9 h-9 rounded-xl bg-accent-muted text-accent-text font-bold text-base">
                        4
                    </span>
                    <div>
                        <h2 class="text-lg font-bold text-body">Membuat Flowchart (Arti Simbol & Cabang)</h2>
                        <p class="text-sm text-muted">Panduan arti lonjong, kotak, belah ketupat, dan alur Ya /
                            Tidak.</p>
                    </div>
                </div>
                <x-icon name="chevron-down" class="w-5 h-5 text-muted transition-transform duration-200 icon-fixed"
                    x-bind:class="active === 4 ? 'rotate-180 text-accent-text' : ''" />
            </button>

            <div x-show="active === 4" x-collapse
                class="px-6 pb-6 pt-2 border-t border-line text-body space-y-5">
                <p class="text-sm">
                    SOP BPS menggunakan 3 bentuk standar PermenPAN-RB No. 35 Tahun 2012:
                </p>

                <!-- Cards of shapes -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Lonjong -->
                    <div
                        class="p-4 rounded-xl border border-line bg-surface-2 flex flex-col items-center text-center">
                        <svg class="w-24 h-12 mb-2 text-accent-text" viewBox="0 0 100 50">
                            <rect x="5" y="10" width="90" height="30" rx="15" ry="15"
                                fill="var(--surface)" stroke="currentColor" stroke-width="2" />
                            <text x="50" y="30" text-anchor="middle" font-size="11" font-weight="bold"
                                fill="currentColor">Mulai / Selesai</text>
                        </svg>
                        <h3 class="font-bold text-body text-sm">Kapsul (Terminator)</h3>
                        <p class="text-xs text-muted mt-1">
                            Titik awal ("Mulai") dan titik akhir ("Selesai") dari keseluruhan alur prosedur.
                        </p>
                    </div>

                    <!-- Kotak -->
                    <div
                        class="p-4 rounded-xl border border-line bg-surface-2 flex flex-col items-center text-center">
                        <svg class="w-24 h-12 mb-2 text-accent-text" viewBox="0 0 100 50">
                            <rect x="5" y="10" width="90" height="30" fill="var(--surface)" stroke="currentColor"
                                stroke-width="2" />
                            <text x="50" y="30" text-anchor="middle" font-size="11" font-weight="bold"
                                fill="currentColor">Aktivitas</text>
                        </svg>
                        <h3 class="font-bold text-body text-sm">Kotak (Proses)</h3>
                        <p class="text-xs text-muted mt-1">
                            Langkah kerja operasional atau eksekusi tugas biasa (mengetik, memeriksa, mencetak,
                            mengirim).
                        </p>
                    </div>

                    <!-- Belah Ketupat -->
                    <div
                        class="p-4 rounded-xl border border-line bg-surface-2 flex flex-col items-center text-center">
                        <svg class="w-24 h-12 mb-2" viewBox="0 0 100 50">
                            <polygon points="50,5 95,25 50,45 5,25" fill="var(--warning-bg)" stroke="var(--orange)"
                                stroke-width="2" />
                            <text x="50" y="29" text-anchor="middle" font-size="10" font-weight="bold"
                                fill="var(--warning-text)">Keputusan</text>
                        </svg>
                        <h3 class="font-bold text-body text-sm">Belah Ketupat (Decision)</h3>
                        <p class="text-xs text-muted mt-1">
                            Titik pengambilan keputusan dengan 2 cabang: <strong>Ya</strong> (disetujui/lengkap) dan
                            <strong>Tidak</strong> (ditolak/perlu revisi).
                        </p>
                    </div>
                </div>

                <!-- Petunjuk Percabangan -->
                <div class="p-4 rounded-xl bg-warning-bg border border-warning-border text-warning-text text-sm space-y-2">
                    <div class="font-bold flex items-center gap-2">
                        <x-icon name="information-circle" class="w-5 h-5 text-warning-text" />
                        <span>Cara Mengatur Cabang Ya dan Tidak:</span>
                    </div>
                    <ul class="list-disc list-inside text-xs sm:text-sm space-y-1">
                        <li>Pilih bentuk <strong>Keputusan (Belah Ketupat)</strong> pada aktivitas terkait.</li>
                        <li>Tentukan <em>Langkah jika "Ya"</em> (biasanya langkah berikutnya jika disetujui).</li>
                        <li>Tentukan <em>Langkah jika "Tidak"</em> (misalnya kembali ke langkah 1 untuk perbaikan
                            berkas).</li>
                        <li>Garis panah dan label <strong>Ya / Tidak</strong> akan otomatis digambar oleh sistem secara
                            rapi tanpa bertabrakan.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 5. Menghubungkan Halaman (Konektor Huruf) -->
        <div id="konektor"
            class="scroll-mt-24 bg-surface rounded-2xl border border-line overflow-hidden shadow-sm transition-all">
            <button type="button" @click="active = (active === 5 ? null : 5)"
                :aria-expanded="(active === 5).toString()"
                class="w-full flex items-center justify-between p-5 sm:p-6 text-left cursor-pointer hover:bg-surface-2 focus:outline-none transition-colors">
                <div class="flex items-center gap-4">
                    <span
                        class="flex items-center justify-center w-9 h-9 rounded-xl bg-accent-muted text-accent-text font-bold text-base shrink-0">
                        5
                    </span>
                    <div>
                        <span class="inline-block text-xs font-semibold text-accent-text mb-0.5">Menghubungkan Halaman
                            (Konektor Huruf)</span>
                        <h2 class="text-lg font-bold text-body">Konektor: Lingkaran Huruf A, B, C</h2>
                        <p class="text-sm text-muted">Cara membaca garis yang berlanjut ke halaman lain.</p>
                    </div>
                </div>
                <x-icon name="chevron-down" class="w-5 h-5 text-muted transition-transform duration-200 shrink-0 icon-fixed"
                    x-bind:class="active === 5 ? 'rotate-180 text-accent-text' : ''" />
            </button>

            <div x-show="active === 5" x-collapse
                class="px-6 pb-6 pt-2 border-t border-line text-body space-y-5">
                <!-- 1. Paragraf Pembuka -->
                <p class="text-sm sm:text-base leading-relaxed text-body">
                    Bila alur SOP panjang dan pindah ke halaman berikutnya, sistem tidak menarik garis melewati batas
                    kertas. Sebagai gantinya muncul simbol segilima berhuruf (A, B, C, dst.). Ini disebut konektor.
                </p>

                <!-- 2. Diagram Pasangan Konektor -->
                <div class="p-4 sm:p-5 rounded-xl border border-line bg-surface-2 space-y-3">
                    <div class="max-w-xl mx-auto">
                        <x-help-diagram name="pasangan-konektor" />
                    </div>
                    <p class="text-xs sm:text-sm text-body text-center font-medium leading-relaxed">
                        Huruf yang sama berarti garisnya bersambung. Cari huruf A di halaman berikutnya, lalu lanjutkan
                        membaca dari situ.
                    </p>
                </div>

                <!-- 3. Tiga Kartu Kecil Berdampingan -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div
                        class="p-4 rounded-xl bg-surface-2 border border-line flex flex-col items-center text-center">
                        <div class="w-28 mb-2">
                            <x-help-diagram name="konektor-keluar" />
                        </div>
                        <h3 class="font-bold text-body text-sm sm:text-base">Keluar</h3>
                        <p class="text-xs sm:text-sm text-muted mt-1">Alur pergi ke halaman lain</p>
                    </div>

                    <div
                        class="p-4 rounded-xl bg-surface-2 border border-line flex flex-col items-center text-center">
                        <div class="w-28 mb-2">
                            <x-help-diagram name="konektor-masuk" />
                        </div>
                        <h3 class="font-bold text-body text-sm sm:text-base">Masuk</h3>
                        <p class="text-xs sm:text-sm text-muted mt-1">Alur datang dari halaman lain</p>
                    </div>

                    <div
                        class="p-4 rounded-xl bg-surface-2 border border-line flex flex-col items-center text-center">
                        <div class="w-28 mb-2">
                            <x-help-diagram name="konektor-pasangan" />
                        </div>
                        <h3 class="font-bold text-body text-sm sm:text-base">Huruf</h3>
                        <p class="text-xs sm:text-sm text-muted mt-1">Setiap huruf punya tepat satu pasangan: satu
                            keluar, satu masuk</p>
                    </div>
                </div>

                <!-- 4. Contoh Langsung (Kotak "Contoh") -->
                <div class="p-4 sm:p-5 rounded-xl border border-line bg-surface-2 space-y-3">
                    <div class="flex items-center gap-2 font-bold text-body text-sm sm:text-base">
                        <x-icon name="light-bulb" class="w-5 h-5 text-accent-text shrink-0" />
                        <span>Contoh</span>
                    </div>
                    <p class="text-xs sm:text-sm text-body leading-relaxed">
                        Keputusan di halaman 1: jika Ya lanjut ke halaman 2 lewat konektor A; jika Tidak kembali ke
                        langkah sebelumnya lewat konektor B.
                    </p>
                    <div class="max-w-md mx-auto">
                        <x-help-diagram name="contoh-keputusan-konektor" />
                    </div>
                </div>

                <!-- 5. Kotak Kuning "Yang perlu diingat" -->
                <div class="p-4 rounded-xl bg-warning-bg border border-warning-border text-warning-text text-sm space-y-2">
                    <div class="font-bold flex items-center gap-2">
                        <x-icon name="information-circle" class="w-5 h-5 text-warning-text shrink-0" />
                        <span>Yang perlu diingat</span>
                    </div>
                    <ul class="list-disc list-inside text-xs sm:text-sm space-y-1.5">
                        <li>Konektor muncul otomatis, Anda tidak perlu membuatnya.</li>
                        <li>Huruf diberikan otomatis dan bisa berubah bila urutan aktivitas diubah.</li>
                        <li>Konektor bisa berada sebaris dengan aktivitas atau di baris khusus di ujung halaman.</li>
                        <li>Konektor tidak mengubah nomor aktivitas.</li>
                        <li>Cetak dan PDF memuat konektor yang sama dengan pratinjau.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 6. Arti Garis dan Panah -->
        <div id="garis-panah"
            class="scroll-mt-24 bg-surface rounded-2xl border border-line overflow-hidden shadow-sm transition-all">
            <button type="button" @click="active = (active === 6 ? null : 6)"
                :aria-expanded="(active === 6).toString()"
                class="w-full flex items-center justify-between p-5 sm:p-6 text-left cursor-pointer hover:bg-surface-2 focus:outline-none transition-colors">
                <div class="flex items-center gap-4">
                    <span
                        class="flex items-center justify-center w-9 h-9 rounded-xl bg-accent-muted text-accent-text font-bold text-base shrink-0">
                        6
                    </span>
                    <div>
                        <span class="inline-block text-xs font-semibold text-accent-text mb-0.5">Arti Garis dan
                            Panah</span>
                        <h2 class="text-lg font-bold text-body">Garis dan Panah</h2>
                        <p class="text-sm text-muted">Cara membaca arah alur pada flowchart.</p>
                    </div>
                </div>
                <x-icon name="chevron-down" class="w-5 h-5 text-muted transition-transform duration-200 shrink-0 icon-fixed"
                    x-bind:class="active === 6 ? 'rotate-180 text-accent-text' : ''" />
            </button>

            <div x-show="active === 6" x-collapse
                class="px-6 pb-6 pt-2 border-t border-line text-body space-y-5">
                <!-- 1. Grid Kartu Kecil (2-3 Kolom di Layar Lebar, 1 Kolom di HP) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <!-- a) Garis lurus ke bawah -->
                    <div
                        class="p-4 rounded-xl border border-line bg-surface-2 flex flex-col items-center text-center">
                        <div class="w-36 mb-2">
                            <x-help-diagram name="garis-lurus-bawah" />
                        </div>
                        <h3 class="font-bold text-body text-sm sm:text-base">Garis lurus ke bawah</h3>
                        <p class="text-xs sm:text-sm text-muted mt-1">
                            Lanjut ke langkah berikutnya pada pelaksana yang sama.
                        </p>
                    </div>

                    <!-- b) Garis siku ke samping lalu turun -->
                    <div
                        class="p-4 rounded-xl border border-line bg-surface-2 flex flex-col items-center text-center">
                        <div class="w-36 mb-2">
                            <x-help-diagram name="garis-siku-turun" />
                        </div>
                        <h3 class="font-bold text-body text-sm sm:text-base">Garis siku ke samping lalu turun</h3>
                        <p class="text-xs sm:text-sm text-muted mt-1">
                            Langkah berikutnya dilakukan pelaksana lain (kolom lain).
                        </p>
                    </div>

                    <!-- c) Panah menuju ke atas -->
                    <div
                        class="p-4 rounded-xl border border-line bg-surface-2 flex flex-col items-center text-center">
                        <div class="w-36 mb-2">
                            <x-help-diagram name="panah-naik-atas" />
                        </div>
                        <h3 class="font-bold text-body text-sm sm:text-base">Panah menuju ke atas</h3>
                        <p class="text-xs sm:text-sm text-muted mt-1">
                            Alur kembali ke langkah sebelumnya, misalnya untuk perbaikan.
                        </p>
                    </div>

                    <!-- d) Label Ya -->
                    <div
                        class="p-4 rounded-xl border border-line bg-surface-2 flex flex-col items-center text-center">
                        <div class="w-36 mb-2">
                            <x-help-diagram name="label-ya" />
                        </div>
                        <h3 class="font-bold text-body text-sm sm:text-base">Label Ya</h3>
                        <p class="text-xs sm:text-sm text-muted mt-1">
                            Keputusan terpenuhi. Alur berlanjut sesuai jalur Ya.
                        </p>
                    </div>

                    <!-- e) Label Tidak -->
                    <div
                        class="p-4 rounded-xl border border-line bg-surface-2 flex flex-col items-center text-center">
                        <div class="w-36 mb-2">
                            <x-help-diagram name="label-tidak" />
                        </div>
                        <h3 class="font-bold text-body text-sm sm:text-base">Label Tidak</h3>
                        <p class="text-xs sm:text-sm text-muted mt-1">
                            Keputusan tidak terpenuhi. Biasanya kembali untuk diperbaiki.
                        </p>
                    </div>

                    <!-- f) Garis bersilangan -->
                    <div
                        class="p-4 rounded-xl border border-line bg-surface-2 flex flex-col items-center text-center">
                        <div class="w-36 mb-2">
                            <x-help-diagram name="garis-bersilangan" />
                        </div>
                        <h3 class="font-bold text-body text-sm sm:text-base">Garis bersilangan</h3>
                        <p class="text-xs sm:text-sm text-muted mt-1">
                            Dua alur yang kebetulan bersilangan tidak saling berhubungan. Ikuti garis dari panah awal
                            sampai ujung panah.
                        </p>
                    </div>

                    <!-- g) Ujung panah (segitiga hitam) -->
                    <div
                        class="p-4 rounded-xl border border-line bg-surface-2 flex flex-col items-center text-center">
                        <div class="w-36 mb-2">
                            <x-help-diagram name="ujung-panah" />
                        </div>
                        <h3 class="font-bold text-body text-sm sm:text-base">Ujung panah (segitiga hitam)</h3>
                        <p class="text-xs sm:text-sm text-muted mt-1">
                            Menunjukkan arah. Alur selalu berjalan menuju ujung panah.
                        </p>
                    </div>

                    <!-- h) Garis menuju segilima berhuruf -->
                    <div
                        class="p-4 rounded-xl border border-line bg-surface-2 flex flex-col items-center text-center">
                        <div class="w-36 mb-2">
                            <x-help-diagram name="garis-ke-segilima" />
                        </div>
                        <h3 class="font-bold text-body text-sm sm:text-base">Garis menuju segilima berhuruf</h3>
                        <p class="text-xs sm:text-sm text-muted mt-1">
                            Alur berlanjut ke halaman lain (lihat bagian Konektor).
                        </p>
                    </div>
                </div>

                <!-- 2. Satu Contoh Baca Alur Lengkap (4 Baris x 3 Kolom + Daftar Bernomor) -->
                <div class="p-4 sm:p-5 rounded-xl border border-line bg-surface-2 space-y-4">
                    <h3 class="font-bold text-body text-sm sm:text-base">Contoh Membaca Alur Lengkap</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-center">
                        <div class="max-w-sm mx-auto w-full">
                            <x-help-diagram name="contoh-baca-alur" />
                        </div>
                        <ol class="space-y-2.5 text-xs sm:text-sm text-body leading-relaxed">
                            <li class="flex items-start gap-2.5">
                                <span
                                    class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-orange text-on-accent font-bold text-xs shrink-0">1</span>
                                <span><strong>1.</strong> Mulai di kolom pertama.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span
                                    class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-orange text-on-accent font-bold text-xs shrink-0">2</span>
                                <span><strong>2.</strong> Garis ke samping menuju pelaksana kedua.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span
                                    class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-orange text-on-accent font-bold text-xs shrink-0">3</span>
                                <span><strong>3.</strong> Di belah ketupat, jika Ya lanjut ke bawah.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span
                                    class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-orange text-on-accent font-bold text-xs shrink-0">4</span>
                                <span><strong>4.</strong> Jika Tidak, garis naik kembali ke langkah sebelumnya.</span>
                            </li>
                        </ol>
                    </div>
                </div>

                <!-- 3. Kotak Kuning "Tips membaca" -->
                <div class="p-4 rounded-xl bg-warning-bg border border-warning-border text-warning-text text-sm space-y-2">
                    <div class="font-bold flex items-center gap-2">
                        <x-icon name="information-circle" class="w-5 h-5 text-warning-text shrink-0" />
                        <span>Tips membaca</span>
                    </div>
                    <ul class="list-disc list-inside text-xs sm:text-sm space-y-1.5">
                        <li>Mulai dari bentuk lonjong 'Mulai', ikuti panah satu per satu.</li>
                        <li>Kolom menunjukkan siapa pelaksananya (lihat judul kolom di atas tabel).</li>
                        <li>Kolom Mutu Baku di kanan menjelaskan masukan, waktu, hasil, dan keterangan tiap langkah.
                        </li>
                        <li>Jika bingung, gunakan Pratinjau di langkah 4 untuk melihat hasil akhir.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 7. Cetak dan Unduh PDF -->
        <div class="bg-surface rounded-2xl border border-line overflow-hidden shadow-sm transition-all">
            <button type="button" @click="active = (active === 7 ? null : 7)"
                :aria-expanded="(active === 7).toString()"
                class="w-full flex items-center justify-between p-5 sm:p-6 text-left cursor-pointer hover:bg-surface-2 focus:outline-none transition-colors">
                <div class="flex items-center gap-4">
                    <span
                        class="flex items-center justify-center w-9 h-9 rounded-xl bg-accent-muted text-accent-text font-bold text-base">
                        7
                    </span>
                    <div>
                        <h2 class="text-lg font-bold text-body">Cetak dan Unduh PDF Dokumen</h2>
                        <p class="text-sm text-muted">Mencetak langsung ke printer atau mengunduh berkas PDF siap
                            edar.</p>
                    </div>
                </div>
                <x-icon name="chevron-down" class="w-5 h-5 text-muted transition-transform duration-200 icon-fixed"
                    x-bind:class="active === 7 ? 'rotate-180 text-accent-text' : ''" />
            </button>

            <div x-show="active === 7" x-collapse
                class="px-6 pb-6 pt-2 border-t border-line text-body space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div class="p-4 rounded-xl bg-surface-2 border border-line space-y-2">
                        <div class="flex items-center gap-2 font-bold text-body">
                            <x-icon name="printer" class="w-5 h-5 text-accent-text" />
                            <span>Mencetak Langsung (Browser Print)</span>
                        </div>
                        <p class="text-xs text-muted">
                            Buka halaman pratinjau SOP, lalu klik tombol <strong>"Cetak Dokumen"</strong>. Kotak dialog
                            cetak peramban akan terbuka. Pastikan ukuran kertas diset <strong>A4 Landscape</strong> dan
                            centang opsi <em>"Background graphics"</em>.
                        </p>
                    </div>
                    <div class="p-4 rounded-xl bg-surface-2 border border-line space-y-2">
                        <div class="flex items-center gap-2 font-bold text-body">
                            <x-icon name="arrow-down-tray" class="w-5 h-5 text-success-text" />
                            <span>Unduh PDF Resmi</span>
                        </div>
                        <p class="text-xs text-muted">
                            Klik tombol <strong>"Unduh PDF"</strong>. Sistem akan mengonversi lembar cover dan flowchart
                            secara presisi pixel-perfect ke format PDF berstandar A4 yang siap ditandatangani dan
                            diarsipkan.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 8. Merevisi SOP -->
        <div class="bg-surface rounded-2xl border border-line overflow-hidden shadow-sm transition-all">
            <button type="button" @click="active = (active === 8 ? null : 8)"
                :aria-expanded="(active === 8).toString()"
                class="w-full flex items-center justify-between p-5 sm:p-6 text-left cursor-pointer hover:bg-surface-2 focus:outline-none transition-colors">
                <div class="flex items-center gap-4">
                    <span
                        class="flex items-center justify-center w-9 h-9 rounded-xl bg-accent-muted text-accent-text font-bold text-base">
                        8
                    </span>
                    <div>
                        <h2 class="text-lg font-bold text-body">Merevisi & Melihat Riwayat SOP</h2>
                        <p class="text-sm text-muted">Mencatat riwayat revisi resmi tanpa merusak rekaman versi
                            lama.</p>
                    </div>
                </div>
                <x-icon name="chevron-down" class="w-5 h-5 text-muted transition-transform duration-200 icon-fixed"
                    x-bind:class="active === 8 ? 'rotate-180 text-accent-text' : ''" />
            </button>

            <div x-show="active === 8" x-collapse
                class="px-6 pb-6 pt-2 border-t border-line text-body space-y-3 text-sm">
                <p>
                    Saat SOP berstatus <strong>Final</strong> perlu disesuaikan (misal ada perubahan alur atau pejabat),
                    Anda cukup mengklik tombol <strong>"Revisi SOP"</strong>.
                </p>
                <div class="bg-surface-2 border border-line rounded-xl p-4 text-xs sm:text-sm text-body space-y-2">
                    <p><strong>Apa yang terjadi saat revisi dibuat?</strong></p>
                    <ul class="list-disc list-inside space-y-1 text-muted">
                        <li>Versi SOP otomatis bertambah (mis. dari Versi 1 menjadi Versi 2).</li>
                        <li>Sistem menyimpan <em>snapshot</em> lengkap versi sebelumnya di menu <strong>Riwayat
                                Revisi</strong>.</li>
                        <li>Isi dokumen versi lama tetap dapat dilihat dan diunduh kembali kapan saja untuk keperluan
                            audit.</li>
                    </ul>
                </div>
            </div>
        </div>

    </div>

    <!-- Quick Help Footer -->
    <div
        class="p-5 rounded-2xl bg-surface border border-line flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-accent-muted text-accent-text flex items-center justify-center shrink-0">
                <x-icon name="information-circle" class="w-6 h-6" />
            </div>
            <div>
                <p class="text-sm font-semibold text-body">Butuh bantuan saat mengisi formulir?</p>
                <p class="text-xs text-muted">Gunakan tombol "Bantuan Langkah Ini" di pojok kanan atas formulir
                    penyusunan SOP.</p>
            </div>
        </div>
        <a href="{{ route('sop.create') }}"
            class="btn-primary min-h-[44px]">
            <x-icon name="plus" class="w-4 h-4" />
            <span>Buat SOP Baru Sekarang</span>
        </a>
    </div>
</div>
