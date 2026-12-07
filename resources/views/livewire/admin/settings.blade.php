<div class="relative min-h-[calc(100vh-10rem)] pb-28">
    <div class="max-w-5xl mx-auto space-y-6">
        <!-- Header -->
        <div class="pb-4 border-b border-line">
            <h1 class="text-2xl font-bold text-body tracking-tight">Pengaturan Sistem</h1>
            <p class="mt-1 text-sm text-muted">
                Atur nilai awal standar untuk pembuatan SOP baru dan saran pelaksana.
            </p>
        </div>

        {{-- Tabs Pengaturan --}}
        <div class="flex items-center gap-2 border-b border-line text-sm font-semibold">
            <a href="{{ route('settings') }}" wire:navigate class="px-4 py-2.5 border-b-2 border-accent-text text-accent-text transition-colors">
                Pengaturan Umum
            </a>
            <a href="{{ route('admin.teams') }}" wire:navigate class="px-4 py-2.5 border-b-2 border-transparent text-muted hover:text-body hover:border-line-strong transition-colors">
                Daftar Tim Kerja
            </a>
            <a href="{{ route('admin.users') }}" wire:navigate class="px-4 py-2.5 border-b-2 border-transparent text-muted hover:text-body hover:border-line-strong transition-colors">
                Kelola Akun
            </a>
        </div>

        @if (session('status'))
            <div class="p-4 rounded-xl bg-success-bg border border-success-border text-success-text text-sm flex items-center gap-3" role="alert">
                <x-icon name="check-circle" class="w-5 h-5 text-success-text shrink-0" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <form wire:submit.prevent="save" id="settings-form" class="space-y-6">
            <!-- 1. Instansi (Read-only) -->
            <div class="bg-surface rounded-2xl shadow-sm border border-line p-6 space-y-4">
                <div class="flex items-center gap-2 text-accent-text font-semibold text-lg border-b border-line pb-3">
                    <x-icon name="home" class="w-5 h-5 text-accent-text" />
                    <h2>Identitas Instansi</h2>
                </div>
                <p class="text-xs text-muted">Nama instansi baku dan tidak dapat diubah dari formulir ini.</p>
                <div>
                    <label class="block text-sm font-medium text-body mb-1">Nama Instansi</label>
                    <input type="text"
                           value="{{ $nama_instansi }}"
                           readonly
                           class="form-input py-2.5 px-3" />
                </div>
            </div>

            <!-- 2. Pengesah Default -->
            <div class="bg-surface rounded-2xl shadow-sm border border-line p-6 space-y-4">
                <div class="flex items-center gap-2 text-accent-text font-semibold text-lg border-b border-line pb-3">
                    <x-icon name="pencil-square" class="w-5 h-5 text-accent-text" />
                    <h2>Pejabat Pengesah Default</h2>
                </div>
                <p class="text-xs text-muted">
                    Nilai ini akan otomatis terisi saat pegawai membuat dokumen SOP baru. Pegawai tetap dapat menyesuaikannya bila diperlukan.
                </p>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="pengesah_jabatan" class="block text-sm font-medium text-body mb-1">
                            Jabatan Pengesah <span class="text-danger-text">*</span>
                        </label>
                        <input type="text"
                               id="pengesah_jabatan"
                               wire:model.live.debounce.250ms="pengesah_jabatan"
                               placeholder="Contoh: Kepala BPS Kabupaten Bangka Barat"
                               class="form-input py-2.5 px-3" />
                        @error('pengesah_jabatan') <span class="text-danger-text text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="pengesah_nama" class="block text-sm font-medium text-body mb-1">
                            Nama Lengkap & Gelar <span class="text-danger-text">*</span>
                        </label>
                        <input type="text"
                               id="pengesah_nama"
                               wire:model.live.debounce.250ms="pengesah_nama"
                               placeholder="Contoh: Budi Santoso, S.Si."
                               class="form-input py-2.5 px-3" />
                        @error('pengesah_nama') <span class="text-danger-text text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="pengesah_nip" class="block text-sm font-medium text-body mb-1">
                            NIP Pengesah <span class="text-danger-text">*</span>
                        </label>
                        <input type="text"
                               id="pengesah_nip"
                               wire:model.live.debounce.250ms="pengesah_nip"
                               placeholder="Contoh: 198001012005011001"
                               class="form-input py-2.5 px-3" />
                        @error('pengesah_nip') <span class="text-danger-text text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <!-- 3. Kode Satker & Pola Nomor SOP -->
            <div class="bg-surface rounded-2xl shadow-sm border border-line p-6 space-y-4">
                <div class="flex items-center gap-2 text-accent-text font-semibold text-lg border-b border-line pb-3">
                    <x-icon name="document-text" class="w-5 h-5 text-accent-text" />
                    <h2>Penomoran &amp; Format Nomor SOP</h2>
                </div>
                <p class="text-xs text-muted">
                    Nomor SOP ditetapkan otomatis saat dokumen difinalkan dengan format SOP-{revisi}-{urut}/{kode}/{tahun}.
                </p>

                <div class="max-w-md space-y-4">
                    <div>
                        <label for="sop_kode_satker" class="block text-sm font-medium text-body mb-1">
                            Kode bawaan nomor SOP (untuk SOP Inovasi dan tim tanpa kode) <span class="text-danger-text">*</span>
                        </label>
                        <input type="text"
                               id="sop_kode_satker"
                               maxlength="10"
                               wire:model.live.debounce.250ms="sop_kode_satker"
                               placeholder="1903"
                               class="form-input py-2.5 px-3 tabular-nums" />
                        <p class="text-xs text-muted mt-1">
                            Dipakai pada bagian tengah nomor SOP, contoh SOP-0-01/1903/2026.
                        </p>
                        @error('sop_kode_satker') <span class="text-danger-text text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <!-- 4. Dasar Hukum Default -->
            <div class="bg-surface rounded-2xl shadow-sm border border-line p-6 space-y-4">
                <div class="flex items-center gap-2 text-accent-text font-semibold text-lg border-b border-line pb-3">
                    <x-icon name="document-text" class="w-5 h-5 text-accent-text" />
                    <h2>Dasar Hukum Standar (Awal SOP Baru)</h2>
                </div>
                <p class="text-xs text-muted">
                    Dasar hukum umum yang otomatis dicantumkan saat membuat SOP baru.
                </p>

                <div class="space-y-2">
                    @foreach($dasar_hukum as $idx => $dh)
                        <div class="flex items-center gap-2 bg-surface-2 p-2.5 rounded-lg border border-line">
                            <span class="text-xs font-semibold text-muted w-6 text-center tabular-nums">{{ $idx + 1 }}.</span>
                            <input type="text"
                                   wire:model.live.debounce.250ms="dasar_hukum.{{ $idx }}"
                                   class="form-input flex-1 rounded-md py-1.5 px-3" />
                            <button type="button"
                                    wire:click="removeDasarHukum({{ $idx }})"
                                    title="Hapus butir ini"
                                    class="icon-btn-danger">
                                <x-icon name="trash" class="w-4 h-4" />
                            </button>
                        </div>
                    @endforeach
                </div>

                <!-- Tambah Butir Dasar Hukum -->
                <div class="flex items-center gap-2 pt-2">
                    <input type="text"
                           wire:model.defer="new_dasar_hukum"
                           wire:keydown.enter.prevent="addDasarHukum"
                           placeholder="Ketik peraturan baru lalu tekan tombol Tambah..."
                           class="form-input flex-1 py-2.5 px-3" />
                    <button type="button"
                            wire:click="addDasarHukum"
                            class="btn-secondary min-h-[44px] px-4 py-2.5 cursor-pointer">
                        <x-icon name="plus" class="w-4 h-4" />
                        <span>Tambah</span>
                    </button>
                </div>
            </div>

            <!-- 5. Daftar Pelaksana Saran (Chips) -->
            <div class="bg-surface rounded-2xl shadow-sm border border-line p-6 space-y-4">
                <div class="flex items-center gap-2 text-accent-text font-semibold text-lg border-b border-line pb-3">
                    <x-icon name="squares-2x2" class="w-5 h-5 text-accent-text" />
                    <h2>Daftar Saran Pelaksana (Pilihan Cepat)</h2>
                </div>
                <p class="text-xs text-muted">
                    Tombol saran pelaksana ini akan muncul pada langkah "Pelaksana SOP" agar pengguna dapat memilih jabatan yang umum dipakai hanya dengan 1 klik.
                </p>

                <!-- Chip items -->
                <div class="flex flex-wrap gap-2 min-h-[44px] p-3 bg-surface-2 rounded-xl border border-line">
                    @forelse($pelaksana_saran as $idx => $pel)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium bg-team-badge-bg text-team-badge-text border border-team-badge-border">
                            <span>{{ $pel }}</span>
                            <button type="button"
                                    wire:click="removePelaksana({{ $idx }})"
                                    title="Hapus saran ini"
                                    class="text-team-badge-text hover:text-danger-text focus:outline-none transition-colors">
                                <x-icon name="x-mark" class="w-3.5 h-3.5" />
                            </button>
                        </span>
                    @empty
                        <span class="text-xs text-muted italic">Belum ada saran pelaksana tersimpan.</span>
                    @endforelse
                </div>

                <!-- Tambah Saran Pelaksana -->
                <div class="flex items-center gap-2 pt-2 max-w-md">
                    <input type="text"
                           wire:model.defer="new_pelaksana"
                           wire:keydown.enter.prevent="addPelaksana"
                           placeholder="Contoh: Pranata Komputer"
                           class="form-input flex-1 py-2.5 px-3" />
                    <button type="button"
                            wire:click="addPelaksana"
                            class="btn-secondary min-h-[44px] px-4 py-2.5 cursor-pointer">
                        <x-icon name="plus" class="w-4 h-4" />
                        <span>Tambah Saran</span>
                    </button>
                </div>
            </div>

        </form>
    </div>

    {{-- Floating Sticky Save Bar --}}
    <x-save-bar
        :dirty="$isDirty"
        saving="save"
        label="Simpan Pengaturan"
        cancelLabel="Batalkan"
        statusText="Ada perubahan yang belum disimpan"
        cancelAction="resetForm"
        saveAction="save"
        formId="settings-form"
    />
</div>
