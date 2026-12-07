<div class="max-w-6xl mx-auto space-y-6 pb-12">

    {{-- Header & Navigasi Tab Pengaturan --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-line">
        <div>
            <h1 class="text-2xl font-bold text-body tracking-tight">Kelola Tim Kerja</h1>
            <p class="mt-1 text-sm text-muted">
                Atur daftar tim kerja BPS Bangka Barat, klasifikasi teknis/non teknis, urutan tampilan, dan status aktif.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <button
                type="button"
                wire:click="openCreateModal"
                class="btn-primary min-h-[44px] cursor-pointer"
            >
                <x-icon name="plus" class="w-4 h-4" />
                <span>Tambah Tim Baru</span>
            </button>
        </div>
    </div>

    {{-- Tabs Pengaturan --}}
    <div class="flex items-center gap-2 border-b border-line text-sm font-semibold">
        <a href="{{ route('settings') }}" wire:navigate class="px-4 py-2.5 border-b-2 border-transparent text-muted hover:text-body hover:border-line-strong transition-colors">
            Pengaturan Umum
        </a>
        <a href="{{ route('admin.teams') }}" wire:navigate class="px-4 py-2.5 border-b-2 border-accent-text text-accent-text transition-colors">
            Daftar Tim Kerja
        </a>
        <a href="{{ route('admin.users') }}" wire:navigate class="px-4 py-2.5 border-b-2 border-transparent text-muted hover:text-body hover:border-line-strong transition-colors">
            Kelola Akun
        </a>
    </div>

    {{-- Flash Notifications --}}
    @if (session('status'))
        <div class="p-4 rounded-xl bg-success-bg border border-success-border text-success-text text-sm flex items-center justify-between" role="alert">
            <div class="flex items-center gap-2.5">
                <x-icon name="check-circle" class="w-5 h-5 text-success-text shrink-0" />
                <span>{{ session('status') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-success-text hover:opacity-80">
                <x-icon name="x-mark" class="w-4 h-4" />
            </button>
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 rounded-xl bg-danger-bg border border-danger-border text-danger-text text-sm flex items-center justify-between" role="alert">
            <div class="flex items-center gap-2.5">
                <x-icon name="exclamation-circle" class="w-5 h-5 text-danger-text shrink-0" />
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-danger-text hover:opacity-80">
                <x-icon name="x-mark" class="w-4 h-4" />
            </button>
        </div>
    @endif

    {{-- Filter Jenis Tim (Segmented Control) --}}
    <div class="flex items-center justify-between gap-4">
        <div class="flex items-center gap-1.5 bg-surface-2 p-1 rounded-xl border border-line shadow-2xs" role="group" aria-label="Filter jenis tim">
            <button type="button" wire:click="$set('filterJenis', 'semua')" class="px-4 py-1.5 rounded-lg text-sm transition-all cursor-pointer {{ $filterJenis === 'semua' ? 'bg-accent-muted text-accent-text font-medium border border-accent shadow-2xs' : 'bg-transparent text-muted font-medium border border-transparent hover:text-body hover:bg-surface' }}">Semua</button>
            <button type="button" wire:click="$set('filterJenis', 'teknis')" class="px-4 py-1.5 rounded-lg text-sm transition-all cursor-pointer {{ $filterJenis === 'teknis' ? 'bg-accent-muted text-accent-text font-medium border border-accent shadow-2xs' : 'bg-transparent text-muted font-medium border border-transparent hover:text-body hover:bg-surface' }}">Teknis</button>
            <button type="button" wire:click="$set('filterJenis', 'non_teknis')" class="px-4 py-1.5 rounded-lg text-sm transition-all cursor-pointer {{ $filterJenis === 'non_teknis' ? 'bg-accent-muted text-accent-text font-medium border border-accent shadow-2xs' : 'bg-transparent text-muted font-medium border border-transparent hover:text-body hover:bg-surface' }}">Non Teknis</button>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-surface-2 border-b border-line text-xs font-semibold text-muted uppercase tracking-wider">
                        <th class="py-3.5 px-4 w-28 text-center">Urutan</th>
                        <th class="py-3.5 px-4">Nama Tim Kerja</th>
                        <th class="py-3.5 px-4 w-44 text-center">Kode Tim (untuk nomor SOP)</th>
                        <th class="py-3.5 px-4 w-36 text-center">Jenis</th>
                        <th class="py-3.5 px-4 w-28 text-center">Jumlah SOP</th>
                        <th class="py-3.5 px-4 w-32 text-center">Status</th>
                        <th class="py-3.5 px-4 w-36 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse($teams as $index => $team)
                        <tr class="hover:bg-surface-2 transition-colors {{ !$team->aktif ? 'bg-surface-2/50 opacity-75' : '' }}">
                            {{-- Urutan & Reordering --}}
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1">
                                    <span class="text-xs font-bold text-muted w-5 text-center tabular-nums">{{ $team->urutan }}</span>
                                    <div class="flex flex-col gap-0.5">
                                        <button
                                            type="button"
                                            wire:click="moveUp({{ $team->id }})"
                                            title="Pindahkan ke atas"
                                            class="p-1 rounded text-muted hover:text-accent-text hover:bg-surface transition-colors cursor-pointer"
                                            {{ $index === 0 ? 'disabled class=opacity-20' : '' }}
                                        >
                                            <x-icon name="chevron-up" class="w-3.5 h-3.5" />
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="moveDown({{ $team->id }})"
                                            title="Pindahkan ke bawah"
                                            class="p-1 rounded text-muted hover:text-accent-text hover:bg-surface transition-colors cursor-pointer"
                                            {{ $index === count($teams) - 1 ? 'disabled class=opacity-20' : '' }}
                                        >
                                            <x-icon name="chevron-down" class="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                </div>
                            </td>

                            {{-- Nama Tim --}}
                            <td class="py-3 px-4">
                                <div class="font-semibold text-body flex items-center gap-2">
                                    <span>{{ $team->nama }}</span>
                                    @if (!$team->aktif)
                                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-surface-2 text-muted border border-line font-medium">Nonaktif</span>
                                    @endif
                                </div>
                            </td>

                            {{-- Kode Tim --}}
                            <td class="py-3 px-4 text-center">
                                @if (!empty($team->kode))
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold tabular-nums bg-team-badge-bg text-team-badge-text border border-team-badge-border">
                                        {{ $team->kode }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-warning-bg text-warning-text border border-warning-border">
                                        Belum ada kode
                                    </span>
                                @endif
                            </td>

                            {{-- Jenis --}}
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
                                             {{ $team->jenis === 'teknis'
                                                 ? 'bg-team-badge-bg text-team-badge-text border border-team-badge-border'
                                                 : 'bg-surface-2 text-body border border-line' }}">
                                    {{ $team->jenis === 'teknis' ? 'Teknis' : 'Non Teknis' }}
                                </span>
                            </td>

                            {{-- Jumlah SOP --}}
                            <td class="py-3 px-4 text-center">
                                <a href="{{ route('sop.index', ['kategori' => 'reguler', 'tim' => $team->id]) }}"
                                   wire:navigate
                                   class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold text-body bg-surface-2 border border-line hover:bg-accent-muted hover:text-accent-text hover:border-accent transition-colors tabular-nums">
                                    {{ $team->sops_count }} SOP
                                </a>
                            </td>

                            {{-- Status Aktif / Nonaktif --}}
                            <td class="py-3 px-4 text-center">
                                <button
                                    type="button"
                                    wire:click="toggleAktif({{ $team->id }})"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium cursor-pointer transition-colors
                                           {{ $team->aktif
                                               ? 'bg-success-bg text-success-text border border-success-border hover:opacity-90'
                                               : 'bg-surface-2 text-muted border border-line hover:text-body' }}"
                                    title="Klik untuk mengubah status aktif/nonaktif"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full {{ $team->aktif ? 'bg-success-text' : 'bg-muted' }}"></span>
                                    <span>{{ $team->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                </button>
                            </td>

                            {{-- Aksi --}}
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button
                                        type="button"
                                        wire:click="openEditModal({{ $team->id }})"
                                        class="icon-btn-blue cursor-pointer"
                                        title="Ubah data tim"
                                    >
                                        <x-icon name="pencil-square" class="w-4 h-4" />
                                    </button>

                                    @if ($team->sops_count > 0)
                                        <button
                                            type="button"
                                            disabled
                                            class="icon-btn opacity-35 cursor-not-allowed"
                                            title="Tim yang memiliki SOP tidak dapat dihapus, hanya dinonaktifkan."
                                        >
                                            <x-icon name="trash" class="w-4 h-4" />
                                        </button>
                                    @else
                                        <button
                                            type="button"
                                            wire:click="openDeleteModal({{ $team->id }})"
                                            class="icon-btn-danger cursor-pointer"
                                            title="Hapus tim"
                                        >
                                            <x-icon name="trash" class="w-4 h-4" />
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-muted text-xs italic">
                                Belum ada data tim tersimpan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ══════════════════════════════════════
         MODAL TAMBAH TIM BARU
    ═══════════════════════════════════════ --}}
    @if ($showCreateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div class="bg-surface rounded-2xl p-6 max-w-md w-full shadow-2xl border border-line space-y-4">
                <div class="flex items-center justify-between border-b border-line pb-3">
                    <h3 class="text-base font-bold text-body">Tambah Tim Kerja Baru</h3>
                    <button type="button" wire:click="$set('showCreateModal', false)" class="text-muted hover:text-body">
                        <x-icon name="x-mark" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit.prevent="createTeam" class="space-y-4">
                    <div>
                        <label for="new-team-nama" class="block text-sm font-semibold text-body mb-1">
                            Nama Tim Kerja <span class="text-danger-text">*</span>
                        </label>
                        <input
                            type="text"
                            id="new-team-nama"
                            wire:model="nama"
                            placeholder="Contoh: Tim Statistik Distribusi"
                            class="form-input py-2.5 px-3"
                        >
                        @error('nama') <p class="text-xs text-danger-text font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="new-team-kode" class="block text-sm font-semibold text-body mb-1">
                            Kode Tim (untuk nomor SOP)
                        </label>
                        <input
                            type="text"
                            id="new-team-kode"
                            maxlength="10"
                            wire:model="kode"
                            placeholder="Contoh: 19032 (boleh dikosongkan)"
                            class="form-input py-2.5 px-3 tabular-nums"
                        >
                        <p class="text-xs text-muted mt-1">1–10 karakter huruf/angka, unik. Bila dikosongkan akan memakai kode bawaan.</p>
                        @error('kode') <p class="text-xs text-danger-text font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-body mb-1">
                            Jenis Tim <span class="text-danger-text">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer hover:bg-surface-2 transition-colors {{ $jenis === 'teknis' ? 'bg-accent-muted border-accent' : 'border-line' }}">
                                <input type="radio" wire:model.live="jenis" value="teknis" class="text-accent focus:ring-accent">
                                <div>
                                    <p class="text-xs font-bold text-body">Teknis</p>
                                    <p class="text-[10px] text-muted">Substansi statistik</p>
                                </div>
                            </label>

                            <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer hover:bg-surface-2 transition-colors {{ $jenis === 'non_teknis' ? 'bg-accent-muted border-accent' : 'border-line' }}">
                                <input type="radio" wire:model.live="jenis" value="non_teknis" class="text-accent focus:ring-accent">
                                <div>
                                    <p class="text-xs font-bold text-body">Non Teknis</p>
                                    <p class="text-[10px] text-muted">Umum &amp; tata kelola</p>
                                </div>
                            </label>
                        </div>
                        @error('jenis') <p class="text-xs text-danger-text font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button
                            type="button"
                            wire:click="$set('showCreateModal', false)"
                            class="btn-secondary text-sm px-4 py-2 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="btn-primary text-sm px-5 py-2 cursor-pointer"
                        >
                            <span wire:loading.remove wire:target="createTeam">Simpan Tim</span>
                            <span wire:loading wire:target="createTeam">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════
         MODAL UBAH TIM
    ═══════════════════════════════════════ --}}
    @if ($showEditModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div class="bg-surface rounded-2xl p-6 max-w-md w-full shadow-2xl border border-line space-y-4">
                <div class="flex items-center justify-between border-b border-line pb-3">
                    <h3 class="text-base font-bold text-body">Ubah Data Tim</h3>
                    <button type="button" wire:click="$set('showEditModal', false)" class="text-muted hover:text-body">
                        <x-icon name="x-mark" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit.prevent="updateTeam" class="space-y-4">
                    <div>
                        <label for="edit-team-nama" class="block text-sm font-semibold text-body mb-1">
                            Nama Tim Kerja <span class="text-danger-text">*</span>
                        </label>
                        <input
                            type="text"
                            id="edit-team-nama"
                            wire:model="editingNama"
                            class="form-input py-2.5 px-3"
                        >
                        @error('editingNama') <p class="text-xs text-danger-text font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="edit-team-kode" class="block text-sm font-semibold text-body mb-1">
                            Kode Tim (untuk nomor SOP)
                        </label>
                        <input
                            type="text"
                            id="edit-team-kode"
                            maxlength="10"
                            wire:model.live="editingKode"
                            placeholder="Contoh: 19032 (boleh dikosongkan)"
                            class="form-input py-2.5 px-3 tabular-nums"
                        >
                        <p class="text-xs text-muted mt-1">1–10 karakter huruf/angka, unik. Bila dikosongkan akan memakai kode bawaan.</p>
                        @if ($editingFinalSopsCount > 0)
                            <p class="text-xs text-warning-text bg-warning-bg border border-warning-border rounded-lg p-2 mt-1.5 font-medium">
                                Hanya berlaku untuk nomor SOP baru. Nomor yang sudah ada tidak berubah.
                            </p>
                        @endif
                        @error('editingKode') <p class="text-xs text-danger-text font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-body mb-1">
                            Jenis Tim <span class="text-danger-text">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer hover:bg-surface-2 transition-colors {{ $editingJenis === 'teknis' ? 'bg-accent-muted border-accent' : 'border-line' }}">
                                <input type="radio" wire:model.live="editingJenis" value="teknis" class="text-accent focus:ring-accent">
                                <div>
                                    <p class="text-xs font-bold text-body">Teknis</p>
                                    <p class="text-[10px] text-muted">Substansi statistik</p>
                                </div>
                            </label>

                            <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer hover:bg-surface-2 transition-colors {{ $editingJenis === 'non_teknis' ? 'bg-accent-muted border-accent' : 'border-line' }}">
                                <input type="radio" wire:model.live="editingJenis" value="non_teknis" class="text-accent focus:ring-accent">
                                <div>
                                    <p class="text-xs font-bold text-body">Non Teknis</p>
                                    <p class="text-[10px] text-muted">Umum &amp; tata kelola</p>
                                </div>
                            </label>
                        </div>
                        @error('editingJenis') <p class="text-xs text-danger-text font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="flex items-center gap-2.5 cursor-pointer pt-1">
                            <input type="checkbox" wire:model.live="editingAktif" class="w-4 h-4 rounded text-accent focus:ring-accent border-line-strong">
                            <span class="text-sm font-semibold text-body">Status Aktif</span>
                        </label>
                        <p class="text-xs text-muted mt-0.5">Tim yang dinonaktifkan tidak akan muncul pada pilihan pembuatan SOP baru.</p>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button
                            type="button"
                            wire:click="$set('showEditModal', false)"
                            class="btn-secondary text-sm px-4 py-2 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="btn-primary text-sm px-5 py-2 cursor-pointer"
                        >
                            <span wire:loading.remove wire:target="updateTeam">Simpan Perubahan</span>
                            <span wire:loading wire:target="updateTeam">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════
         MODAL KONFIRMASI HAPUS TIM
    ═══════════════════════════════════════ --}}
    @if ($showDeleteModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div class="bg-surface rounded-2xl p-6 max-w-md w-full shadow-2xl border border-line space-y-4">
                <div class="flex items-center gap-3 text-danger-text">
                    <div class="w-10 h-10 rounded-full bg-danger-bg flex items-center justify-center shrink-0">
                        <x-icon name="trash" class="w-5 h-5 text-danger-text" />
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-body">Hapus Tim Kerja</h3>
                        <p class="text-xs text-muted">Tindakan ini tidak dapat dibatalkan</p>
                    </div>
                </div>

                <p class="text-sm text-body leading-relaxed">
                    Yakin ingin menghapus tim <strong>"{{ $deletingName }}"</strong>? Tim ini tidak memiliki dokumen SOP terkait.
                </p>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button
                        type="button"
                        wire:click="$set('showDeleteModal', false)"
                        class="btn-secondary text-sm px-4 py-2 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        wire:click="confirmDelete"
                        wire:loading.attr="disabled"
                        class="btn-danger cursor-pointer"
                    >
                        <span wire:loading.remove wire:target="confirmDelete">Ya, Hapus Tim</span>
                        <span wire:loading wire:target="confirmDelete">Menghapus...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>
