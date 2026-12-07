@props(['name', 'class' => 'w-full max-w-full h-auto'])

@switch($name)
    {{-- =========================================================================
         BAGIAN A: DIAGRAM PASANGAN KONEKTOR (HALAMAN 1 & HALAMAN 2)
    ========================================================================== --}}
    @case('pasangan-konektor')
        <svg viewBox="0 0 520 190"
             role="img"
             aria-label="Diagram pasangan konektor huruf A yang menghubungkan Halaman 1 dan Halaman 2"
             class="{{ $class }} text-body"
             style="max-width: 100%; height: auto;">
            <title>Pasangan Konektor Huruf A Antar Halaman</title>

            {{-- Mini Tabel Kiri: Halaman 1 --}}
            <g transform="translate(10, 10)">
                <rect x="0" y="0" width="185" height="168" rx="8" fill="var(--surface)" stroke="var(--border-strong)" stroke-width="1.5" />
                <rect x="0" y="0" width="185" height="26" rx="8" fill="var(--surface-2)" />
                <line x1="0" y1="26" x2="185" y2="26" stroke="var(--border-strong)" stroke-width="1.5" />
                <text x="92.5" y="17" text-anchor="middle" font-family="Arial, sans-serif" font-size="11" font-weight="bold" fill="currentColor">Halaman 1 (Akhir)</text>

                {{-- Garis kisi tabel --}}
                <line x1="45" y1="26" x2="45" y2="168" stroke="var(--border)" stroke-width="1" />
                <line x1="135" y1="26" x2="135" y2="168" stroke="var(--border)" stroke-width="1" />
                <line x1="0" y1="98" x2="185" y2="98" stroke="var(--border)" stroke-width="1" />

                {{-- Kotak Proses --}}
                <rect x="58" y="44" width="64" height="32" rx="3" fill="var(--accent-muted)" stroke="var(--accent-text)" stroke-width="2" />
                <text x="90" y="64" text-anchor="middle" font-family="Arial, sans-serif" font-size="10.5" font-weight="bold" fill="var(--accent-text)">Proses</text>

                {{-- Garis turun menuju konektor A --}}
                <line x1="90" y1="76" x2="90" y2="110" stroke="var(--accent-text)" stroke-width="2" />
                <polygon points="90,115 85.5,108 94.5,108" fill="var(--accent-text)" />

                {{-- Simbol Segilima Konektor A (Keluar) --}}
                <polygon points="74,116 106,116 106,136 90,148 74,136" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />
                <text x="90" y="135" text-anchor="middle" font-family="Arial, sans-serif" font-size="12" font-weight="bold" fill="var(--accent-text)">A</text>
            </g>

            {{-- Panah Tengah Penekanan Oranye: "huruf sama = bersambung" --}}
            <g transform="translate(203, 62)">
                <rect x="4" y="0" width="106" height="44" rx="8" fill="var(--warning-bg)" stroke="var(--orange)" stroke-width="1.5" />
                <text x="57" y="17" text-anchor="middle" font-family="Arial, sans-serif" font-size="10" font-weight="bold" fill="var(--warning-text)">huruf sama =</text>
                <text x="57" y="30" text-anchor="middle" font-family="Arial, sans-serif" font-size="10" font-weight="bold" fill="var(--warning-text)">bersambung</text>
                <line x1="12" y1="54" x2="96" y2="54" stroke="var(--orange)" stroke-width="2.5" />
                <polygon points="104,54 94,48.5 94,59.5" fill="var(--orange)" />
            </g>

            {{-- Mini Tabel Kanan: Halaman 2 --}}
            <g transform="translate(325, 10)">
                <rect x="0" y="0" width="185" height="168" rx="8" fill="var(--surface)" stroke="var(--border-strong)" stroke-width="1.5" />
                <rect x="0" y="0" width="185" height="26" rx="8" fill="var(--surface-2)" />
                <line x1="0" y1="26" x2="185" y2="26" stroke="var(--border-strong)" stroke-width="1.5" />
                <text x="92.5" y="17" text-anchor="middle" font-family="Arial, sans-serif" font-size="11" font-weight="bold" fill="currentColor">Halaman 2 (Awal)</text>

                {{-- Garis kisi tabel --}}
                <line x1="45" y1="26" x2="45" y2="168" stroke="var(--border)" stroke-width="1" />
                <line x1="135" y1="26" x2="135" y2="168" stroke="var(--border)" stroke-width="1" />
                <line x1="0" y1="88" x2="185" y2="88" stroke="var(--border)" stroke-width="1" />

                {{-- Simbol Segilima Konektor A (Masuk) --}}
                <polygon points="74,38 106,38 106,58 90,70 74,58" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />
                <text x="90" y="57" text-anchor="middle" font-family="Arial, sans-serif" font-size="12" font-weight="bold" fill="var(--accent-text)">A</text>

                {{-- Garis turun dari konektor A menuju Kotak Proses --}}
                <line x1="90" y1="70" x2="90" y2="105" stroke="var(--accent-text)" stroke-width="2" />
                <polygon points="90,111 85.5,104 94.5,104" fill="var(--accent-text)" />

                {{-- Kotak Proses Lanjutan --}}
                <rect x="58" y="112" width="64" height="32" rx="3" fill="var(--accent-muted)" stroke="var(--accent-text)" stroke-width="2" />
                <text x="90" y="132" text-anchor="middle" font-family="Arial, sans-serif" font-size="10.5" font-weight="bold" fill="var(--accent-text)">Proses</text>
            </g>
        </svg>
    @break

    {{-- =========================================================================
         BAGIAN A: 3 KARTU KECIL (KELUAR, MASUK, PASANGAN HURUF)
    ========================================================================== --}}
    @case('konektor-keluar')
        <svg viewBox="0 0 120 76"
             role="img"
             aria-label="Simbol konektor keluar di dasar halaman"
             class="{{ $class }} text-body"
             style="max-width: 100%; height: auto;">
            <title>Konektor Keluar</title>
            <line x1="15" y1="68" x2="105" y2="68" stroke="var(--border-strong)" stroke-width="1.5" stroke-dasharray="4,3" />
            <line x1="60" y1="6" x2="60" y2="24" stroke="var(--accent-text)" stroke-width="2" />
            <polygon points="60,29 56,22 64,22" fill="var(--accent-text)" />
            <polygon points="44,30 76,30 76,50 60,62 44,50" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />
            <text x="60" y="49" text-anchor="middle" font-family="Arial, sans-serif" font-size="12" font-weight="bold" fill="var(--accent-text)">A</text>
        </svg>
    @break

    @case('konektor-masuk')
        <svg viewBox="0 0 120 76"
             role="img"
             aria-label="Simbol konektor masuk di awal halaman"
             class="{{ $class }} text-body"
             style="max-width: 100%; height: auto;">
            <title>Konektor Masuk</title>
            <line x1="15" y1="8" x2="105" y2="8" stroke="var(--border-strong)" stroke-width="1.5" stroke-dasharray="4,3" />
            <polygon points="44,14 76,14 76,34 60,46 44,34" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />
            <text x="60" y="33" text-anchor="middle" font-family="Arial, sans-serif" font-size="12" font-weight="bold" fill="var(--accent-text)">A</text>
            <line x1="60" y1="46" x2="60" y2="64" stroke="var(--accent-text)" stroke-width="2" />
            <polygon points="60,70 56,63 64,63" fill="var(--accent-text)" />
        </svg>
    @break

    @case('konektor-pasangan')
        <svg viewBox="0 0 120 76"
             role="img"
             aria-label="Sepasang konektor berhuruf sama A untuk keluar dan masuk"
             class="{{ $class }} text-body"
             style="max-width: 100%; height: auto;">
            <title>Pasangan Huruf Konektor</title>
            <polygon points="16,22 44,22 44,40 30,52 16,40" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />
            <text x="30" y="39" text-anchor="middle" font-family="Arial, sans-serif" font-size="11" font-weight="bold" fill="var(--accent-text)">A</text>

            <line x1="48" y1="36" x2="68" y2="36" stroke="var(--orange)" stroke-width="2" />
            <polygon points="73,36 66,32 66,40" fill="var(--orange)" />

            <polygon points="76,22 104,22 104,40 90,52 76,40" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />
            <text x="90" y="39" text-anchor="middle" font-family="Arial, sans-serif" font-size="11" font-weight="bold" fill="var(--accent-text)">A</text>
        </svg>
    @break

    {{-- =========================================================================
         BAGIAN A: CONTOH KEPUTUSAN BERCABANG DUA MENUJU KONEKTOR A & B
    ========================================================================== --}}
    @case('contoh-keputusan-konektor')
        <svg viewBox="0 0 380 140"
             role="img"
             aria-label="Diagram contoh keputusan bercabang dua: Ya menuju konektor A, Tidak menuju konektor B"
             class="{{ $class }} text-body"
             style="max-width: 100%; height: auto;">
            <title>Contoh Keputusan Menuju Konektor A dan B</title>

            {{-- Garis kisi tabel --}}
            <rect x="8" y="8" width="364" height="124" rx="8" fill="var(--surface)" stroke="var(--border-strong)" stroke-width="1.5" />
            <line x1="125" y1="8" x2="125" y2="132" stroke="var(--border)" stroke-width="1" />
            <line x1="255" y1="8" x2="255" y2="132" stroke="var(--border)" stroke-width="1" />

            {{-- Belah Ketupat Keputusan di tengah --}}
            <polygon points="190,22 238,52 190,82 142,52" fill="var(--accent-muted)" stroke="var(--accent-text)" stroke-width="2" />
            <text x="190" y="55" text-anchor="middle" font-family="Arial, sans-serif" font-size="10" font-weight="bold" fill="var(--accent-text)">Keputusan</text>

            {{-- Cabang Ya turun ke Konektor A --}}
            <line x1="190" y1="82" x2="190" y2="96" stroke="var(--accent-text)" stroke-width="2" />
            <polygon points="190,101 186,94 194,94" fill="var(--accent-text)" />
            <text x="198" y="94" font-family="Arial, sans-serif" font-size="10" font-weight="bold" fill="var(--accent-text)">Ya</text>

            <polygon points="175,102 205,102 205,118 190,128 175,118" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />
            <text x="190" y="117" text-anchor="middle" font-family="Arial, sans-serif" font-size="11" font-weight="bold" fill="var(--accent-text)">A</text>

            {{-- Cabang Tidak ke kiri menuju Konektor B (sebaris) --}}
            <line x1="142" y1="52" x2="90" y2="52" stroke="var(--accent-text)" stroke-width="2" />
            <polygon points="84,52 91,48 91,56" fill="var(--accent-text)" />
            <text x="115" y="45" text-anchor="middle" font-family="Arial, sans-serif" font-size="10" font-weight="bold" fill="var(--orange)">Tidak</text>

            <polygon points="52,37 82,37 82,55 67,67 52,55" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />
            <text x="67" y="54" text-anchor="middle" font-family="Arial, sans-serif" font-size="11" font-weight="bold" fill="var(--accent-text)">B</text>
        </svg>
    @break

    {{-- =========================================================================
         BAGIAN B: 8 DIAGRAM KECIL ARTI GARIS DAN PANAH
    ========================================================================== --}}
    @case('garis-lurus-bawah')
        <svg viewBox="0 0 160 100"
             role="img"
             aria-label="Diagram garis lurus ke bawah pada kolom pelaksana yang sama"
             class="{{ $class }} text-body"
             style="max-width: 100%; height: auto;">
            <title>Garis Lurus ke Bawah</title>
            <line x1="35" y1="5" x2="35" y2="95" stroke="var(--border)" stroke-width="1" />
            <line x1="125" y1="5" x2="125" y2="95" stroke="var(--border)" stroke-width="1" />
            <line x1="15" y1="50" x2="145" y2="50" stroke="var(--border)" stroke-width="1" />

            <rect x="50" y="12" width="60" height="24" rx="3" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />
            <line x1="80" y1="36" x2="80" y2="58" stroke="var(--accent-text)" stroke-width="2" />
            <polygon points="80,64 75.5,57 84.5,57" fill="var(--accent-text)" />
            <rect x="50" y="65" width="60" height="24" rx="3" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />
        </svg>
    @break

    @case('garis-siku-turun')
        <svg viewBox="0 0 160 100"
             role="img"
             aria-label="Diagram garis siku ke samping lalu turun menuju kolom pelaksana lain"
             class="{{ $class }} text-body"
             style="max-width: 100%; height: auto;">
            <title>Garis Siku ke Samping Lalu Turun</title>
            <line x1="80" y1="5" x2="80" y2="95" stroke="var(--border)" stroke-width="1" />
            <line x1="10" y1="50" x2="150" y2="50" stroke="var(--border)" stroke-width="1" />

            <rect x="18" y="14" width="50" height="22" rx="3" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />
            <polyline points="68,25 115,25 115,58" fill="none" stroke="var(--accent-text)" stroke-width="2" />
            <polygon points="115,64 110.5,57 119.5,57" fill="var(--accent-text)" />
            <rect x="90" y="65" width="50" height="22" rx="3" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />
        </svg>
    @break

    @case('panah-naik-atas')
        <svg viewBox="0 0 160 100"
             role="img"
             aria-label="Diagram panah menuju ke atas kembali ke langkah sebelumnya"
             class="{{ $class }} text-body"
             style="max-width: 100%; height: auto;">
            <title>Panah Menuju ke Atas</title>
            <line x1="80" y1="5" x2="80" y2="95" stroke="var(--border)" stroke-width="1" />
            <line x1="10" y1="50" x2="150" y2="50" stroke="var(--border)" stroke-width="1" />

            <rect x="90" y="14" width="50" height="22" rx="3" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />
            <polygon points="43,58 68,74 43,90 18,74" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />

            {{-- Rute L balik naik ke port bawah kotak atas --}}
            <polyline points="68,74 115,74 115,42" fill="none" stroke="var(--orange)" stroke-width="2.2" />
            <polygon points="115,36 110.5,43 119.5,43" fill="var(--orange)" />
        </svg>
    @break

    @case('label-ya')
        <svg viewBox="0 0 160 100"
             role="img"
             aria-label="Diagram belah ketupat dengan cabang berlabel Ya"
             class="{{ $class }} text-body"
             style="max-width: 100%; height: auto;">
            <title>Label Ya pada Keputusan</title>
            <polygon points="80,10 118,32 80,54 42,32" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />
            <line x1="80" y1="54" x2="80" y2="76" stroke="var(--accent-text)" stroke-width="2" />
            <polygon points="80,82 75.5,75 84.5,75" fill="var(--accent-text)" />
            <rect x="85" y="56" width="26" height="16" rx="3" fill="var(--warning-bg)" stroke="var(--orange)" stroke-width="1" />
            <text x="98" y="68" text-anchor="middle" font-family="Arial, sans-serif" font-size="11" font-weight="bold" fill="var(--warning-text)">Ya</text>
        </svg>
    @break

    @case('label-tidak')
        <svg viewBox="0 0 160 100"
             role="img"
             aria-label="Diagram belah ketupat dengan cabang berlabel Tidak menuju langkah perbaikan"
             class="{{ $class }} text-body"
             style="max-width: 100%; height: auto;">
            <title>Label Tidak pada Keputusan</title>
            <polygon points="62,42 98,64 62,86 26,64" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />
            <polyline points="98,64 132,64 132,24" fill="none" stroke="var(--accent-text)" stroke-width="2" />
            <polygon points="132,18 127.5,25 136.5,25" fill="var(--accent-text)" />
            <rect x="96" y="43" width="34" height="16" rx="3" fill="var(--warning-bg)" stroke="var(--orange)" stroke-width="1" />
            <text x="113" y="55" text-anchor="middle" font-family="Arial, sans-serif" font-size="10.5" font-weight="bold" fill="var(--warning-text)">Tidak</text>
        </svg>
    @break

    @case('garis-bersilangan')
        <svg viewBox="0 0 160 100"
             role="img"
             aria-label="Diagram dua garis yang bersilangan tegak lurus tanpa saling berhubungan"
             class="{{ $class }} text-body"
             style="max-width: 100%; height: auto;">
            <title>Garis Bersilangan Tidak Berhubungan</title>
            {{-- Garis vertikal lurus --}}
            <line x1="80" y1="12" x2="80" y2="82" stroke="var(--accent-text)" stroke-width="2" />
            <polygon points="80,88 75.5,81 84.5,81" fill="var(--accent-text)" />

            {{-- Garis horizontal melintas --}}
            <line x1="20" y1="48" x2="134" y2="48" stroke="var(--accent-text)" stroke-width="2" />
            <polygon points="140,48 133,43.5 133,52.5" fill="var(--accent-text)" />

            {{-- Lingkaran penekanan di titik silang --}}
            <circle cx="80" cy="48" r="9" fill="none" stroke="var(--orange)" stroke-width="1.8" stroke-dasharray="3,2" />
        </svg>
    @break

    @case('ujung-panah')
        <svg viewBox="0 0 160 100"
             role="img"
             aria-label="Diagram ujung panah segitiga yang menempel pada tepi bentuk tujuan"
             class="{{ $class }} text-body"
             style="max-width: 100%; height: auto;">
            <title>Ujung Panah Menunjukkan Arah</title>
            <line x1="80" y1="12" x2="80" y2="48" stroke="var(--accent-text)" stroke-width="2.2" />
            <polygon points="80,58 73,47 87,47" fill="var(--accent-text)" />
            <circle cx="80" cy="52" r="12" fill="none" stroke="var(--orange)" stroke-width="1.8" />
            <rect x="45" y="58" width="70" height="28" rx="3" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />
            <text x="80" y="76" text-anchor="middle" font-family="Arial, sans-serif" font-size="10.5" font-weight="bold" fill="var(--accent-text)">Tujuan</text>
        </svg>
    @break

    @case('garis-ke-segilima')
        <svg viewBox="0 0 160 100"
             role="img"
             aria-label="Diagram garis menuju simbol segilima berhuruf A"
             class="{{ $class }} text-body"
             style="max-width: 100%; height: auto;">
            <title>Garis Menuju Segilima Berhuruf</title>
            <rect x="50" y="10" width="60" height="24" rx="3" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />
            <line x1="80" y1="34" x2="80" y2="54" stroke="var(--accent-text)" stroke-width="2" />
            <polygon points="80,60 75.5,53 84.5,53" fill="var(--accent-text)" />
            <polygon points="64,61 96,61 96,79 80,91 64,79" fill="var(--surface)" stroke="var(--accent-text)" stroke-width="2" />
            <text x="80" y="78" text-anchor="middle" font-family="Arial, sans-serif" font-size="11.5" font-weight="bold" fill="var(--accent-text)">A</text>
        </svg>
    @break

    {{-- =========================================================================
         BAGIAN B: CONTOH BACA ALUR LENGKAP (4 BARIS x 3 KOLOM + ANGKA 1, 2, 3, 4)
    ========================================================================== --}}
    @case('contoh-baca-alur')
        <svg viewBox="0 0 360 250"
             role="img"
             aria-label="Diagram contoh membaca alur lengkap 4 baris dan 3 kolom pelaksana dengan penanda langkah 1 sampai 4"
             class="{{ $class }} text-body"
             style="max-width: 100%; height: auto;">
            <title>Contoh Membaca Alur Flowchart 4 Langkah</title>

            {{-- Kerangka Tabel 3 Kolom x 4 Baris --}}
            <rect x="10" y="10" width="340" height="230" rx="8" fill="var(--surface)" stroke="var(--border-strong)" stroke-width="1.5" />
            <rect x="10" y="10" width="340" height="26" rx="8" fill="var(--surface-2)" />
            <line x1="10" y1="36" x2="350" y2="36" stroke="var(--border-strong)" stroke-width="1.5" />

            {{-- Garis Kolom --}}
            <line x1="123" y1="10" x2="123" y2="240" stroke="var(--border)" stroke-width="1" />
            <line x1="236" y1="10" x2="236" y2="240" stroke="var(--border)" stroke-width="1" />

            {{-- Header Kolom --}}
            <text x="66.5" y="27" text-anchor="middle" font-family="Arial, sans-serif" font-size="10.5" font-weight="bold" fill="currentColor">Pelaksana 1</text>
            <text x="179.5" y="27" text-anchor="middle" font-family="Arial, sans-serif" font-size="10.5" font-weight="bold" fill="currentColor">Pelaksana 2</text>
            <text x="293" y="27" text-anchor="middle" font-family="Arial, sans-serif" font-size="10.5" font-weight="bold" fill="currentColor">Pelaksana 3</text>

            {{-- Garis Baris --}}
            <line x1="10" y1="87" x2="350" y2="87" stroke="var(--border)" stroke-width="1" />
            <line x1="10" y1="138" x2="350" y2="138" stroke="var(--border)" stroke-width="1" />
            <line x1="10" y1="189" x2="350" y2="189" stroke="var(--border)" stroke-width="1" />

            {{-- Baris 1, Kolom 1: Mulai --}}
            <rect x="34" y="49" width="65" height="24" rx="12" ry="12" fill="var(--accent-muted)" stroke="var(--accent-text)" stroke-width="2" />
            <text x="66.5" y="65" text-anchor="middle" font-family="Arial, sans-serif" font-size="10.5" font-weight="bold" fill="var(--accent-text)">Mulai</text>

            {{-- Jalur Mulai (B1,K1) -> Proses (B2,K2) --}}
            <polyline points="99,61 179.5,61 179.5,95" fill="none" stroke="var(--accent-text)" stroke-width="2" />
            <polygon points="179.5,101 175,94 184,94" fill="var(--accent-text)" />

            {{-- Baris 2, Kolom 2: Proses --}}
            <rect x="147" y="102" width="65" height="24" rx="3" fill="var(--accent-muted)" stroke="var(--accent-text)" stroke-width="2" />
            <text x="179.5" y="118" text-anchor="middle" font-family="Arial, sans-serif" font-size="10.5" font-weight="bold" fill="var(--accent-text)">Proses</text>

            {{-- Jalur Proses (B2,K2) -> Keputusan (B3,K2) --}}
            <line x1="179.5" y1="126" x2="179.5" y2="142" stroke="var(--accent-text)" stroke-width="2" />
            <polygon points="179.5,147 175,140 184,140" fill="var(--accent-text)" />

            {{-- Baris 3, Kolom 2: Keputusan --}}
            <polygon points="179.5,148 216,164 179.5,180 143,164" fill="var(--accent-muted)" stroke="var(--accent-text)" stroke-width="2" />
            <text x="179.5" y="167" text-anchor="middle" font-family="Arial, sans-serif" font-size="9.5" font-weight="bold" fill="var(--accent-text)">Keputusan</text>

            {{-- Jalur Ya: Keputusan (B3,K2) -> Selesai (B4,K2) --}}
            <line x1="179.5" y1="180" x2="179.5" y2="197" stroke="var(--accent-text)" stroke-width="2" />
            <polygon points="179.5,202 175,195 184,195" fill="var(--accent-text)" />
            <text x="186" y="193" font-family="Arial, sans-serif" font-size="9.5" font-weight="bold" fill="var(--accent-text)">Ya</text>

            {{-- Jalur Tidak: Keputusan (B3,K2) balik naik ke Proses (B2,K2) --}}
            <polyline points="216,164 256,164 256,114 218,114" fill="none" stroke="var(--accent-text)" stroke-width="2" />
            <polygon points="212,114 219,110 219,118" fill="var(--accent-text)" />
            <text x="236" y="158" text-anchor="middle" font-family="Arial, sans-serif" font-size="9.5" font-weight="bold" fill="var(--accent-text)">Tidak</text>

            {{-- Baris 4, Kolom 2: Selesai --}}
            <rect x="147" y="203" width="65" height="24" rx="12" ry="12" fill="var(--accent-muted)" stroke="var(--accent-text)" stroke-width="2" />
            <text x="179.5" y="219" text-anchor="middle" font-family="Arial, sans-serif" font-size="10.5" font-weight="bold" fill="var(--accent-text)">Selesai</text>

            {{-- Penanda Angka 1, 2, 3, 4 --}}
            <g>
                <circle cx="26" cy="50" r="9" fill="var(--orange)" />
                <text x="26" y="54" text-anchor="middle" font-family="Arial, sans-serif" font-size="10.5" font-weight="bold" fill="var(--on-accent)">1</text>
            </g>
            <g>
                <circle cx="140" cy="52" r="9" fill="var(--orange)" />
                <text x="140" y="56" text-anchor="middle" font-family="Arial, sans-serif" font-size="10.5" font-weight="bold" fill="var(--on-accent)">2</text>
            </g>
            <g>
                <circle cx="163" cy="192" r="9" fill="var(--orange)" />
                <text x="163" y="196" text-anchor="middle" font-family="Arial, sans-serif" font-size="10.5" font-weight="bold" fill="var(--on-accent)">3</text>
            </g>
            <g>
                <circle cx="270" cy="138" r="9" fill="var(--orange)" />
                <text x="270" y="142" text-anchor="middle" font-family="Arial, sans-serif" font-size="10.5" font-weight="bold" fill="var(--on-accent)">4</text>
            </g>
        </svg>
    @break
@endswitch
