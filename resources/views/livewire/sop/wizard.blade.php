<div x-data="{
    isDirty: false,
    isBlankDraft: {{ trim((string) $sop->nama_sop) === '' && trim((string) $sop->nomor_sop) === '' ? 'true' : 'false' }},
    showHelpDrawer: false,
    showCancelModal: @entangle('showCancelModal'),
    toast: { show: false, message: '' },
    showToast(msg) {
        this.toast.message = msg;
        this.toast.show = true;
        setTimeout(() => { this.toast.show = false; }, 4000);
    },
    handleCancel() {
        if (this.isDirty || {{ $this->isDirty ? 'true' : 'false' }}) {
            this.showCancelModal = true;
        } else if (this.isBlankDraft) {
            this.isDirty = false;
            this.$wire.cancelCreation();
        } else {
            this.isDirty = false;
            window.location.href = '{{ route('sop.index') }}';
        }
    },
    init() {
        this.$watch('showCancelModal', (val) => {
            if (val) {
                this.$nextTick(() => {
                    if (this.$refs.cancelStayBtn) {
                        this.$refs.cancelStayBtn.focus();
                    }
                });
            }
        });
        window.addEventListener('beforeunload', (e) => {
            if (this.isDirty) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
        Livewire.on('draft-saved', () => {
            this.isDirty = false;
            this.isBlankDraft = false;
        });
        Livewire.on('show-toast', (event) => {
            this.showToast(event.message || event[0]?.message || 'Berhasil disimpan');
            this.isDirty = false;
            this.isBlankDraft = false;
        });
        Livewire.on('preview-updated', () => {
            this.$nextTick(() => {
                if (window.dispatchEvent) {
                    window.dispatchEvent(new Event('resize'));
                }
            });
        });
        Livewire.on('focus-cover-list', (event) => {
            const listKey = event.list || event[0]?.list;
            if (listKey) {
                this.$nextTick(() => {
                    const targetEl = document.getElementById('card-' + listKey);
                    if (targetEl) {
                        targetEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        const firstInput = targetEl.querySelector('textarea, input');
                        if (firstInput) {
                            firstInput.focus();
                        }
                    }
                });
            }
        });
        Livewire.on('focus-add-item-cover-list', (event) => {
            const listKey = event.list || event[0]?.list;
            if (listKey) {
                this.$nextTick(() => {
                    const targetEl = document.getElementById('card-' + listKey);
                    if (targetEl) {
                        targetEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        const addBtn = targetEl.querySelector('button[data-add-item]') || targetEl.querySelector('.btn-add-item') || targetEl.querySelector('button');
                        if (addBtn) {
                            addBtn.focus();
                        }
                    }
                });
            }
        });
        Livewire.on('focus-error-field', (event) => {
            const field = event.field || event[0]?.field;
            if (field) {
                this.$nextTick(() => {
                    const selector = '[wire\\:model*=\'' + field + '\'], [name=\'' + field + '\'], [id=\'' + field + '\']';
                    const input = document.querySelector(selector);
                    if (input) {
                        input.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        input.focus();
                    }
                });
            }
        });
        @if($showSuccessToast)
        this.showToast(this.$el.dataset.toastMessage || 'Berhasil disimpan');
        @endif
    }
}" data-toast-message="{{ $toastMessage }}"
    @executor-added.window="$nextTick(() => {
        const inputs = document.querySelectorAll('.executor-input');
        if (inputs.length) inputs[inputs.length - 1].focus();
    })"
    @input="isDirty = true" @change="isDirty = true" wire:poll.visible.120s="refreshEditingLock"
    class="max-w-[1400px] mx-auto space-y-6 pb-6">
    {{-- ══════════════════════════════════════
         PERINGATAN EDITOR AKTIF (SOFT LOCK)
    ═══════════════════════════════════════ --}}
    @if ($activeEditorName !== null)
        <div role="alert"
            class="p-4 rounded-xl bg-warning-bg border border-warning-border text-warning-text flex items-start gap-3 shadow-xs">
            <x-icon name="exclamation-triangle" class="w-5 h-5 text-warning-text shrink-0 mt-0.5" />
            <div class="text-sm font-medium leading-relaxed">
                SOP ini sedang dibuka oleh <strong>{{ $activeEditorName }}</strong> (terakhir aktif
                {{ (int) $activeEditorMinutesAgo }} menit lalu). Sebaiknya koordinasi dulu agar perubahan tidak saling
                menimpa.
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════
         MODAL KONFLIK PENYIMPANAN (OPTIMISTIC LOCK)
    ═══════════════════════════════════════ --}}
    @if ($showLockConflictModal)
        <div role="dialog" aria-modal="true" aria-labelledby="modal-lock-conflict-title"
            class="fixed inset-0 z-[110] flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div class="bg-surface text-body rounded-2xl p-6 max-w-md w-full shadow-2xl border border-line space-y-4">
                <div class="flex items-center gap-3 text-danger-text">
                    <div class="w-10 h-10 rounded-full bg-danger-bg flex items-center justify-center shrink-0">
                        <x-icon name="exclamation-triangle" class="w-5 h-5 text-danger-text" />
                    </div>
                    <div>
                        <h3 id="modal-lock-conflict-title" class="text-base font-bold text-body">Konflik Penyimpanan
                        </h3>
                        <p class="text-xs text-muted">Perubahan terbaru ditemukan di server</p>
                    </div>
                </div>

                <p class="text-sm text-body leading-relaxed">
                    SOP ini baru saja diperbarui oleh <strong>{{ $lockConflictEditorName }}</strong>. Muat ulang halaman
                    untuk melihat versi terbaru sebelum menyimpan perubahan Anda.
                </p>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-line">
                    <button type="button" @click="isDirty = false; window.location.reload()"
                        class="btn-primary min-h-[44px] px-5 py-2 text-sm font-semibold cursor-pointer">
                        <x-icon name="arrow-path" class="w-4 h-4" />
                        <span>Muat Ulang Halaman</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════
         TOAST NOTIFICATION
    ═══════════════════════════════════════ --}}
    <div x-show="toast.show" x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-2 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-2 scale-95"
        class="fixed top-20 right-6 z-50 flex items-center gap-3 bg-surface text-body px-5 py-3.5 rounded-xl shadow-2xl border border-line"
        style="display: none;" role="status" aria-live="polite">
        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-ping"></span>
        <div class="text-sm font-medium" x-text="toast.message"></div>
        <button type="button" @click="toast.show = false" aria-label="Tutup notifikasi"
            class="text-muted hover:text-body ml-2 cursor-pointer">
            <x-icon name="x-mark" class="w-4 h-4" />
        </button>
    </div>

    {{-- ══════════════════════════════════════
         MODAL KONFIRMASI BATAL
    ═══════════════════════════════════════ --}}
    <div x-show="showCancelModal" x-cloak style="display: none;" :class="!showCancelModal ? 'pointer-events-none' : ''"
        role="dialog" aria-modal="true" aria-labelledby="modal-cancel-wizard-title"
        @keydown.escape.window="if (showCancelModal) showCancelModal = false"
        class="fixed inset-0 z-[100] overflow-y-auto flex items-center justify-center p-4">
        {{-- Backdrop --}}
        <div x-show="showCancelModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @click="showCancelModal = false"
            class="fixed inset-0 bg-black/60 backdrop-blur-xs transition-opacity" aria-hidden="true"></div>

        {{-- Panel Modal --}}
        <div x-show="showCancelModal" x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            @click.outside="if (showCancelModal) showCancelModal = false"
            class="relative bg-surface text-body rounded-2xl p-6 max-w-md w-full shadow-2xl border border-line space-y-4 z-10">

            {{-- Header Modal: Ikon tunggal + Judul statis --}}
            <div class="flex items-start gap-3">
                <div
                    class="w-10 h-10 rounded-xl bg-warning-bg border border-[var(--warning-border)] text-warning-text flex items-center justify-center shrink-0">
                    <x-icon name="exclamation-triangle" class="w-5 h-5 text-warning-text" />
                </div>
                <div>
                    <h3 id="modal-cancel-wizard-title" class="text-base sm:text-lg font-bold text-body leading-snug">
                        Batalkan pengisian cover?
                    </h3>
                </div>
            </div>

            {{-- Isi Modal --}}
            <p class="text-sm text-muted leading-relaxed">
                Perubahan yang belum disimpan akan hilang dan tidak dapat dikembalikan.
            </p>

            {{-- Tombol Aksi: Touch target >= 44px, rata kanan --}}
            <div class="flex items-center justify-end gap-3 pt-3 border-t border-line">
                <button type="button" x-ref="cancelStayBtn" @click="showCancelModal = false"
                    class="btn-secondary min-h-[44px] text-sm font-semibold px-4 py-2.5 cursor-pointer">
                    Lanjut Edit
                </button>
                <button type="button" wire:click="cancelCreation" @click="isDirty = false; showCancelModal = false"
                    class="btn-danger min-h-[44px] px-4 py-2.5 cursor-pointer">
                    Ya, Batalkan
                </button>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════
         MODAL KONFIRMASI HAPUS PELAKSANA
    ═══════════════════════════════════════ --}}
    @if ($confirmingDeleteExecutorIndex !== null)
        <div role="dialog" aria-modal="true" aria-labelledby="modal-delete-executor-title"
            @keydown.escape.window="$wire.cancelDeleteExecutor()"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div class="bg-surface text-body rounded-2xl p-6 max-w-md w-full shadow-2xl border border-line space-y-4">
                <div class="flex items-center gap-3 text-danger-text">
                    <div class="w-10 h-10 rounded-full bg-danger-bg flex items-center justify-center shrink-0">
                        <x-icon name="exclamation-triangle" class="w-5 h-5 text-danger-text" />
                    </div>
                    <h3 id="modal-delete-executor-title" class="text-base font-bold text-body">Konfirmasi Hapus
                        Pelaksana</h3>
                </div>
                <p class="text-sm text-muted">
                    Pelaksana <strong>"{{ $confirmingDeleteExecutorName }}"</strong> sudah digunakan dalam aktivitas
                    SOP. Menghapusnya akan membatalkan pilihan pelaksana pada aktivitas terkait. Apakah Anda yakin ingin
                    menghapus?
                </p>
                <div class="flex items-center justify-end gap-3 pt-2 border-t border-line">
                    <button type="button" wire:click="cancelDeleteExecutor"
                        class="btn-secondary min-h-[44px] text-sm px-4 py-2 cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="confirmDeleteExecutor" wire:loading.attr="disabled"
                        wire:target="confirmDeleteExecutor"
                        class="btn-danger min-h-[44px] px-4 py-2 cursor-pointer">
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════
         MODAL KONFIRMASI HAPUS AKTIVITAS
    ═══════════════════════════════════════ --}}
    @if ($confirmingDeleteActivityIndex !== null)
        <div role="dialog" aria-modal="true" aria-labelledby="modal-delete-activity-title"
            @keydown.escape.window="$wire.cancelDeleteActivity()"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div class="bg-surface text-body rounded-2xl p-6 max-w-md w-full shadow-2xl border border-line space-y-4">
                <div class="flex items-center gap-3 text-danger-text">
                    <div class="w-10 h-10 rounded-full bg-danger-bg flex items-center justify-center shrink-0">
                        <x-icon name="exclamation-triangle" class="w-5 h-5 text-danger-text" />
                    </div>
                    <h3 id="modal-delete-activity-title" class="text-base font-bold text-body">Konfirmasi Hapus
                        Aktivitas</h3>
                </div>
                <p class="text-sm text-muted">
                    Apakah Anda yakin ingin menghapus <strong>Aktivitas No.
                        {{ $confirmingDeleteActivityIndex + 1 }}</strong>?
                    @if (isset($activities[$confirmingDeleteActivityIndex]['uraian']) &&
                            trim($activities[$confirmingDeleteActivityIndex]['uraian']) !== '')
                        <span
                            class="block mt-1 italic text-muted text-xs">"{{ Str::limit($activities[$confirmingDeleteActivityIndex]['uraian'], 70) }}"</span>
                    @endif
                    <span
                        class="block mt-2 text-xs text-warning-text bg-warning-bg p-2.5 rounded-lg border border-[var(--warning-border)]">
                        Catatan: Alur dari aktivitas lain yang mengarah ke aktivitas ini akan diatur ulang otomatis ke
                        alur normal.
                    </span>
                </p>
                <div class="flex items-center justify-end gap-3 pt-2 border-t border-line">
                    <button type="button" wire:click="cancelDeleteActivity"
                        class="btn-secondary min-h-[44px] text-sm px-4 py-2 cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="deleteActivity" wire:loading.attr="disabled"
                        wire:target="deleteActivity"
                        class="btn-danger min-h-[44px] px-4 py-2 cursor-pointer">
                        Ya, Hapus Aktivitas
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════
         MODAL CATATAN REVISI
    ═══════════════════════════════════════ --}}
    @if ($showRevisionModal)
        <div role="dialog" aria-modal="true" aria-labelledby="modal-revision-note-title"
            @keydown.escape.window="$wire.set('showRevisionModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div class="bg-surface text-body rounded-2xl p-6 max-w-lg w-full shadow-2xl border border-line space-y-4">
                <div class="flex items-center gap-3 text-accent-text">
                    <div
                        class="w-10 h-10 rounded-full bg-surface-2 border border-line flex items-center justify-center shrink-0">
                        <x-icon name="pencil-square" class="w-5 h-5 text-accent-text" />
                    </div>
                    <div>
                        <h3 id="modal-revision-note-title" class="text-base font-bold text-body">Catatan Revisi
                            SOP</h3>
                        <p class="text-xs text-muted">Menyelesaikan revisi dan membuat versi baru
                            (v{{ ($sop->current_version ?: 1) + 1 }})</p>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="catatan-revisi-textarea" class="block text-sm font-semibold text-body">
                        Catatan Revisi <span class="text-danger-text">*</span>
                    </label>
                    <textarea id="catatan-revisi-textarea" wire:model="catatanRevisi" rows="3"
                        placeholder="Contoh: Perubahan alur persetujuan Kepala BPS dan pembaruan dasar hukum"
                        class="w-full text-sm rounded-xl border py-2.5 px-3 transition-colors duration-150 bg-surface text-body border-line-strong focus:border-accent-text focus:ring-2 focus:ring-accent-text/20"></textarea>
                    @error('catatanRevisi')
                        <p class="text-xs text-danger-text mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-line">
                    <button type="button" wire:click="$set('showRevisionModal', false)"
                        class="btn-secondary min-h-[44px] text-sm px-4 py-2 cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="confirmFinalizeRevision" @click="isDirty = false"
                        wire:loading.attr="disabled" wire:target="confirmFinalizeRevision"
                        class="px-5 py-2 min-h-[44px] rounded-xl text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition-colors shadow-sm flex items-center gap-2 cursor-pointer">
                        <span wire:loading.remove wire:target="confirmFinalizeRevision">Simpan &amp; Finalkan
                            Revisi</span>
                        <span wire:loading wire:target="confirmFinalizeRevision">Menyimpan...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Konfirmasi Bagian Cover Opsional Masih Kosong --}}
    <x-modal name="confirm-empty-cover" :show="$showEmptyCoverModal" maxWidth="md" focusable class="!z-[100]"
        wire:key="modal-confirm-empty-cover-{{ $showEmptyCoverModal ? 'open' : 'closed' }}" x-init="$watch('show', value => { if (value) setTimeout(() => $refs.focusBtn?.focus(), 120); })"
        @keydown.escape.window="$wire.closeEmptyCoverModal()">
        <div class="p-5 sm:p-6 space-y-4">
            {{-- Header Modal --}}
            <div class="flex items-start gap-3">
                <div
                    class="w-10 h-10 rounded-xl bg-warning-bg border border-[var(--warning-border)] text-warning-text flex items-center justify-center shrink-0">
                    <x-icon name="exclamation-triangle" class="w-5 h-5 text-warning-text" />
                </div>
                <div>
                    <h3 class="text-base sm:text-lg font-bold text-body leading-snug">
                        Ada bagian cover yang masih kosong
                    </h3>
                    <p class="text-xs text-muted mt-0.5">Konfirmasi kelengkapan langkah 1</p>
                </div>
            </div>

            {{-- Isi Modal --}}
            <div class="space-y-2.5 text-xs sm:text-sm text-muted">
                <p class="font-medium text-body">Daftar bagian yang masih belum terisi:</p>
                <ul class="list-disc list-inside space-y-1 pl-1 text-body font-medium">
                    @foreach ($emptyOptionalCoverLists as $emptyKey => $emptyTitle)
                        <li>{{ $emptyTitle }}</li>
                    @endforeach
                </ul>
                <p class="text-xs text-muted leading-relaxed pt-1">
                    Bagian ini bersifat opsional. Anda boleh melanjutkan tanpa mengisinya.
                </p>
            </div>

            {{-- Checkbox Jangan tanyakan lagi --}}
            <div class="pt-2 border-t border-line">
                <label class="inline-flex items-center gap-2 cursor-pointer select-none text-xs sm:text-sm text-body">
                    <input type="checkbox" wire:model="dontAskAgainForThisSop" x-model="$wire.dontAskAgainForThisSop"
                        class="rounded border-line-strong text-amber-600 focus:ring-amber-500" />
                    <span>Jangan tanyakan lagi untuk SOP ini</span>
                </label>
            </div>

            {{-- Tombol Aksi --}}
            <div class="flex flex-col-reverse sm:flex-row items-center justify-end gap-2.5 pt-3 border-t border-line">
                <button type="button" wire:click="isiSekarang" wire:loading.attr="disabled"
                    wire:target="isiSekarang" x-ref="focusBtn"
                    class="btn-secondary w-full sm:w-auto text-xs sm:text-sm px-4 py-2 cursor-pointer order-2 sm:order-1">
                    Isi Sekarang
                </button>
                <button type="button" wire:click="lanjutTanpaMengisi" wire:loading.attr="disabled"
                    wire:target="lanjutTanpaMengisi"
                    class="btn-primary w-full sm:w-auto text-xs sm:text-sm px-4 py-2 cursor-pointer order-1 sm:order-2">
                    Lanjut Tanpa Mengisi
                </button>
            </div>
        </div>
    </x-modal>

    {{-- ══════════════════════════════════════
         BANNER MODE REVISI
    ═══════════════════════════════════════ --}}
    @if ($sop->isRevising())
        <div
            class="p-4 sm:p-5 rounded-2xl bg-warning-bg border-2 border-warning-border text-warning-text flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-sm">
            <div class="flex items-center gap-3">
                <div
                    class="w-10 h-10 rounded-full bg-surface text-warning-text border border-warning-border flex items-center justify-center shrink-0">
                    <x-icon name="pencil-square" class="w-5 h-5 text-warning-text" />
                </div>
                <div>
                    <h4 class="text-sm sm:text-base font-bold text-warning-text">Mode Revisi SOP (dari Versi
                        v{{ $sop->revising_from_version }})</h4>
                    <p class="text-xs sm:text-sm text-warning-text mt-0.5">
                        Mode revisi dari v{{ $sop->revising_from_version }}. Versi final
                        v{{ $sop->revising_from_version }} tetap tersimpan sampai revisi ini diselesaikan.
                    </p>
                </div>
            </div>
            <button type="button"
                wire:confirm="Batalkan revisi SOP ini? Semua perubahan draft pada revisi ini akan dibatalkan dan SOP akan dikembalikan ke versi final v{{ $sop->revising_from_version }}."
                wire:click="cancelRevision" @click="isDirty = false"
                class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold text-warning-text bg-surface hover:bg-surface-2 transition-colors border border-warning-border shrink-0 cursor-pointer">
                Batalkan Revisi
            </button>
        </div>
    @endif

    {{-- ══════════════════════════════════════
         STEPPER (4 LANGKAH)
    ═══════════════════════════════════════ --}}
    <div class="card p-4 sm:p-5">
        <div class="flex items-center justify-between max-w-3xl mx-auto relative">
            {{-- Garis Penghubung --}}
            <div class="absolute top-1/2 left-8 right-8 -translate-y-1/2 h-0.5 bg-line z-0"></div>

            {{-- Step 1: Cover --}}
            <div class="relative z-10 flex flex-col items-center">
                @if ($step > 1)
                    <button type="button" wire:click="goToStep(1)" title="Kembali ke Langkah 1 (Cover)"
                        class="w-10 h-10 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold flex items-center justify-center shadow-md ring-4 ring-success-bg transition-all cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                    </button>
                    <button type="button" wire:click="goToStep(1)"
                        class="mt-2 text-xs sm:text-sm font-bold text-success-text hover:underline cursor-pointer">
                        1. Cover
                    </button>
                @else
                    <div
                        class="w-10 h-10 rounded-full bg-accent text-on-accent font-bold flex items-center justify-center shadow-md ring-4 ring-accent-muted transition-all">
                        1
                    </div>
                    <span class="mt-2 text-xs sm:text-sm font-bold text-accent-text">
                        1. Cover
                    </span>
                @endif
            </div>

            {{-- Step 2: Pelaksana --}}
            <div class="relative z-10 flex flex-col items-center">
                @if ($step === 2)
                    <div
                        class="w-10 h-10 rounded-full bg-accent text-on-accent font-bold flex items-center justify-center shadow-md ring-4 ring-accent-muted transition-all">
                        2
                    </div>
                    <span class="mt-2 text-xs sm:text-sm font-bold text-accent-text">
                        2. Pelaksana
                    </span>
                @elseif ($step > 2)
                    <button type="button" wire:click="goToStep(2)" title="Kembali ke Langkah 2 (Pelaksana)"
                        class="w-10 h-10 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold flex items-center justify-center shadow-md ring-4 ring-success-bg transition-all cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                    </button>
                    <button type="button" wire:click="goToStep(2)"
                        class="mt-2 text-xs sm:text-sm font-bold text-success-text hover:underline cursor-pointer">
                        2. Pelaksana
                    </button>
                @else
                    <button type="button" wire:click="goToStep(2)" title="Ke Langkah 2 (Pelaksana)"
                        class="w-10 h-10 rounded-full bg-surface-2 text-muted font-semibold flex items-center justify-center border-2 border-line-strong hover:border-accent-text hover:text-accent-text transition-colors cursor-pointer">
                        2
                    </button>
                    <span class="mt-2 text-xs sm:text-sm font-medium text-muted">
                        2. Pelaksana
                    </span>
                @endif
            </div>

            {{-- Step 3: Aktivitas --}}
            <div class="relative z-10 flex flex-col items-center">
                @if ($step === 3)
                    <div
                        class="w-10 h-10 rounded-full bg-accent text-on-accent font-bold flex items-center justify-center shadow-md ring-4 ring-accent-muted transition-all">
                        3
                    </div>
                    <span class="mt-2 text-xs sm:text-sm font-bold text-accent-text">
                        3. Aktivitas
                    </span>
                @elseif ($step > 3)
                    <button type="button" wire:click="goToStep(3)" title="Kembali ke Langkah 3 (Aktivitas)"
                        class="w-10 h-10 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold flex items-center justify-center shadow-md ring-4 ring-success-bg transition-all cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                    </button>
                    <button type="button" wire:click="goToStep(3)"
                        class="mt-2 text-xs sm:text-sm font-bold text-success-text hover:underline cursor-pointer">
                        3. Aktivitas
                    </button>
                @else
                    <button type="button" wire:click="goToStep(3)" title="Ke Langkah 3 (Aktivitas)"
                        class="w-10 h-10 rounded-full bg-surface-2 text-muted font-semibold flex items-center justify-center border-2 border-line-strong hover:border-accent-text hover:text-accent-text transition-colors cursor-pointer">
                        3
                    </button>
                    <span class="mt-2 text-xs sm:text-sm font-medium text-muted">
                        3. Aktivitas
                    </span>
                @endif
            </div>

            {{-- Step 4: Preview Final --}}
            <div class="relative z-10 flex flex-col items-center">
                @if ($step === 4)
                    <div
                        class="w-10 h-10 rounded-full bg-accent text-on-accent font-bold flex items-center justify-center shadow-md ring-4 ring-accent-muted transition-all">
                        4
                    </div>
                    <span class="mt-2 text-xs sm:text-sm font-bold text-accent-text">
                        4. Preview
                    </span>
                @else
                    <button type="button" wire:click="goToStep(4)" title="Ke Langkah 4 (Preview Final)"
                        class="w-10 h-10 rounded-full bg-surface-2 text-muted font-semibold flex items-center justify-center border-2 border-line-strong hover:border-accent-text hover:text-accent-text transition-colors cursor-pointer">
                        4
                    </button>
                    <button type="button" wire:click="goToStep(4)"
                        class="mt-2 text-xs sm:text-sm font-medium text-muted hover:text-accent-text cursor-pointer">
                        4. Preview
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════
         TOOLBAR STATUS & BANTUAN LANGKAH
    ═══════════════════════════════════════ --}}
    <div
        class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 bg-surface p-3.5 sm:px-5 sm:py-3 rounded-2xl border border-line shadow-2xs">
        <div class="flex items-center gap-2.5 text-xs text-muted">
            <span
                class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-success-bg text-success-text font-bold shrink-0">
                <x-icon name="check-circle" class="w-4 h-4" />
            </span>
            <span>
                Draft tersimpan otomatis: <strong
                    class="text-body">{{ $savedAt ? 'pk. ' . $savedAt : 'saat ini' }}</strong>
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 self-end sm:self-auto">
            @if ($step === 3 || $step === 4)
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs mr-1">
                    <a href="{{ route('help') }}#konektor" target="_blank" rel="noopener noreferrer"
                        class="text-accent-text hover:underline font-medium">
                        Apa arti huruf A/B di flowchart?
                    </a>
                    <span class="text-muted" aria-hidden="true">&bull;</span>
                    <a href="{{ route('help') }}#garis-panah" target="_blank" rel="noopener noreferrer"
                        class="text-accent-text hover:underline font-medium">
                        Arti garis dan panah
                    </a>
                </div>
            @endif

            @if ($step <= 3)
                <button type="button"
                    @click="document.getElementById('preview-section')?.scrollIntoView({ behavior: 'smooth', block: 'start' })"
                    class="lg:hidden btn-secondary text-xs flex items-center gap-1.5 py-1.5 px-3 min-h-[36px] cursor-pointer">
                    <x-icon name="eye" class="w-3.5 h-3.5" />
                    <span>Lihat Preview &darr;</span>
                </button>
            @endif

            <button type="button" @click="showHelpDrawer = true"
                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 min-h-[36px] rounded-xl bg-accent-muted text-accent-text hover:bg-accent hover:text-on-accent border border-accent text-xs sm:text-sm font-semibold transition-colors cursor-pointer shadow-2xs">
                <x-icon name="question-mark-circle" class="w-4 h-4" />
                <span>Bantuan langkah ini</span>
            </button>
        </div>
    </div>

    {{-- ══════════════════════════════════════
         SLIDE-OVER PANEL BANTUAN LANGKAH INI
    ═══════════════════════════════════════ --}}
    <div x-show="showHelpDrawer" x-cloak class="fixed inset-0 z-50 overflow-hidden" style="display: none;">
        {{-- Backdrop --}}
        <div x-show="showHelpDrawer" x-transition:enter="transition-opacity ease-linear duration-200"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-linear duration-200" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0" @click="showHelpDrawer = false"
            class="fixed inset-0 bg-black/50 backdrop-blur-xs"></div>

        <div class="fixed inset-y-0 right-0 max-w-full flex pl-10">
            <div x-show="showHelpDrawer" x-transition:enter="transform transition ease-in-out duration-300"
                x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                x-transition:leave="transform transition ease-in-out duration-300"
                x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
                class="w-screen max-w-md bg-surface shadow-2xl flex flex-col border-l border-line">
                {{-- Header Drawer --}}
                <div
                    class="p-5 bg-gradient-to-r from-sky-800 to-sky-900 text-white flex items-center justify-between shrink-0">
                    <div class="flex items-center gap-2.5">
                        <x-icon name="question-mark-circle" class="w-5 h-5 text-sky-200" />
                        <div>
                            <h3 class="font-bold text-base">Panduan Langkah {{ $step }}</h3>
                            <p class="text-xs text-sky-200">
                                @if ($step === 1)
                                    Pengisian Lembar Cover Dokumen
                                @elseif ($step === 2)
                                    Penentuan Pelaksana &amp; Aktor
                                @elseif ($step === 3)
                                    Penyusunan Aktivitas Flowchart
                                @else
                                    Pratinjau Akhir, Cetak &amp; PDF
                                @endif
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="showHelpDrawer = false"
                        class="p-2 text-sky-200 hover:text-white rounded-lg hover:bg-surface/10 transition-colors"
                        title="Tutup panduan">
                        <x-icon name="x-mark" class="w-5 h-5" />
                    </button>
                </div>

                {{-- Konten Dinamis Berdasarkan Langkah --}}
                <div class="flex-1 overflow-y-auto p-5 space-y-5 text-sm text-body">
                    @if ($step === 1)
                        <div class="space-y-3">
                            <h4 class="font-bold text-body text-base">Tentang Cover Dokumen SOP</h4>
                            <p class="text-xs text-muted leading-relaxed">
                                Lembar cover adalah identitas formal SOP menurut format PermenPAN-RB No. 35/2012 dan
                                Perka BPS No. 19/2013.
                            </p>

                            <div
                                class="p-3.5 rounded-xl bg-surface-2 border border-line space-y-1.5 text-xs text-body">
                                <span class="font-bold block text-accent-text">Contoh Isian Nyata:</span>
                                <div><strong>Nomor SOP:</strong> <span
                                        class="tabular-nums">{{ $previewNomorSop }}</span> <em>(otomatis saat
                                        difinalkan)</em>
                                </div>
                                <div><strong>Nama SOP:</strong> <em>Prosedur Pengajuan Cuti Tahunan Pegawai</em></div>
                                <div><strong>Tim Kerja:</strong> <em>Subbagian Umum</em> atau <em>Neraca Wilayah</em>
                                </div>
                                <div><strong>Pengesah:</strong> Kepala BPS Kabupaten Bangka Barat</div>
                            </div>

                            <h5 class="font-bold text-xs text-body pt-2">6 Bagian Pelengkap:</h5>
                            <ul class="text-xs space-y-2 text-muted list-disc list-inside">
                                <li><strong>Dasar Hukum:</strong> Peraturan/Undang-undang yang mendasari prosedur.</li>
                                <li><strong>Kualifikasi:</strong> Syarat kompetensi pegawai yang menjalankan alur.</li>
                                <li><strong>Keterkaitan:</strong> SOP lain yang saling terhubung.</li>
                                <li><strong>Peralatan:</strong> Sarana kerja (komputer, jaringan, berkas formulir).</li>
                                <li><strong>Peringatan:</strong> Konsekuensi jika prosedur diabaikan.</li>
                                <li><strong>Pencatatan:</strong> Berkas arsip atau buku register keluaran.</li>
                            </ul>
                        </div>
                    @elseif ($step === 2)
                        <div class="space-y-3">
                            <h4 class="font-bold text-body text-base">Tentang Pelaksana SOP</h4>
                            <p class="text-xs text-muted leading-relaxed">
                                Pelaksana adalah orang atau jabatan yang memegang tanggung jawab di setiap langkah alur.
                                Setiap nama akan menjadi 1 kolom vertikal di tabel SOP.
                            </p>

                            <div class="p-3.5 rounded-xl bg-surface-2 border border-line space-y-2 text-xs text-body">
                                <span class="font-bold block text-accent-text">Tips Pengisian Cepat:</span>
                                <ul class="list-disc list-inside space-y-1 text-body">
                                    <li>Klik tombol <strong>Saran Cepat</strong> di bawah judul untuk langsung
                                        memasukkan jabatan umum.</li>
                                    <li>Saat mengetik nama pelaksana di kotak teks, tekan tombol <strong>Enter</strong>
                                        di keyboard untuk langsung membuat baris baru.</li>
                                    <li>Gunakan tombol panah <strong>Naik / Turun</strong> untuk memindahkan posisi
                                        kolom.</li>
                                </ul>
                            </div>

                            <p class="text-xs text-muted italic">
                                Disarankan antara 2 sampai 5 pelaksana agar tabel mudah dibaca saat dicetak ke lembar
                                kertas A4.
                            </p>
                        </div>
                    @elseif ($step === 3)
                        <div class="space-y-4">
                            <div>
                                <h4 class="font-bold text-body text-base">Tentang Penyusunan Aktivitas</h4>
                                <p class="text-xs text-muted leading-relaxed mt-1">
                                    Setiap baris merupakan 1 kegiatan kerja. Susun secara berurutan dari awal sampai
                                    akhir.
                                </p>
                            </div>

                            <div
                                class="p-3.5 rounded-xl bg-warning-bg border border-warning-border text-xs text-warning-text space-y-1.5">
                                <span class="font-bold text-warning-text block">Arti 3 Bentuk Standar:</span>
                                <div><strong>1. Lonjong:</strong> Mulai (awal prosedur, wajib 1) dan Selesai (akhir
                                    alur).</div>
                                <div><strong>2. Kotak:</strong> Aktivitas atau proses kerja operasional biasa.</div>
                                <div><strong>3. Belah Ketupat:</strong> Keputusan (verifikasi/persetujuan) dengan cabang
                                    Ya dan Tidak.</div>
                            </div>

                            <div class="p-3.5 rounded-xl bg-surface-2 border border-line text-xs text-body space-y-2">
                                <span class="font-bold text-accent-text block">Contoh Isian Mutu Baku:</span>
                                <div><strong>Waktu:</strong> Tulis durasi (mis. <em>"15 menit"</em>, <em>"1 hari
                                        kerja"</em>).</div>
                                <div><strong>Input:</strong> Berkas awal yang diterima (mis. <em>"Formulir
                                        permohonan"</em>).</div>
                                <div><strong>Output:</strong> Hasil yang dihasilkan (mis. <em>"Tanda terima
                                        berkas"</em>).</div>
                                <div><strong>Keterangan:</strong> Catatan khusus bila ada (opsional).</div>
                            </div>

                            <p class="text-xs text-muted">
                                Tombol <strong>"Isi Contoh"</strong> dapat digunakan bila SOP masih kosong untuk melihat
                                langsung contoh 3 aktivitas standar.
                            </p>

                            <div class="p-3.5 rounded-xl bg-surface-2 border border-line text-xs space-y-2">
                                <span class="font-bold text-body block">Pelajari Lebih Lanjut:</span>
                                <div class="flex flex-col gap-1.5">
                                    <a href="{{ route('help') }}#konektor" target="_blank" rel="noopener noreferrer"
                                        class="text-accent-text hover:underline font-medium inline-flex items-center gap-1.5">
                                        <x-icon name="arrow-top-right-on-square" class="w-3.5 h-3.5 shrink-0" />
                                        <span>Apa arti huruf A/B di flowchart?</span>
                                    </a>
                                    <a href="{{ route('help') }}#garis-panah" target="_blank"
                                        rel="noopener noreferrer"
                                        class="text-accent-text hover:underline font-medium inline-flex items-center gap-1.5">
                                        <x-icon name="arrow-top-right-on-square" class="w-3.5 h-3.5 shrink-0" />
                                        <span>Arti garis dan panah</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="space-y-3">
                            <h4 class="font-bold text-body text-base">Pratinjau &amp; Penyelesaian</h4>
                            <p class="text-xs text-muted leading-relaxed">
                                Periksa kelengkapan cover dan kebenaran diagram alir pada lembar A4 landscape di bawah.
                            </p>
                            <div
                                class="p-3.5 rounded-xl bg-success-bg border border-success-border text-xs text-success-text space-y-2">
                                <span class="font-bold text-success-text block">Langkah Akhir:</span>
                                <ul class="list-disc list-inside space-y-1">
                                    <li><strong>Cetak:</strong> Langsung mengirim dokumen ke printer fisik atau cetak
                                        browser.</li>
                                    <li><strong>Unduh PDF:</strong> Mengunduh dokumen resolusi tinggi format PDF.</li>
                                    <li><strong>Simpan &amp; Selesai:</strong> Mengunci status dokumen menjadi
                                        <em>Final</em> dan mencatat revisi resmi.
                                    </li>
                                </ul>
                            </div>

                            <div class="p-3.5 rounded-xl bg-surface-2 border border-line text-xs space-y-2">
                                <span class="font-bold text-body block">Panduan Membaca Flowchart:</span>
                                <div class="flex flex-col gap-1.5">
                                    <a href="{{ route('help') }}#konektor" target="_blank" rel="noopener noreferrer"
                                        class="text-accent-text hover:underline font-medium inline-flex items-center gap-1.5">
                                        <x-icon name="arrow-top-right-on-square" class="w-3.5 h-3.5 shrink-0" />
                                        <span>Apa arti huruf A/B di flowchart?</span>
                                    </a>
                                    <a href="{{ route('help') }}#garis-panah" target="_blank"
                                        rel="noopener noreferrer"
                                        class="text-accent-text hover:underline font-medium inline-flex items-center gap-1.5">
                                        <x-icon name="arrow-top-right-on-square" class="w-3.5 h-3.5 shrink-0" />
                                        <span>Arti garis dan panah</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Footer Drawer --}}
                <div class="p-4 border-t border-line bg-surface-2 flex items-center justify-between text-xs shrink-0">
                    <span class="text-muted">Panduan {{ config('sopacak.nama') }} &bull;
                        {{ config('sopacak.instansi') }}</span>
                    <button type="button" @click="showHelpDrawer = false" class="btn-primary text-xs px-4 py-2">
                        Tutup Panduan
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════
         LAYOUT UTAMA 2 KOLOM (GRID LG:GRID-COLS-12)
    ═══════════════════════════════════════ --}}
    @if ($step <= 3)
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- ── KOLOM KIRI: FORM SESUAI LANGKAH (45%) ── --}}
            <div class="lg:col-span-5 space-y-4">

                {{-- ══════════════════════════════════════
                 LANGKAH 1: FORM COVER
            ═══════════════════════════════════════ --}}
                @if ($step === 1)

                    {{-- KARTU 1: IDENTITAS SOP --}}
                    <x-form-section title="Identitas SOP"
                        subtitle="Informasi umum dokumen Standar Operasional Prosedur" accent="blue"
                        x-data="{
                            selectKategori(newVal) {
                                if (newVal === 'inovasi' && $wire.team_id) {
                                    if (confirm('Mengubah jenis SOP ke Inovasi akan mengosongkan pilihan Tim. Lanjutkan?')) {
                                        $wire.set('kategori', 'inovasi');
                                    }
                                } else {
                                    $wire.set('kategori', newVal);
                                }
                            }
                        }">

                        {{-- ── 1. PILIHAN JENIS SOP (2 Kartu Besar) ── --}}
                        <x-field label="Jenis SOP" :required="true" :error="$errors->first('kategori')">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                {{-- Pilihan 1: Reguler (Teknis & Non Teknis) --}}
                                <button type="button" @click="selectKategori('reguler')"
                                    @if ($isNumberLocked) disabled @endif
                                    class="relative p-3.5 rounded-xl border text-left transition-all duration-150 flex flex-col justify-between min-h-[72px] {{ $isNumberLocked ? 'opacity-65 cursor-not-allowed' : 'cursor-pointer' }}
                                       {{ $kategori === 'reguler'
                                           ? 'border-accent-text bg-surface-2 ring-2 ring-accent-text/30 shadow-xs'
                                           : 'border-line bg-surface hover:border-line-strong hover:bg-surface-2' }}">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <div
                                                class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0
                                                    {{ $kategori === 'reguler' ? 'bg-accent text-white' : 'bg-surface-2 text-muted' }}">
                                                <x-icon name="document-text" class="w-4 h-4" />
                                            </div>
                                            <div>
                                                <p class="text-sm font-bold text-body">
                                                    SOP Teknis & Non Teknis
                                                </p>
                                                <p class="text-[11px] text-muted mt-0.5">Wajib terhubung dengan Tim</p>
                                            </div>
                                        </div>
                                        @if ($kategori === 'reguler')
                                            <span
                                                class="w-4 h-4 rounded-full bg-accent text-white flex items-center justify-center shrink-0 mt-0.5">
                                                <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24"
                                                    stroke="currentColor" stroke-width="3">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M5 13l4 4L19 7" />
                                                </svg>
                                            </span>
                                        @endif
                                    </div>
                                </button>

                                {{-- Pilihan 2: Inovasi --}}
                                <button type="button" @click="selectKategori('inovasi')"
                                    @if ($isNumberLocked) disabled @endif
                                    class="relative p-3.5 rounded-xl border text-left transition-all duration-150 flex flex-col justify-between min-h-[72px] {{ $isNumberLocked ? 'opacity-65 cursor-not-allowed' : 'cursor-pointer' }}
                                       {{ $kategori === 'inovasi'
                                           ? 'border-orange bg-warning-bg/70 ring-2 ring-orange/30 shadow-xs'
                                           : 'border-line bg-surface hover:border-line-strong hover:bg-surface-2' }}">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <div
                                                class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0
                                                    {{ $kategori === 'inovasi' ? 'bg-orange text-white' : 'bg-surface-2 text-muted' }}">
                                                <x-icon name="light-bulb" class="w-4 h-4" />
                                            </div>
                                            <div>
                                                <p class="text-sm font-bold text-body">
                                                    SOP Inovasi
                                                </p>
                                                <p class="text-[11px] text-muted mt-0.5">Berdiri sendiri, tanpa ikatan
                                                    Tim</p>
                                            </div>
                                        </div>
                                        @if ($kategori === 'inovasi')
                                            <span
                                                class="w-4 h-4 rounded-full bg-orange text-white flex items-center justify-center shrink-0 mt-0.5">
                                                <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24"
                                                    stroke="currentColor" stroke-width="3">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M5 13l4 4L19 7" />
                                                </svg>
                                            </span>
                                        @endif
                                    </div>
                                </button>
                            </div>
                        </x-field>

                        {{-- ── 2. SATU ISIAN TIM KERJA ── --}}
                        @if ($kategori === 'reguler')
                            @php
                                $selectedTeamObj = $team_id ? $teamsList->firstWhere('id', (int) $team_id) : null;
                                $coverTimDisplay = \App\Support\Cover::namaTimTampil($bagian_tim_kerja);
                                $teamSelectDisabled = $isNumberLocked || $this->isTeamLocked;
                            @endphp
                            <x-field label="Tim Kerja" for="select-team-id" :required="true" :error="$errors->first('team_id') ?: $errors->first('bagian_tim_kerja')">
                                <select id="select-team-id" wire:model.live="team_id"
                                    @if ($teamSelectDisabled) disabled @endif
                                    class="w-full min-h-[44px] text-sm rounded-lg border py-2.5 px-3 transition-colors duration-150 {{ $teamSelectDisabled ? 'bg-surface-2 text-muted cursor-not-allowed border-line' : 'bg-surface text-body' }}
                                       {{ $errors->has('team_id')
                                           ? 'border-rose-400 focus:border-rose-500 focus:ring-2 focus:ring-rose-200'
                                           : 'border-line-strong focus:border-accent-text focus:ring-2 focus:ring-accent-text/20' }}">
                                    <option value="">-- Pilih Tim Kerja --</option>
                                    @foreach ($teamsList as $team)
                                        <option value="{{ $team->id }}">
                                            {{ \App\Support\Cover::namaTimTampil($team->nama) }}{{ $team->kode ? ' (' . $team->kode . ')' : '' }}{{ !$team->aktif ? ' (nonaktif)' : '' }}
                                        </option>
                                    @endforeach
                                </select>

                                @if ($isNumberLocked)
                                    <p class="text-xs text-muted italic">Terkunci karena nomor SOP sudah ditetapkan.
                                        Bila keliru, duplikat SOP lalu perbaiki.</p>
                                @elseif ($this->isTeamLocked)
                                    <p class="text-xs text-muted italic">Terkunci ke tim kerja akun Anda.</p>
                                @endif

                                @if ($selectedTeamObj && empty($selectedTeamObj->kode))
                                    <div
                                        class="p-2.5 rounded-lg bg-warning-bg border border-[var(--warning-border)] text-xs text-warning-text font-medium flex items-start gap-2 mt-1">
                                        <x-icon name="exclamation-triangle"
                                            class="w-4 h-4 text-warning-text shrink-0 mt-0.5" />
                                        <span>Kode tim belum diatur. Nomor memakai kode bawaan
                                            {{ $defaultKodeSatker }}. Hubungi admin.</span>
                                    </div>
                                @endif

                                {{-- Baris kecil abu: Tampil di cover + tautan Ubah --}}
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted pt-0.5">
                                    <span>
                                        Tampil di cover: <strong class="font-semibold text-body">TIM KERJA
                                            {{ $coverTimDisplay !== '' ? $coverTimDisplay : '—' }}</strong>
                                    </span>
                                    <button type="button" wire:click="toggleEditCoverTim"
                                        class="text-accent-text hover:underline font-semibold cursor-pointer inline-flex items-center gap-1 py-0.5">
                                        <span>{{ $showEditCoverTim ? 'Tutup' : 'Ubah' }}</span>
                                    </button>
                                </div>

                                {{-- Isian Collapse: Teks di cover --}}
                                @if ($showEditCoverTim)
                                    <div class="mt-2 p-3 rounded-xl bg-surface-2 border border-line space-y-2">
                                        <div class="flex items-center justify-between gap-2">
                                            <label for="input-teks-di-cover"
                                                class="block text-xs font-semibold text-body">
                                                Teks di cover
                                            </label>
                                            <button type="button" wire:click="resetBagianTimKerjaOtomatis"
                                                class="text-xs font-semibold text-accent-text hover:underline cursor-pointer">
                                                Kembalikan otomatis
                                            </button>
                                        </div>
                                        <input id="input-teks-di-cover" type="text"
                                            wire:model.blur="bagian_tim_kerja"
                                            placeholder="Contoh: Statistik Sosial"
                                            class="w-full min-h-[44px] text-sm rounded-lg border py-2 px-3 bg-surface text-body border-line-strong focus:border-accent-text focus:ring-2 focus:ring-accent-text/20">
                                    </div>
                                @endif
                            </x-field>
                        @else
                            <x-field label="Tim Kerja" for="input-tim-kerja-inovasi" :required="true"
                                hint="Ketik nama tim kerja atau inisiator pemrakarsa inovasi." :error="$errors->first('bagian_tim_kerja')">
                                <input id="input-tim-kerja-inovasi" type="text"
                                    wire:model.blur="bagian_tim_kerja"
                                    placeholder="Contoh: Humas & Protokol"
                                    class="w-full min-h-[44px] text-sm rounded-lg border py-2 px-3 transition-colors duration-150 text-body
                                       {{ $errors->has('bagian_tim_kerja')
                                           ? 'border-rose-400 focus:border-rose-500 focus:ring-2 focus:ring-rose-200 bg-danger-bg'
                                           : 'border-line-strong focus:border-accent-text focus:ring-2 focus:ring-accent-text/20 bg-surface' }}">
                            </x-field>

                            @if (!$this->isTeamLocked)
                                <x-field label="Tim Pemilik (Opsional)" for="select-owner-team-id"
                                    hint="Menentukan akun tim yang berhak mengakses SOP Inovasi ini (nomor SOP tetap kode satker).">
                                    <select id="select-owner-team-id" wire:model.live="owner_team_id"
                                        class="w-full min-h-[44px] text-sm rounded-lg border py-2.5 px-3 bg-surface text-body border-line-strong focus:border-accent-text focus:ring-2 focus:ring-accent-text/20">
                                        <option value="">-- Tidak terikat akun tim (Admin/Pimpinan saja) --
                                        </option>
                                        @foreach ($teamsList as $team)
                                            <option value="{{ $team->id }}">
                                                {{ \App\Support\Cover::namaTimTampil($team->nama) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </x-field>
                            @endif
                        @endif

                        {{-- ── 3. NAMA SOP ── --}}
                        <x-field label="Nama SOP" for="input-nama-sop" :required="true" :error="$errors->first('nama_sop')">
                            <input id="input-nama-sop" type="text" wire:model.live.debounce.800ms="nama_sop"
                                placeholder="Contoh: Penyusunan Publikasi Kabupaten Bangka Barat Dalam Angka"
                                class="w-full min-h-[44px] text-sm rounded-lg border py-2 px-3 transition-colors duration-150 text-body
                                   {{ $errors->has('nama_sop')
                                       ? 'border-rose-400 focus:border-rose-500 focus:ring-2 focus:ring-rose-200 bg-danger-bg'
                                       : 'border-line-strong focus:border-accent-text focus:ring-2 focus:ring-accent-text/20 bg-surface' }}">
                            @if (mb_strlen(trim((string) $nama_sop)) > 220)
                                <div role="status"
                                    class="p-2.5 rounded-lg bg-warning-bg border border-[var(--warning-border)] text-xs text-warning-text font-medium flex items-start gap-2 mt-1">
                                    <x-icon name="exclamation-triangle"
                                        class="w-4 h-4 text-warning-text shrink-0 mt-0.5" />
                                    <span>Nama SOP terlalu panjang untuk cover, sebaiknya diringkas</span>
                                </div>
                            @endif
                        </x-field>
                    </x-form-section>

                    {{-- KARTU 2: TANGGAL --}}
                    <x-form-section title="Tanggal" subtitle="Tanggal pembuatan, revisi, dan efektif berlakunya SOP"
                        accent="blue">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                            {{-- Tgl Pembuatan --}}
                            <x-field label="Tgl Pembuatan" for="input-tgl-pembuatan" :required="true"
                                :error="$errors->first('tgl_pembuatan')">
                                <input id="input-tgl-pembuatan" type="date"
                                    wire:model.change="tgl_pembuatan"
                                    class="w-full min-h-[44px] text-xs rounded-lg border py-2 px-2.5 transition-colors duration-150 text-body
                                       {{ $errors->has('tgl_pembuatan')
                                           ? 'border-rose-400 focus:border-rose-500 focus:ring-2 focus:ring-rose-200 bg-danger-bg'
                                           : 'border-line-strong focus:border-accent-text focus:ring-2 focus:ring-accent-text/20 bg-surface' }}">
                            </x-field>

                            {{-- Tgl Revisi (Opsional, tanpa tanda bintang) --}}
                            <x-field label="Tgl Revisi" for="input-tgl-revisi" :required="false" :error="$errors->first('tgl_revisi')">
                                <input id="input-tgl-revisi" type="date"
                                    wire:model.change="tgl_revisi"
                                    class="w-full min-h-[44px] text-xs rounded-lg border py-2 px-2.5 transition-colors duration-150 text-body
                                       {{ $errors->has('tgl_revisi')
                                           ? 'border-rose-400 focus:border-rose-500 focus:ring-2 focus:ring-rose-200 bg-danger-bg'
                                           : 'border-line-strong focus:border-accent-text focus:ring-2 focus:ring-accent-text/20 bg-surface' }}">
                            </x-field>

                            {{-- Tgl Efektif --}}
                            <x-field label="Tgl Efektif" for="input-tgl-efektif" :required="true"
                                :error="$errors->first('tgl_efektif')">
                                <input id="input-tgl-efektif" type="date"
                                    wire:model.change="tgl_efektif"
                                    class="w-full min-h-[44px] text-xs rounded-lg border py-2 px-2.5 transition-colors duration-150 text-body
                                       {{ $errors->has('tgl_efektif')
                                           ? 'border-rose-400 focus:border-rose-500 focus:ring-2 focus:ring-rose-200 bg-danger-bg'
                                           : 'border-line-strong focus:border-accent-text focus:ring-2 focus:ring-accent-text/20 bg-surface' }}">
                            </x-field>
                        </div>
                    </x-form-section>

                    {{-- KARTU 3: NOMOR SOP --}}
                    <x-form-section title="Nomor SOP" badge="Otomatis"
                        subtitle="Pengaturan revisi sebelumnya, tahun nomor, dan rincian bagian nomor SOP"
                        accent="blue">
                        {{-- 1. Pertanyaan: Apakah SOP ini sudah pernah direvisi sebelumnya? --}}
                        <x-field label="Apakah SOP ini sudah pernah direvisi sebelumnya?" :required="false"
                            hint="Pilih 'Belum pernah' untuk SOP baru (nomor revisi 0)." :error="$errors->first('revisi_dasar')">
                            <x-segmented :options="['belum' => 'Belum pernah', 'sudah' => 'Sudah pernah']" :selected="$pernah_revisi" action="selectPernahRevisi"
                                :disabled="$isNumberLocked" />

                            @if ($pernah_revisi === 'sudah')
                                <div class="pt-1.5 flex flex-wrap items-center gap-2.5">
                                    <label for="input-revisi-dasar" class="text-xs font-semibold text-body">
                                        Sudah direvisi berapa kali? <span class="text-danger-text">*</span>
                                    </label>
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" wire:click="decrementRevisiDasar"
                                            @if ($isNumberLocked) disabled @endif
                                            aria-label="Kurangi jumlah revisi"
                                            class="min-h-[34px] min-w-[34px] px-2 rounded-lg border border-line-strong bg-surface text-body hover:bg-surface-2 font-bold text-sm transition-colors {{ $isNumberLocked ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}">
                                            &minus;
                                        </button>
                                        <input type="number" id="input-revisi-dasar" min="1" max="99"
                                            step="1" wire:model.live.debounce.800ms="revisi_dasar"
                                            @if ($isNumberLocked) readonly disabled @endif
                                            class="w-14 min-h-[34px] text-center text-xs font-bold rounded-lg border border-line-strong py-1 px-1.5 tabular-nums focus:border-accent-text focus:ring-2 focus:ring-accent-text/20 {{ $isNumberLocked ? 'bg-surface-2 text-muted cursor-not-allowed' : 'bg-surface text-body' }}">
                                        <button type="button" wire:click="incrementRevisiDasar"
                                            @if ($isNumberLocked) disabled @endif
                                            aria-label="Tambah jumlah revisi"
                                            class="min-h-[34px] min-w-[34px] px-2 rounded-lg border border-line-strong bg-surface text-body hover:bg-surface-2 font-bold text-sm transition-colors {{ $isNumberLocked ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}">
                                            +
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </x-field>

                        {{-- 2. Tahun pada nomor SOP (sebaris horizontal agar tidak kosong di kanan) --}}
                        <div class="pt-1 border-t border-line space-y-1">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <label for="input-nomor-tahun" class="block text-sm font-semibold text-body">
                                        <span>Tahun pada nomor SOP</span>
                                    </label>
                                    <p class="text-xs text-muted mt-0.5 leading-relaxed">
                                        {{ $isNumberLocked ? 'Terkunci karena nomor SOP sudah ditetapkan. Bila keliru, duplikat SOP lalu perbaiki.' : 'Mengikuti Tgl Pembuatan. Bisa diubah bila SOP ini milik tahun lain.' }}
                                    </p>
                                </div>

                                <div class="flex flex-col items-end gap-1 shrink-0">
                                    <input type="number" id="input-nomor-tahun" min="2000"
                                        max="{{ (int) now('Asia/Jakarta')->format('Y') + 1 }}" step="1"
                                        wire:model.live.debounce.800ms="nomor_tahun"
                                        @if ($isNumberLocked) readonly disabled @endif
                                        class="w-[104px] min-h-[38px] text-center text-sm font-semibold rounded-lg border py-1.5 px-2.5 tabular-nums {{ $isNumberLocked ? 'bg-surface-2 text-muted cursor-not-allowed border-line' : 'bg-surface text-body border-line-strong focus:border-accent-text focus:ring-2 focus:ring-accent-text/20' }}">

                                    @if ($nomorTahunEditedManually && !$isNumberLocked)
                                        <button type="button" wire:click="resetNomorTahunToDate"
                                            class="text-[11px] font-semibold text-accent-text hover:underline cursor-pointer">
                                            Ikuti tanggal lagi
                                        </button>
                                    @endif
                                </div>
                            </div>

                            @error('nomor_tahun')
                                <p class="text-xs text-danger-text font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- 3. Nomor Urut SOP (Otomatis atau Isi Manual) --}}
                        <div class="pt-1 border-t border-line space-y-2.5">
                            <x-field label="Nomor Urut SOP" :required="false"
                                hint="Pilih 'Otomatis' untuk SOP baru atau bila belum tahu nomor urutnya; pilih 'Isi Manual' untuk SOP lama yang sudah bernomor."
                                :error="$errors->first('nomor_urut')">
                                <x-segmented :options="['otomatis' => 'Otomatis', 'manual' => 'Isi Manual']" :selected="$mode_nomor_urut" action="selectModeNomorUrut"
                                    :disabled="$isNumberLocked" />

                                @if ($mode_nomor_urut === 'manual')
                                    <div class="pt-2 space-y-2">
                                        <div class="flex flex-wrap items-center gap-3">
                                            <label for="input-nomor-urut" class="text-xs font-semibold text-body">
                                                Masukkan nomor urut (1&ndash;999): <span
                                                    class="text-danger-text">*</span>
                                            </label>
                                            <input type="number" id="input-nomor-urut" min="1"
                                                max="999" step="1"
                                                wire:model.live.debounce.800ms="nomor_urut" placeholder="Mis. 5"
                                                @if ($isNumberLocked) readonly disabled @endif
                                                class="w-24 min-h-[38px] text-center text-sm font-bold rounded-lg border py-1.5 px-2.5 tabular-nums focus:border-accent-text focus:ring-2 focus:ring-accent-text/20 {{ $isNumberLocked ? 'bg-surface-2 text-muted cursor-not-allowed border-line' : ($errors->has('nomor_urut') ? 'border-danger-border bg-danger-bg text-danger-text' : 'bg-surface text-body border-line-strong') }}">
                                        </div>

                                        @if ($usedNumbersInfo)
                                            <div
                                                class="p-2.5 rounded-lg bg-surface-2 border border-line text-xs text-muted leading-relaxed">
                                                @if (!empty($usedNumbersInfo['used']))
                                                    <span>
                                                        Sudah terpakai
                                                        ({{ $usedNumbersInfo['kode'] }}/{{ $usedNumbersInfo['tahun'] }}):
                                                        <strong
                                                            class="text-body font-mono tabular-nums">{{ implode(', ', array_map(fn($n) => str_pad((string) $n, 2, '0', STR_PAD_LEFT), $usedNumbersInfo['used'])) }}</strong>.
                                                    </span>
                                                @else
                                                    <span>
                                                        Belum ada nomor urut terpakai untuk
                                                        {{ $usedNumbersInfo['kode'] }}/{{ $usedNumbersInfo['tahun'] }}.
                                                    </span>
                                                @endif
                                                <span class="ml-1">
                                                    Nomor otomatis berikutnya:
                                                    <strong
                                                        class="text-accent-text font-mono tabular-nums">{{ str_pad((string) $usedNumbersInfo['next_auto'], 2, '0', STR_PAD_LEFT) }}</strong>.
                                                </span>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </x-field>
                        </div>

                        @if ($isNumberLocked)
                            <p class="text-xs text-muted italic">Terkunci karena nomor SOP sudah ditetapkan. Bila
                                keliru, duplikat SOP lalu perbaiki.</p>
                        @endif

                        {{-- 4. Nomor SOP terpecah per segmen di paling bawah kartu Nomor SOP --}}
                        <x-result-field :label="$mode_nomor_urut === 'manual' ? 'Nomor SOP (manual)' : 'Nomor SOP (otomatis)'" :value="$previewNomorSop" :badge="null" :kodeLabel="$kategori === 'inovasi' ? 'Kode satker' : 'Kode tim'"
                            :hint="$mode_nomor_urut === 'manual' ? 'Nomor urut mengikuti isian manual Anda saat difinalkan.' : 'Nomor urut ditetapkan otomatis saat SOP difinalkan.'" />
                    </x-form-section>

                    {{-- KARTU 4: PENGESAHAN --}}
                    <x-form-section title="Pengesahan" subtitle="Pejabat yang mengesahkan dokumen SOP"
                        accent="orange">

                        {{-- Jabatan Pengesah --}}
                        <x-field label="Jabatan Pengesah" for="input-pengesah-jabatan" :required="true"
                            :error="$errors->first('pengesah_jabatan')">
                            <input id="input-pengesah-jabatan" type="text"
                                wire:model.blur="pengesah_jabatan"
                                placeholder="Contoh: Kepala BPS Kabupaten Bangka Barat"
                                class="w-full min-h-[44px] text-sm rounded-lg border py-2 px-3 transition-colors duration-150 text-body
                                   {{ $errors->has('pengesah_jabatan')
                                       ? 'border-rose-400 focus:border-rose-500 focus:ring-2 focus:ring-rose-200 bg-danger-bg'
                                       : 'border-line-strong focus:border-accent-text focus:ring-2 focus:ring-accent-text/20 bg-surface' }}">
                        </x-field>

                        {{-- Nama & NIP (Grid 2 Kolom) --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            {{-- Nama Pengesah --}}
                            <x-field label="Nama Pejabat" for="input-pengesah-nama" :required="true"
                                :error="$errors->first('pengesah_nama')">
                                <input id="input-pengesah-nama" type="text"
                                    wire:model.blur="pengesah_nama" placeholder="Nama Lengkap & Gelar"
                                    class="w-full min-h-[44px] text-sm rounded-lg border py-2 px-3 transition-colors duration-150 text-body
                                       {{ $errors->has('pengesah_nama')
                                           ? 'border-rose-400 focus:border-rose-500 focus:ring-2 focus:ring-rose-200 bg-danger-bg'
                                           : 'border-line-strong focus:border-accent-text focus:ring-2 focus:ring-accent-text/20 bg-surface' }}">
                            </x-field>

                            {{-- NIP Pengesah --}}
                            <x-field label="NIP Pejabat" for="input-pengesah-nip" :required="true"
                                :error="$errors->first('pengesah_nip')">
                                <input id="input-pengesah-nip" type="text"
                                    wire:model.blur="pengesah_nip"
                                    placeholder="Contoh: 19800101 200501 1 001"
                                    class="w-full min-h-[44px] text-sm rounded-lg border py-2 px-3 font-mono transition-colors duration-150 text-body
                                       {{ $errors->has('pengesah_nip')
                                           ? 'border-rose-400 focus:border-rose-500 focus:ring-2 focus:ring-rose-200 bg-danger-bg'
                                           : 'border-line-strong focus:border-accent-text focus:ring-2 focus:ring-accent-text/20 bg-surface' }}">
                            </x-field>
                        </div>
                    </x-form-section>

                    {{-- KARTU 3: ISI COVER (6 DAFTAR BERNOMOR DENGAN ACCORDION) --}}
                    <div class="card p-5 sm:p-6 space-y-4">
                        <div class="border-b border-line pb-3">
                            <h2 class="text-base font-bold text-body flex items-center gap-2">
                                <span class="w-2 h-5 bg-bps-green rounded-full"></span>
                                Isi Dokumen Cover
                            </h2>
                            <p class="text-xs text-muted mt-0.5">Enam daftar bernomor pada bagian bawah lembar
                                cover SOP</p>
                        </div>

                        {{-- Static Cards Container --}}
                        <div class="space-y-3">
                            {{-- 1. Dasar Hukum --}}
                            <div id="card-dasar_hukum" wire:key="card-dasar_hukum"
                                class="border border-line rounded-xl overflow-hidden bg-surface shadow-2xs">
                                <div class="px-4 py-3 bg-surface-2 border-b border-line">
                                    <h3 class="text-sm font-bold text-body flex items-center gap-2">
                                        <span
                                            class="w-5 h-5 rounded-md bg-surface border border-line text-accent-text text-xs flex items-center justify-center font-bold">1</span>
                                        Dasar Hukum
                                        <span class="text-xs font-normal text-muted">({{ count($dasar_hukum) }}
                                            butir)</span>
                                    </h3>
                                </div>
                                <div class="p-4 bg-surface">
                                    <x-list-input model="dasar_hukum" label="Dasar Hukum" :items="$dasar_hukum"
                                        :min-items="1"
                                        placeholder="Ketik ketentuan atau dasar hukum (mis. Perpres, Perka BPS)..."
                                        helpText="Aturan atau regulasi yang menjadi landasan pelaksanaan SOP." />
                                </div>
                            </div>

                            {{-- 2. Kualifikasi Pelaksana --}}
                            <div id="card-kualifikasi_pelaksana" wire:key="card-kualifikasi_pelaksana"
                                class="border border-line rounded-xl overflow-hidden bg-surface shadow-2xs">
                                <div class="px-4 py-3 bg-surface-2 border-b border-line">
                                    <h3 class="text-sm font-bold text-body flex items-center gap-2">
                                        <span
                                            class="w-5 h-5 rounded-md bg-surface border border-line text-accent-text text-xs flex items-center justify-center font-bold">2</span>
                                        Kualifikasi Pelaksana
                                        <span class="text-xs font-normal text-muted">(opsional)</span>
                                        <span
                                            class="text-xs font-normal text-muted">({{ count($kualifikasi_pelaksana) }}
                                            butir)</span>
                                    </h3>
                                </div>
                                <div class="p-4 bg-surface">
                                    <x-list-input model="kualifikasi_pelaksana" label="Kualifikasi Pelaksana"
                                        :items="$kualifikasi_pelaksana" :min-items="0" :optional="true" />
                                </div>
                            </div>

                            {{-- 3. Keterkaitan --}}
                            <div id="card-keterkaitan" wire:key="card-keterkaitan"
                                class="border border-line rounded-xl overflow-hidden bg-surface shadow-2xs">
                                <div class="px-4 py-3 bg-surface-2 border-b border-line">
                                    <h3 class="text-sm font-bold text-body flex items-center gap-2">
                                        <span
                                            class="w-5 h-5 rounded-md bg-surface border border-line text-accent-text text-xs flex items-center justify-center font-bold">3</span>
                                        Keterkaitan
                                        <span class="text-xs font-normal text-muted">(opsional)</span>
                                        <span class="text-xs font-normal text-muted">({{ count($keterkaitan) }}
                                            butir)</span>
                                    </h3>
                                </div>
                                <div class="p-4 bg-surface">
                                    <x-list-input model="keterkaitan" label="Keterkaitan" :items="$keterkaitan"
                                        :min-items="0" :optional="true" />
                                </div>
                            </div>

                            {{-- 4. Peralatan / Perlengkapan --}}
                            <div id="card-peralatan" wire:key="card-peralatan"
                                class="border border-line rounded-xl overflow-hidden bg-surface shadow-2xs">
                                <div class="px-4 py-3 bg-surface-2 border-b border-line">
                                    <h3 class="text-sm font-bold text-body flex items-center gap-2">
                                        <span
                                            class="w-5 h-5 rounded-md bg-surface border border-line text-accent-text text-xs flex items-center justify-center font-bold">4</span>
                                        Peralatan / Perlengkapan
                                        <span class="text-xs font-normal text-muted">(opsional)</span>
                                        <span class="text-xs font-normal text-muted">({{ count($peralatan) }}
                                            butir)</span>
                                    </h3>
                                </div>
                                <div class="p-4 bg-surface">
                                    <x-list-input model="peralatan" label="Peralatan / Perlengkapan"
                                        :items="$peralatan" :min-items="0" :optional="true" />
                                </div>
                            </div>

                            {{-- 5. Peringatan --}}
                            <div id="card-peringatan" wire:key="card-peringatan"
                                class="border border-line rounded-xl overflow-hidden bg-surface shadow-2xs">
                                <div class="px-4 py-3 bg-surface-2 border-b border-line">
                                    <h3 class="text-sm font-bold text-body flex items-center gap-2">
                                        <span
                                            class="w-5 h-5 rounded-md bg-surface border border-line text-accent-text text-xs flex items-center justify-center font-bold">5</span>
                                        Peringatan
                                        <span class="text-xs font-normal text-muted">(opsional)</span>
                                        <span class="text-xs font-normal text-muted">({{ count($peringatan) }}
                                            butir)</span>
                                    </h3>
                                </div>
                                <div class="p-4 bg-surface">
                                    <x-list-input model="peringatan" label="Peringatan" :items="$peringatan"
                                        :min-items="0" :optional="true" />
                                </div>
                            </div>

                            {{-- 6. Pencatatan dan Pendataan --}}
                            <div id="card-pencatatan_pendataan" wire:key="card-pencatatan_pendataan"
                                class="border border-line rounded-xl overflow-hidden bg-surface shadow-2xs">
                                <div class="px-4 py-3 bg-surface-2 border-b border-line">
                                    <h3 class="text-sm font-bold text-body flex items-center gap-2">
                                        <span
                                            class="w-5 h-5 rounded-md bg-surface border border-line text-accent-text text-xs flex items-center justify-center font-bold">6</span>
                                        Pencatatan dan Pendataan
                                        <span class="text-xs font-normal text-muted">(opsional)</span>
                                        <span
                                            class="text-xs font-normal text-muted">({{ count($pencatatan_pendataan) }}
                                            butir)</span>
                                    </h3>
                                </div>
                                <div class="p-4 bg-surface">
                                    <x-list-input model="pencatatan_pendataan" label="Pencatatan dan Pendataan"
                                        :items="$pencatatan_pendataan" :min-items="0" :optional="true" />
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ══════════════════════════════════════
                 LANGKAH 2: FORM PELAKSANA
            ═══════════════════════════════════════ --}}
                @elseif ($step === 2)
                    <div class="card p-5 sm:p-6 space-y-5">
                        {{-- Judul & Teks Bantu --}}
                        <div class="border-b border-line pb-4">
                            <div class="flex flex-wrap items-center justify-between gap-2.5">
                                <h2 class="text-lg font-bold text-body flex items-center gap-2 min-w-0">
                                    <span class="w-2.5 h-6 bg-accent rounded-full shrink-0"></span>
                                    <span>Siapa saja pelaksana SOP ini?</span>
                                </h2>
                                {{-- Indikator Jumlah --}}
                                <span title="{{ count($executors) }} dari maks. 8 pelaksana ideal"
                                    class="inline-flex items-center whitespace-nowrap shrink-0 tabular-nums text-xs font-semibold px-2.5 py-1 rounded-full {{ count($executors) > 8 ? 'bg-warning-bg text-warning-text border border-warning-border' : 'bg-accent-muted text-accent-text border border-accent' }}">
                                    {{ count($executors) }} / 8 pelaksana
                                </span>
                            </div>
                            <p class="text-xs text-muted mt-1.5 leading-relaxed">
                                Urutan di sini menjadi urutan kolom pada tabel SOP. Contoh: Kepala BPS, Kasubbag Umum,
                                Ketua Tim, Petugas.
                            </p>

                            {{-- Peringatan jika lebih dari 8 pelaksana --}}
                            @if (count($executors) > 8)
                                <div
                                    class="mt-3 p-3 rounded-xl bg-warning-bg border border-warning-border flex items-start gap-2.5 text-warning-text text-xs">
                                    <svg class="w-4 h-4 shrink-0 mt-0.5 text-warning-text" fill="currentColor"
                                        viewBox="0 0 20 20">
                                        <path fill-rule="evenodd"
                                            d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                            clip-rule="evenodd" />
                                    </svg>
                                    <span>Lebih dari 8 pelaksana bisa membuat tabel sulit dibaca di kertas A4. Batas
                                        maksimal sistem adalah 12 pelaksana.</span>
                                </div>
                            @endif
                        </div>

                        {{-- Saran Cepat (Chips) --}}
                        @if (!empty($suggestedExecutors))
                            <div class="bg-surface-2 rounded-xl p-3.5 border border-line space-y-2">
                                <span class="text-xs font-semibold text-muted block">Saran Cepat (klik untuk
                                    menambahkan):</span>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    @php
                                        $currentLower = array_map(
                                            fn($e) => strtolower(trim($e['nama'] ?? '')),
                                            $executors,
                                        );
                                    @endphp
                                    @foreach ($suggestedExecutors as $chip)
                                        @php
                                            $isAdded = in_array(strtolower(trim($chip)), $currentLower, true);
                                        @endphp
                                        <button type="button"
                                            wire:click="addExecutorFromChip(@js($chip))"
                                            title="{{ $chip }}"
                                            @if ($isAdded || count($executors) >= 12) disabled @endif
                                            class="w-full min-h-[36px] inline-flex items-center justify-start gap-2 px-3 py-1.5 rounded-lg text-xs font-medium text-left transition-all duration-150
                                               {{ $isAdded
                                                   ? 'bg-accent-muted text-accent-text opacity-60 cursor-default border border-accent'
                                                   : (count($executors) >= 12
                                                       ? 'bg-surface-2 text-muted opacity-50 cursor-not-allowed border border-line'
                                                       : 'bg-surface text-body hover:bg-accent-muted hover:text-accent-text hover:border-accent border border-line shadow-2xs cursor-pointer active:scale-[0.99]') }}">
                                            @if ($isAdded)
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none"
                                                    stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M4.5 12.75l6 6 9-13.5" />
                                                </svg>
                                            @else
                                                <span class="font-bold shrink-0">+</span>
                                            @endif
                                            <span class="truncate">{{ $chip }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Error Tingkat Koleksi --}}
                        @error('executors')
                            <p class="text-xs text-danger-text font-medium flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                {{ $message }}
                            </p>
                        @enderror

                        {{-- Daftar Baris Pelaksana --}}
                        <div class="space-y-3">
                            @foreach ($executors as $index => $executor)
                                @php
                                    $rowError = $errors->first('executors.' . $index . '.nama');
                                @endphp
                                <div wire:key="executor-row-{{ $index }}-{{ $executor['id'] ?? 'new' }}"
                                    class="flex items-center gap-2 p-2 rounded-xl bg-surface-2 border border-line hover:bg-surface transition-colors">
                                    {{-- Nomor Bulat --}}
                                    <div
                                        class="w-9 h-9 rounded-full bg-accent-muted text-accent-text font-bold text-xs flex items-center justify-center shrink-0 border border-accent shadow-2xs">
                                        {{ $index + 1 }}
                                    </div>

                                    {{-- Input Nama --}}
                                    <div class="flex-1 min-w-0">
                                        <input type="text"
                                            wire:model.blur="executors.{{ $index }}.nama"
                                            placeholder="Ketik nama peran/jabatan (mis. Kepala BPS)..." maxlength="40"
                                            @keydown.enter.prevent="$wire.addExecutor()"
                                            class="executor-input w-full text-sm rounded-lg border py-2.5 px-3 transition-colors duration-150 text-body
                                               {{ $rowError
                                                   ? 'border-rose-400 focus:border-rose-500 focus:ring-2 focus:ring-rose-200 bg-danger-bg'
                                                   : 'border-line-strong focus:border-accent-text focus:ring-2 focus:ring-accent-text/20 bg-surface' }}">
                                        @if ($rowError)
                                            <p
                                                class="text-xs text-danger-text mt-1 font-medium flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor"
                                                    viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd"
                                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                                        clip-rule="evenodd" />
                                                </svg>
                                                {{ $rowError }}
                                            </p>
                                        @endif
                                    </div>

                                    {{-- Tombol Naik (Ukuran sentuh min 40px) --}}
                                    <button type="button" wire:click="moveExecutorUp({{ $index }})"
                                        @if ($index === 0) disabled @endif
                                        title="{{ $index === 0 ? 'Sudah berada di paling atas' : 'Pindah urutan ke atas' }}"
                                        class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 transition-colors
                                           {{ $index === 0
                                               ? 'text-muted cursor-not-allowed opacity-30'
                                               : 'text-muted hover:text-accent-text hover:bg-accent-muted cursor-pointer border border-line bg-surface shadow-2xs' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M4.5 15.75l7.5-7.5 7.5 7.5" />
                                        </svg>
                                    </button>

                                    {{-- Tombol Turun (Ukuran sentuh min 40px) --}}
                                    <button type="button" wire:click="moveExecutorDown({{ $index }})"
                                        @if ($index === count($executors) - 1) disabled @endif
                                        title="{{ $index === count($executors) - 1 ? 'Sudah berada di paling bawah' : 'Pindah urutan ke bawah' }}"
                                        class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 transition-colors
                                           {{ $index === count($executors) - 1
                                               ? 'text-muted cursor-not-allowed opacity-30'
                                               : 'text-muted hover:text-accent-text hover:bg-accent-muted cursor-pointer border border-line bg-surface shadow-2xs' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    </button>

                                    {{-- Tombol Hapus (Ukuran sentuh min 40px) --}}
                                    <button type="button" wire:click="removeExecutor({{ $index }})"
                                        @if (count($executors) <= 1) disabled @endif
                                        title="{{ count($executors) <= 1 ? 'Minimal harus ada 1 pelaksana' : 'Hapus pelaksana ini' }}"
                                        class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 transition-colors
                                           {{ count($executors) <= 1
                                               ? 'text-muted cursor-not-allowed opacity-30'
                                               : 'text-muted hover:text-danger-text hover:bg-danger-bg cursor-pointer border border-line bg-surface shadow-2xs' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                            stroke-width="1.75" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                    </button>
                                </div>
                            @endforeach
                        </div>

                        {{-- Tombol Tambah Pelaksana Besar --}}
                        <div class="pt-2">
                            <button type="button" wire:click="addExecutor"
                                @if (count($executors) >= 12) disabled @endif
                                class="w-full min-h-[44px] py-2.5 px-4 rounded-xl border-2 border-dashed font-semibold text-sm flex items-center justify-center gap-2 transition-all
                                   {{ count($executors) >= 12
                                       ? 'border-line text-muted bg-surface-2 cursor-not-allowed opacity-60'
                                       : 'border-accent text-accent-text bg-accent-muted/40 hover:bg-accent-muted hover:border-accent-text cursor-pointer active:scale-99' }}">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                <span>+ Tambah Pelaksana</span>
                            </button>
                            @if (count($executors) >= 12)
                                <p class="text-xs text-muted text-center mt-1.5">Batas maksimal 12 pelaksana telah
                                    tercapai.</p>
                            @else
                                <p class="text-xs text-muted text-center mt-1.5">Tekan <strong>Enter</strong> di
                                    input untuk langsung menambah baris baru</p>
                            @endif
                        </div>
                    </div>

                    {{-- ══════════════════════════════════════
                 LANGKAH 3: FORM AKTIVITAS & FLOWCHART
            ═══════════════════════════════════════ --}}
                @elseif ($step === 3)
                    <div class="space-y-5">
                        {{-- Judul & Teks Bantu --}}
                        <div class="card p-5 sm:p-6 space-y-4">
                            <div class="border-b border-line pb-3 flex items-start justify-between gap-3">
                                <div>
                                    <h2 class="text-base sm:text-lg font-bold text-body flex items-center gap-2">
                                        <span class="w-2.5 h-6 bg-accent rounded-full"></span>
                                        Aktivitas & Flowchart SOP
                                    </h2>
                                    <p class="text-xs text-muted mt-1 leading-relaxed">
                                        Susun urutan aktivitas, pilih pelaksana, tentukan bentuk simbol diagram alir,
                                        dan lengkapi mutu baku untuk setiap langkah.
                                    </p>
                                </div>
                                <span
                                    class="text-xs font-semibold px-2.5 py-1 rounded-full bg-accent-muted text-accent-text border border-accent shrink-0">
                                    {{ count($activities) }} Aktivitas
                                </span>
                            </div>

                            {{-- Status Indikator Mulai & Selesai --}}
                            @php
                                $startCount = collect($activities)->where('shape', 'start')->count();
                                $endCount = collect($activities)->where('shape', 'end')->count();
                            @endphp
                            <div class="flex flex-wrap items-center gap-2 pt-1 text-xs">
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg font-medium border {{ $startCount === 1 ? 'bg-success-bg text-success-text border-success-border' : 'bg-danger-bg text-danger-text border-danger-border' }}">
                                    @if ($startCount === 1)
                                        <svg class="w-3.5 h-3.5 text-success-text" fill="none"
                                            stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                        <span>1 Aktivitas Mulai</span>
                                    @else
                                        <svg class="w-3.5 h-3.5 text-danger-text" fill="currentColor"
                                            viewBox="0 0 20 20">
                                            <path fill-rule="evenodd"
                                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                                clip-rule="evenodd" />
                                        </svg>
                                        <span>{{ $startCount }} Mulai (wajib tepat 1)</span>
                                    @endif
                                </span>

                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg font-medium border {{ $endCount >= 1 ? 'bg-success-bg text-success-text border-success-border' : 'bg-danger-bg text-danger-text border-danger-border' }}">
                                    @if ($endCount >= 1)
                                        <svg class="w-3.5 h-3.5 text-success-text" fill="none"
                                            stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                        <span>{{ $endCount }} Aktivitas Selesai</span>
                                    @else
                                        <svg class="w-3.5 h-3.5 text-danger-text" fill="currentColor"
                                            viewBox="0 0 20 20">
                                            <path fill-rule="evenodd"
                                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                                clip-rule="evenodd" />
                                        </svg>
                                        <span>0 Selesai (minimal 1)</span>
                                    @endif
                                </span>
                            </div>
                        </div>

                        {{-- Warning Alur (Non-blocking Warnings) --}}
                        @if (!empty($activityWarnings))
                            <div class="p-4 rounded-xl bg-warning-bg border border-warning-border space-y-2">
                                <div class="flex items-center gap-2 text-warning-text font-bold text-xs">
                                    <svg class="w-4 h-4 text-warning-text shrink-0" fill="currentColor"
                                        viewBox="0 0 20 20">
                                        <path fill-rule="evenodd"
                                            d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                            clip-rule="evenodd" />
                                    </svg>
                                    <span>Peringatan Struktur Alur Flowchart:</span>
                                </div>
                                <ul class="text-xs text-warning-text list-disc list-inside space-y-1">
                                    @foreach ($activityWarnings as $warning)
                                        <li>{{ $warning }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        {{-- Alert Referensi Dihapus --}}
                        @if ($activityReferenceWarning)
                            <div
                                class="p-3.5 rounded-xl bg-accent-muted border border-accent flex items-start justify-between gap-3 text-xs text-accent-text">
                                <div class="flex items-start gap-2">
                                    <svg class="w-4 h-4 text-accent-text shrink-0 mt-0.5" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>{{ $activityReferenceWarning }}</span>
                                </div>
                                <button type="button" wire:click="$set('activityReferenceWarning', null)"
                                    class="text-accent-text hover:opacity-80">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        @endif

                        {{-- Error Koleksi Aktivitas --}}
                        @error('activities')
                            <div
                                class="p-3.5 rounded-xl bg-danger-bg border border-danger-border flex items-center gap-2 text-xs text-danger-text font-semibold">
                                <svg class="w-4 h-4 shrink-0 text-danger-text" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                <span>{{ $message }}</span>
                            </div>
                        @enderror

                        {{-- Tombol Isi Contoh (hanya bila aktivitas masih kosong/awal) --}}
                        @if ($canFillSampleActivities)
                            <div
                                class="p-4 rounded-2xl bg-surface-2 border border-accent flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-xs">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-10 h-10 rounded-xl bg-accent text-on-accent flex items-center justify-center shrink-0 shadow-xs">
                                        <x-icon name="sparkles" class="w-5 h-5" />
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-bold text-body">Panduan Cepat Aktivitas</h4>
                                        <p class="text-xs text-muted">
                                            Ingin melihat alur siap pakai? Klik tombol di samping untuk menyisipkan 3
                                            langkah contoh (Mulai &rarr; Proses &rarr; Selesai).
                                        </p>
                                    </div>
                                </div>
                                <button type="button" wire:click="fillSampleActivities"
                                    class="btn-primary min-h-[44px] rounded-xl text-xs sm:text-sm font-bold shrink-0 cursor-pointer">
                                    <x-icon name="sparkles" class="w-4 h-4" />
                                    <span>Isi Contoh</span>
                                </button>
                            </div>
                        @endif

                        {{-- Daftar Kartu Aktivitas --}}
                        <div class="space-y-4">
                            @foreach ($activities as $index => $act)
                                @php
                                    $cardOpen = $openCardIndex === $index;
                                    $hasRowError = $errors->has("activities.{$index}.*");
                                    $shape = $act['shape'] ?? 'process';
                                    $assignedExec = collect($executors)->firstWhere('id', $act['executor_id']);
                                @endphp

                                <div id="activity-card-{{ $index }}"
                                    wire:key="activity-card-{{ $act['id'] ?? $act['temp_id'] }}"
                                    class="border rounded-2xl bg-surface transition-all duration-200 shadow-2xs overflow-hidden
                                       {{ $hasRowError
                                           ? 'border-rose-400 ring-2 ring-danger-bg'
                                           : ($cardOpen
                                               ? 'border-accent shadow-md ring-1 ring-accent'
                                               : 'border-line hover:border-line-strong') }}">
                                    {{-- ── HEADER KARTU (RINGKASAN & AKSI CEPAT) ── --}}
                                    <div wire:click="toggleCard({{ $index }})"
                                        class="p-3.5 sm:p-4 flex items-center justify-between gap-2.5 cursor-pointer select-none transition-colors
                                           {{ $cardOpen ? 'bg-surface-2 border-b border-line' : 'bg-surface-2/70 hover:bg-surface-2' }}">
                                        {{-- Kiri: Nomor, Bentuk, Pelaksana, Uraian Singkat --}}
                                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                            {{-- Nomor Bulat --}}
                                            <div
                                                class="w-7 h-7 rounded-full font-bold text-xs flex items-center justify-center shrink-0 shadow-2xs
                                                    {{ $hasRowError
                                                        ? 'bg-danger-bg text-danger-text border border-danger-border'
                                                        : ($cardOpen
                                                            ? 'bg-accent text-on-accent'
                                                            : 'bg-accent-muted text-accent-text border border-accent') }}">
                                                {{ $index + 1 }}
                                            </div>

                                            {{-- Badge Bentuk --}}
                                            @if ($shape === 'start')
                                                <span
                                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-success-bg text-success-text border border-success-border shrink-0">
                                                    Mulai
                                                </span>
                                            @elseif ($shape === 'end')
                                                <span
                                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-bg text-purple-text border border-purple-border shrink-0">
                                                    Selesai
                                                </span>
                                            @elseif ($shape === 'decision')
                                                <span
                                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-warning-bg text-warning-text border border-warning-border shrink-0">
                                                    Keputusan
                                                </span>
                                            @else
                                                <span
                                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-accent-muted text-accent-text border border-accent shrink-0">
                                                    Proses
                                                </span>
                                            @endif

                                            {{-- Badge Pelaksana --}}
                                            @if ($assignedExec && !empty($assignedExec['nama']))
                                                <span
                                                    class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-surface text-body border border-line shrink-0 max-w-[120px] truncate">
                                                    {{ $assignedExec['nama'] }}
                                                </span>
                                            @else
                                                <span
                                                    class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-danger-bg text-danger-text border border-danger-border shrink-0">
                                                    Pilih Pelaksana
                                                </span>
                                            @endif

                                            {{-- Ringkasan Uraian (60 karakter) --}}
                                            <span class="text-xs text-muted truncate min-w-0 flex-1 font-medium">
                                                {{ !empty($act['uraian']) ? Str::limit($act['uraian'], 60) : '(Belum ada uraian aktivitas...)' }}
                                            </span>
                                        </div>

                                        {{-- Kanan: Aksi Cepat (Naik, Turun, Duplikat, Hapus, Toggle) --}}
                                        <div class="flex items-center gap-1 shrink-0" @click.stop>
                                            {{-- Naik --}}
                                            <button type="button"
                                                wire:click.stop="moveActivityUp({{ $index }})"
                                                @if ($index === 0) disabled @endif
                                                title="Pindah ke atas"
                                                class="w-7 h-7 rounded-lg flex items-center justify-center transition-colors
                                                   {{ $index === 0 ? 'text-muted opacity-30 cursor-not-allowed' : 'text-muted hover:text-accent-text hover:bg-accent-muted cursor-pointer' }}">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                                    stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M4.5 15.75l7.5-7.5 7.5 7.5" />
                                                </svg>
                                            </button>

                                            {{-- Turun --}}
                                            <button type="button"
                                                wire:click.stop="moveActivityDown({{ $index }})"
                                                @if ($index === count($activities) - 1) disabled @endif
                                                title="Pindah ke bawah"
                                                class="w-7 h-7 rounded-lg flex items-center justify-center transition-colors
                                                   {{ $index === count($activities) - 1 ? 'text-muted opacity-30 cursor-not-allowed' : 'text-muted hover:text-accent-text hover:bg-accent-muted cursor-pointer' }}">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                                    stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                                </svg>
                                            </button>

                                            {{-- Duplikat --}}
                                            <button type="button"
                                                wire:click.stop="duplicateActivity({{ $index }})"
                                                title="Duplikat aktivitas ini"
                                                class="w-7 h-7 rounded-lg flex items-center justify-center text-muted hover:text-accent-text hover:bg-accent-muted cursor-pointer transition-colors">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                                    stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M15.75 17.25v2.25A2.25 2.25 0 0113.5 21.75h-7.5A2.25 2.25 0 013.75 19.5V7.5a2.25 2.25 0 012.25-2.25h2.25m3 0h7.5A2.25 2.25 0 0121 7.5v12a2.25 2.25 0 01-2.25 2.25h-7.5a2.25 2.25 0 01-2.25-2.25V7.5" />
                                                </svg>
                                            </button>

                                            {{-- Hapus --}}
                                            <button type="button"
                                                wire:click.stop="confirmDeleteActivity({{ $index }})"
                                                @if (count($activities) <= 1) disabled @endif
                                                title="Hapus aktivitas"
                                                class="w-7 h-7 rounded-lg flex items-center justify-center transition-colors
                                                   {{ count($activities) <= 1 ? 'text-muted opacity-30 cursor-not-allowed' : 'text-muted hover:text-danger-text hover:bg-danger-bg cursor-pointer' }}">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                                    stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                </svg>
                                            </button>

                                            {{-- Toggle Icon --}}
                                            <button type="button" wire:click.stop="toggleCard({{ $index }})"
                                                class="w-7 h-7 rounded-lg flex items-center justify-center text-muted hover:bg-surface cursor-pointer transition-transform duration-200"
                                                :class="{{ $cardOpen ? "'rotate-180'" : "''" }}">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                    stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>

                                    {{-- ── BADAN KARTU TERBUKA ── --}}
                                    @if ($cardOpen)
                                        <div class="p-4 sm:p-5 space-y-5 bg-surface">
                                            {{-- 1. Uraian Aktivitas --}}
                                            <div class="space-y-1.5">
                                                <div class="flex items-center justify-between">
                                                    <label class="block text-xs font-bold text-body">
                                                        Uraian Aktivitas <span class="text-danger-text">*</span>
                                                    </label>
                                                    <span class="text-[11px] text-muted">Jelaskan kegiatan secara
                                                        jelas & ringkas</span>
                                                </div>
                                                <textarea x-data x-init="$el.style.height = 'auto';
                                                $el.style.height = ($el.scrollHeight + 4) + 'px'"
                                                    @input="$el.style.height = 'auto'; $el.style.height = ($el.scrollHeight + 4) + 'px'"
                                                    wire:model.blur="activities.{{ $index }}.uraian" rows="2"
                                                    placeholder="Contoh: Mengisi dan menandatangani formulir pengajuan cuti..."
                                                    class="w-full text-sm rounded-lg border py-2.5 px-3 transition-colors duration-150 resize-none text-body
                                                       {{ $errors->has("activities.{$index}.uraian")
                                                           ? 'border-rose-400 focus:border-rose-500 focus:ring-2 focus:ring-rose-200 bg-danger-bg'
                                                           : 'border-line-strong focus:border-accent-text focus:ring-2 focus:ring-accent-text/20 bg-surface' }}"></textarea>
                                                @error("activities.{$index}.uraian")
                                                    <p
                                                        class="text-xs text-danger-text font-medium flex items-center gap-1">
                                                        <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor"
                                                            viewBox="0 0 20 20">
                                                            <path fill-rule="evenodd"
                                                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                                                clip-rule="evenodd" />
                                                        </svg>
                                                        {{ $message }}
                                                    </p>
                                                @enderror
                                            </div>

                                            {{-- 2. Pilihan Pelaksana --}}
                                            <div class="space-y-2">
                                                <div class="flex items-center justify-between">
                                                    <label class="block text-xs font-bold text-body">
                                                        Pelaksana Penanggung Jawab <span
                                                            class="text-danger-text">*</span>
                                                    </label>
                                                    <span class="text-[11px] text-muted">Pilih satu peran
                                                        pelaksana</span>
                                                </div>
                                                <div class="flex flex-wrap gap-2">
                                                    @foreach ($executors as $exec)
                                                        @php
                                                            $isSelected = $act['executor_id'] == ($exec['id'] ?? null);
                                                        @endphp
                                                        <button type="button"
                                                            wire:click="$set('activities.{{ $index }}.executor_id', {{ $exec['id'] ?? 'null' }})"
                                                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-150 cursor-pointer flex items-center gap-1.5
                                                               {{ $isSelected
                                                                   ? 'bg-accent text-on-accent shadow-sm ring-2 ring-accent-muted'
                                                                   : 'bg-surface-2 text-body hover:bg-accent-muted hover:text-accent-text border border-line-strong' }}">
                                                            @if ($isSelected)
                                                                <svg class="w-3.5 h-3.5 text-on-accent" fill="none"
                                                                    stroke="currentColor" stroke-width="2.5"
                                                                    viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round"
                                                                        stroke-linejoin="round"
                                                                        d="M4.5 12.75l6 6 9-13.5" />
                                                                </svg>
                                                            @endif
                                                            {{ $exec['nama'] ?: 'Pelaksana ' . $loop->iteration }}
                                                        </button>
                                                    @endforeach
                                                </div>
                                                @error("activities.{$index}.executor_id")
                                                    <p
                                                        class="text-xs text-danger-text font-medium flex items-center gap-1">
                                                        <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor"
                                                            viewBox="0 0 20 20">
                                                            <path fill-rule="evenodd"
                                                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                                                clip-rule="evenodd" />
                                                        </svg>
                                                        {{ $message }}
                                                    </p>
                                                @enderror
                                            </div>

                                            {{-- 3. Bentuk Simbol Flowchart --}}
                                            <div class="space-y-2">
                                                <label class="block text-xs font-bold text-body">
                                                    Bentuk Simbol Flowchart <span class="text-danger-text">*</span>
                                                </label>
                                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                                    {{-- Mulai --}}
                                                    <button type="button"
                                                        wire:click="$set('activities.{{ $index }}.shape', 'start')"
                                                        class="p-2.5 rounded-xl border text-center transition-all cursor-pointer flex flex-col items-center gap-1.5
                                                           {{ $shape === 'start'
                                                               ? 'border-success-border bg-success-bg text-success-text ring-2 ring-success-border'
                                                               : 'border-line bg-surface hover:bg-surface-2 text-body' }}">
                                                        <svg class="w-10 h-5" viewBox="0 0 40 20">
                                                            <rect x="2" y="2" width="36" height="16"
                                                                rx="8" fill="var(--surface)"
                                                                stroke="currentColor" stroke-width="1.8" />
                                                        </svg>
                                                        <span class="text-xs font-bold">Mulai</span>
                                                        <span class="text-[10px] text-muted">Awal prosedur</span>
                                                    </button>

                                                    {{-- Proses --}}
                                                    <button type="button"
                                                        wire:click="$set('activities.{{ $index }}.shape', 'process')"
                                                        class="p-2.5 rounded-xl border text-center transition-all cursor-pointer flex flex-col items-center gap-1.5
                                                           {{ $shape === 'process'
                                                               ? 'border-accent bg-accent-muted text-accent-text ring-2 ring-accent'
                                                               : 'border-line bg-surface hover:bg-surface-2 text-body' }}">
                                                        <svg class="w-10 h-5" viewBox="0 0 40 20">
                                                            <rect x="2" y="2" width="36" height="16"
                                                                rx="1.5" fill="var(--surface)"
                                                                stroke="currentColor" stroke-width="1.8" />
                                                        </svg>
                                                        <span class="text-xs font-bold">Proses</span>
                                                        <span class="text-[10px] text-muted">Tugas /
                                                            kegiatan</span>
                                                    </button>

                                                    {{-- Keputusan --}}
                                                    <button type="button"
                                                        wire:click="$set('activities.{{ $index }}.shape', 'decision')"
                                                        class="p-2.5 rounded-xl border text-center transition-all cursor-pointer flex flex-col items-center gap-1.5
                                                           {{ $shape === 'decision'
                                                               ? 'border-warning-border bg-warning-bg text-warning-text ring-2 ring-warning-border'
                                                               : 'border-line bg-surface hover:bg-surface-2 text-body' }}">
                                                        <svg class="w-10 h-5" viewBox="0 0 40 20">
                                                            <polygon points="20,2 38,10 20,18 2,10"
                                                                fill="var(--surface)" stroke="currentColor"
                                                                stroke-width="1.8" />
                                                        </svg>
                                                        <span class="text-xs font-bold">Keputusan</span>
                                                        <span class="text-[10px] text-muted">Percabangan</span>
                                                    </button>

                                                    {{-- Selesai --}}
                                                    <button type="button"
                                                        wire:click="$set('activities.{{ $index }}.shape', 'end')"
                                                        class="p-2.5 rounded-xl border text-center transition-all cursor-pointer flex flex-col items-center gap-1.5
                                                           {{ $shape === 'end'
                                                               ? 'border-purple-border bg-purple-bg text-purple-text ring-2 ring-purple-border'
                                                               : 'border-line bg-surface hover:bg-surface-2 text-body' }}">
                                                        <svg class="w-10 h-5" viewBox="0 0 40 20">
                                                            <rect x="2" y="2" width="36" height="16"
                                                                rx="8" fill="var(--surface)"
                                                                stroke="currentColor" stroke-width="1.8" />
                                                        </svg>
                                                        <span class="text-xs font-bold">Selesai</span>
                                                        <span class="text-[10px] text-muted">Akhir prosedur</span>
                                                    </button>
                                                </div>
                                            </div>

                                            {{-- 4. Alur Lanjut ke (Branching / Next Target) --}}
                                            <div class="p-3.5 rounded-xl bg-surface-2 border border-line space-y-3">
                                                @if ($shape === 'decision')
                                                    <div class="space-y-1">
                                                        <span class="text-xs font-bold text-body block">Percabangan
                                                            Kondisi (Ya / Tidak):</span>
                                                        <p class="text-[11px] text-muted leading-normal">
                                                            Tentukan aktivitas tujuan untuk kondisi Ya dan kondisi
                                                            Tidak. Kedua tujuan harus berbeda.
                                                        </p>
                                                    </div>

                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                                        {{-- Jika YA --}}
                                                        <div class="space-y-1">
                                                            <label
                                                                class="block text-xs font-semibold text-success-text flex items-center gap-1">
                                                                <span
                                                                    class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                                                Jika YA lanjut ke: <span
                                                                    class="text-danger-text">*</span>
                                                            </label>
                                                            <select
                                                                wire:model.live="activities.{{ $index }}.yes_activity_id"
                                                                class="w-full text-xs rounded-lg border py-2 px-2.5 bg-surface text-body
                                                                   {{ $errors->has("activities.{$index}.yes_activity_id") ? 'border-rose-400 bg-danger-bg' : 'border-line-strong focus:border-accent-text' }}">
                                                                <option value="">-- Pilih Aktivitas Tujuan YA --
                                                                </option>
                                                                @foreach ($activities as $tIdx => $tAct)
                                                                    @if ($tIdx !== $index)
                                                                        <option
                                                                            value="{{ $tAct['id'] ?? $tAct['temp_id'] }}">
                                                                            No. {{ $tIdx + 1 }} -
                                                                            {{ Str::limit($tAct['uraian'] ?: '(Aktivitas ' . ($tIdx + 1) . ')', 35) }}
                                                                        </option>
                                                                    @endif
                                                                @endforeach
                                                            </select>
                                                            <button type="button"
                                                                wire:click="addActivityAndLinkBranch({{ $index }}, 'yes')"
                                                                class="inline-flex items-center gap-1 text-[11px] font-semibold text-accent-text hover:underline cursor-pointer pt-0.5">
                                                                <span>+ Buat aktivitas No. {{ $index + 2 }} &amp; hubungkan ke YA</span>
                                                            </button>
                                                            @error("activities.{$index}.yes_activity_id")
                                                                <p class="text-[11px] text-danger-text font-medium">
                                                                    {{ $message }}</p>
                                                            @enderror
                                                        </div>

                                                        {{-- Jika TIDAK --}}
                                                        <div class="space-y-1">
                                                            <label
                                                                class="block text-xs font-semibold text-warning-text flex items-center gap-1">
                                                                <span
                                                                    class="w-2 h-2 rounded-full bg-amber-500"></span>
                                                                Jika TIDAK lanjut ke: <span
                                                                    class="text-danger-text">*</span>
                                                            </label>
                                                            <select
                                                                wire:model.live="activities.{{ $index }}.no_activity_id"
                                                                class="w-full text-xs rounded-lg border py-2 px-2.5 bg-surface text-body
                                                                   {{ $errors->has("activities.{$index}.no_activity_id") ? 'border-rose-400 bg-danger-bg' : 'border-line-strong focus:border-accent-text' }}">
                                                                <option value="">-- Pilih Aktivitas Tujuan TIDAK
                                                                    --</option>
                                                                @foreach ($activities as $tIdx => $tAct)
                                                                    @if ($tIdx !== $index)
                                                                        <option
                                                                            value="{{ $tAct['id'] ?? $tAct['temp_id'] }}">
                                                                            No. {{ $tIdx + 1 }} -
                                                                            {{ Str::limit($tAct['uraian'] ?: '(Aktivitas ' . ($tIdx + 1) . ')', 35) }}
                                                                        </option>
                                                                    @endif
                                                                @endforeach
                                                            </select>
                                                            <button type="button"
                                                                wire:click="addActivityAndLinkBranch({{ $index }}, 'no')"
                                                                class="inline-flex items-center gap-1 text-[11px] font-semibold text-muted hover:text-accent-text hover:underline cursor-pointer pt-0.5">
                                                                <span>+ Buat aktivitas No. {{ $index + 2 }} &amp; hubungkan ke TIDAK</span>
                                                            </button>
                                                            @error("activities.{$index}.no_activity_id")
                                                                <p class="text-[11px] text-danger-text font-medium">
                                                                    {{ $message }}</p>
                                                            @enderror
                                                        </div>
                                                    </div>

                                                    {{-- Bagian lipat: Atur posisi garis (opsional) --}}
                                                    <div x-data="{ openSideConfig: {{ !empty($act['yes_side']) || !empty($act['no_side']) || $errors->has("activities.{$index}.yes_side") || $errors->has("activities.{$index}.no_side") ? 'true' : 'false' }} }" class="pt-2 border-t border-line">
                                                        <button type="button"
                                                            @click="openSideConfig = !openSideConfig"
                                                            class="flex items-center justify-between w-full text-left text-xs font-semibold text-muted hover:text-accent-text py-1 cursor-pointer transition-colors">
                                                            <span>Atur posisi garis (opsional)</span>
                                                            <svg class="w-3.5 h-3.5 transition-transform duration-150"
                                                                :class="openSideConfig ? 'rotate-180' : ''"
                                                                fill="none" stroke="currentColor"
                                                                stroke-width="2" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                                            </svg>
                                                        </button>

                                                        <div x-show="openSideConfig" x-cloak class="pt-2 space-y-2">
                                                            <p class="text-[11px] text-muted">
                                                                Biarkan Otomatis agar garis memilih posisi terbaik.
                                                            </p>
                                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                                <div class="space-y-1">
                                                                    <label
                                                                        class="block text-xs font-semibold text-success-text">
                                                                        Posisi garis YA
                                                                    </label>
                                                                    <select
                                                                        wire:model.live="activities.{{ $index }}.yes_side"
                                                                        class="w-full text-xs rounded-lg border py-1.5 px-2.5 bg-surface text-body
                                                                           {{ $errors->has("activities.{$index}.yes_side") ? 'border-rose-400 bg-danger-bg' : 'border-line-strong focus:border-accent-text' }}">
                                                                        <option value="">Otomatis</option>
                                                                        <option value="bawah">Bawah</option>
                                                                        <option value="kiri">Kiri</option>
                                                                        <option value="kanan">Kanan</option>
                                                                    </select>
                                                                    @error("activities.{$index}.yes_side")
                                                                        <p
                                                                            class="text-[11px] text-danger-text font-medium">
                                                                            {{ $message }}</p>
                                                                    @enderror
                                                                </div>

                                                                <div class="space-y-1">
                                                                    <label
                                                                        class="block text-xs font-semibold text-warning-text">
                                                                        Posisi garis TIDAK
                                                                    </label>
                                                                    <select
                                                                        wire:model.live="activities.{{ $index }}.no_side"
                                                                        class="w-full text-xs rounded-lg border py-1.5 px-2.5 bg-surface text-body
                                                                           {{ $errors->has("activities.{$index}.no_side") ? 'border-rose-400 bg-danger-bg' : 'border-line-strong focus:border-accent-text' }}">
                                                                        <option value="">Otomatis</option>
                                                                        <option value="bawah">Bawah</option>
                                                                        <option value="kiri">Kiri</option>
                                                                        <option value="kanan">Kanan</option>
                                                                    </select>
                                                                    @error("activities.{$index}.no_side")
                                                                        <p
                                                                            class="text-[11px] text-danger-text font-medium">
                                                                            {{ $message }}</p>
                                                                    @enderror
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @elseif ($shape === 'end')
                                                    <div class="flex items-center gap-2 text-xs text-muted py-1">
                                                        <svg class="w-4 h-4 text-purple-text shrink-0"
                                                            fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                        <span>Aktivitas Selesai merupakan simpul akhir prosedur (tidak
                                                            memiliki panah alur keluar).</span>
                                                    </div>
                                                @else
                                                    <div class="space-y-1">
                                                        <label class="block text-xs font-semibold text-body">
                                                            Lanjut ke Aktivitas Berikutnya:
                                                        </label>
                                                        <select
                                                            wire:model.live="activities.{{ $index }}.next_activity_id"
                                                            class="w-full text-xs rounded-lg border border-line-strong py-2 px-2.5 bg-surface text-body focus:border-accent-text">
                                                            <option value="">Otomatis (ke aktivitas no.
                                                                {{ $index + 2 <= count($activities) ? $index + 2 : '-' }})
                                                            </option>
                                                            @foreach ($activities as $tIdx => $tAct)
                                                                @if ($tIdx !== $index)
                                                                    <option
                                                                        value="{{ $tAct['id'] ?? $tAct['temp_id'] }}">
                                                                        No. {{ $tIdx + 1 }} -
                                                                        {{ Str::limit($tAct['uraian'] ?: '(Aktivitas ' . ($tIdx + 1) . ')', 40) }}
                                                                    </option>
                                                                @endif
                                                            @endforeach
                                                        </select>
                                                        <p class="text-[11px] text-muted">
                                                            Pilih nomor spesifik hanya jika alur melompat atau kembali
                                                            ke nomor sebelumnya.
                                                        </p>
                                                    </div>
                                                @endif
                                            </div>

                                            {{-- 5. Mutu Baku (4 Bidang) --}}
                                            <div class="space-y-2.5 pt-1 border-t border-line">
                                                <div class="flex items-center justify-between">
                                                    <h4 class="text-xs font-bold text-body">Mutu Baku</h4>
                                                    <span class="text-[11px] text-muted">Opsional</span>
                                                </div>

                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                    {{-- Kelengkapan / Input --}}
                                                    <div class="space-y-1">
                                                        <label class="block text-xs font-semibold text-body">
                                                            Kelengkapan / Masukan (Input)
                                                        </label>
                                                        <input type="text"
                                                            wire:model.blur="activities.{{ $index }}.input"
                                                            placeholder="Contoh: Formulir permohonan"
                                                            class="w-full text-xs rounded-lg border py-2 px-2.5 bg-surface text-body
                                                               {{ $errors->has("activities.{$index}.input") ? 'border-rose-400 bg-danger-bg' : 'border-line-strong focus:border-accent-text' }}">
                                                        @error("activities.{$index}.input")
                                                            <p class="text-[11px] text-danger-text font-medium">
                                                                {{ $message }}</p>
                                                        @enderror
                                                    </div>

                                                    {{-- Waktu --}}
                                                    <div class="space-y-1">
                                                        <label class="block text-xs font-semibold text-body">
                                                            Waktu Pengerjaan
                                                        </label>
                                                        <input type="text"
                                                            wire:model.blur="activities.{{ $index }}.waktu"
                                                            placeholder="Contoh: 30 menit"
                                                            class="w-full text-xs rounded-lg border py-2 px-2.5 bg-surface text-body
                                                               {{ $errors->has("activities.{$index}.waktu") ? 'border-rose-400 bg-danger-bg' : 'border-line-strong focus:border-accent-text' }}">
                                                        @error("activities.{$index}.waktu")
                                                            <p class="text-[11px] text-danger-text font-medium">
                                                                {{ $message }}</p>
                                                        @enderror
                                                    </div>

                                                    {{-- Output --}}
                                                    <div class="space-y-1">
                                                        <label class="block text-xs font-semibold text-body">
                                                            Hasil / Keluaran (Output)
                                                        </label>
                                                        <input type="text"
                                                            wire:model.blur="activities.{{ $index }}.output"
                                                            placeholder="Contoh: Berkas terverifikasi"
                                                            class="w-full text-xs rounded-lg border py-2 px-2.5 bg-surface text-body
                                                               {{ $errors->has("activities.{$index}.output") ? 'border-rose-400 bg-danger-bg' : 'border-line-strong focus:border-accent-text' }}">
                                                        @error("activities.{$index}.output")
                                                            <p class="text-[11px] text-danger-text font-medium">
                                                                {{ $message }}</p>
                                                        @enderror
                                                    </div>

                                                    {{-- Keterangan --}}
                                                    <div class="space-y-1">
                                                        <label class="block text-xs font-semibold text-body">
                                                            Keterangan
                                                        </label>
                                                        <input type="text"
                                                            wire:model.blur="activities.{{ $index }}.keterangan"
                                                            placeholder="Contoh: Surat tugas"
                                                            class="w-full text-xs rounded-lg border py-2 px-2.5 bg-surface text-body
                                                               {{ $errors->has("activities.{$index}.keterangan") ? 'border-rose-400 bg-danger-bg' : 'border-line-strong focus:border-accent-text' }}">
                                                        @error("activities.{$index}.keterangan")
                                                            <p class="text-[11px] text-danger-text font-medium">
                                                                {{ $message }}</p>
                                                        @enderror
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- 6. Aksi Bawah Kartu --}}
                                            <div
                                                class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-line">
                                                <div class="flex items-center gap-2">
                                                    <button type="button"
                                                        wire:click="addActivity({{ $index }})"
                                                        class="btn-secondary text-xs px-3 py-1.5 flex items-center gap-1.5 cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" fill="none"
                                                            stroke="currentColor" stroke-width="2"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                d="M12 4.5v15m7.5-7.5h-15" />
                                                        </svg>
                                                        <span>Sisipkan di bawah ini</span>
                                                    </button>
                                                    <button type="button"
                                                        wire:click="duplicateActivity({{ $index }})"
                                                        class="btn-secondary text-xs px-3 py-1.5 flex items-center gap-1.5 cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" fill="none"
                                                            stroke="currentColor" stroke-width="2"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                d="M15.75 17.25v2.25A2.25 2.25 0 0113.5 21.75h-7.5A2.25 2.25 0 013.75 19.5V7.5a2.25 2.25 0 012.25-2.25h2.25m3 0h7.5A2.25 2.25 0 0121 7.5v12a2.25 2.25 0 01-2.25 2.25h-7.5a2.25 2.25 0 01-2.25-2.25V7.5" />
                                                        </svg>
                                                        <span>Duplikat</span>
                                                    </button>
                                                </div>

                                                <button type="button"
                                                    wire:click="confirmDeleteActivity({{ $index }})"
                                                    @if (count($activities) <= 1) disabled @endif
                                                    class="text-xs px-3 py-1.5 rounded-lg font-medium text-danger-text hover:bg-danger-bg transition-colors flex items-center gap-1.5
                                                       {{ count($activities) <= 1 ? 'opacity-40 cursor-not-allowed' : 'cursor-pointer' }}">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                                        stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                    </svg>
                                                    <span>Hapus</span>
                                                </button>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        {{-- Tombol Tambah Aktivitas Besar --}}
                        <div class="pt-2">
                            <button type="button" wire:click="addActivity"
                                class="w-full min-h-[46px] py-3 px-4 rounded-2xl border-2 border-dashed border-accent text-accent-text bg-accent-muted/40 hover:bg-accent-muted hover:border-accent-text font-semibold text-sm flex items-center justify-center gap-2 transition-all cursor-pointer shadow-2xs active:scale-99">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                <span>Tambah Aktivitas</span>
                            </button>
                        </div>
                    </div>

                @endif

            </div>

            {{-- ── KOLOM KANAN: STICKY LIVE PREVIEW (55%) ── --}}
            <div class="lg:col-span-7 lg:sticky lg:top-24 space-y-3 lg:max-h-[calc(100vh-7rem)] lg:overflow-y-auto"
                id="preview-section" wire:key="sop-preview-section">
                <div wire:key="sop-preview-card" x-data="{
                    scale: 0.5,
                    fitScale: 0.5,
                    manualScale: null,
                    minScale: 0.4,
                    maxScale: 1.5,
                    scaleStep: 0.1,
                    wrapperHeight: 300,
                    lastValidHeight: 300,
                    updateScale() {
                        const container = this.$refs.previewContainer;
                        const sheet = this.$refs.previewSheet;
                        if (!container || !sheet) return;
                        const containerWidth = Math.max(0, container.clientWidth - 32);
                        const sheetWidth = sheet.scrollWidth || 1047;
                        const sheetHeight = sheet.scrollHeight;
                        if (containerWidth > 0 && sheetWidth > 0) {
                            this.fitScale = Math.min(1, containerWidth / sheetWidth);
                            this.scale = this.manualScale !== null ? this.manualScale : this.fitScale;
                            if (sheetHeight > 0) {
                                this.lastValidHeight = Math.ceil(sheetHeight * this.scale);
                                this.wrapperHeight = this.lastValidHeight;
                            } else {
                                this.wrapperHeight = this.lastValidHeight;
                                requestAnimationFrame(() => this.updateScale());
                            }
                        }
                    },
                    zoomIn() {
                        const base = this.manualScale !== null ? this.manualScale : this.fitScale;
                        this.manualScale = Math.min(this.maxScale, Math.round((base + this.scaleStep) * 100) / 100);
                        this.updateScale();
                    },
                    zoomOut() {
                        const base = this.manualScale !== null ? this.manualScale : this.fitScale;
                        this.manualScale = Math.max(this.minScale, Math.round((base - this.scaleStep) * 100) / 100);
                        this.updateScale();
                    },
                    resetZoom() {
                        this.manualScale = null;
                        this.updateScale();
                    },
                    scheduleUpdate() {
                        this.$nextTick(() => requestAnimationFrame(() => this.updateScale()));
                    }
                }" x-init="scheduleUpdate();
                window.addEventListener('resize', () => scheduleUpdate());
                window.addEventListener('preview-updated', () => scheduleUpdate());
                if (window.ResizeObserver) {
                    const ro = new ResizeObserver(() => scheduleUpdate());
                    ro.observe($refs.previewContainer);
                    ro.observe($refs.previewSheet);
                }
                if (document.fonts?.ready) document.fonts.ready.then(() => scheduleUpdate());
                $refs.previewSheet.querySelectorAll('img').forEach(img => img.complete ? null : img.addEventListener('load', () => scheduleUpdate(), { once: true }));
                if (typeof Livewire !== 'undefined') {
                    Livewire.hook('morph.updated', () => scheduleUpdate());
                    Livewire.hook('commit', () => scheduleUpdate());
                }"
                    x-effect="scheduleUpdate()" class="card p-4 sm:p-5">
                    {{-- Header Pratinjau --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-3 border-b border-line">
                        <div class="flex items-center gap-2.5">
                            <h3 class="text-sm font-bold text-body">
                                {{ $step === 1 ? 'Pratinjau Cover' : 'Pratinjau Tabel SOP' }}
                            </h3>
                            <span
                                class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-success-bg text-success-text border border-success-border shadow-2xs">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                Langsung
                            </span>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap">
                            <button type="button" @click="$dispatch('open-preview-modal')"
                                class="text-xs font-semibold text-accent-text hover:underline inline-flex items-center gap-1 cursor-pointer">
                                <x-icon name="arrows-pointing-out" class="w-4 h-4" /> Perbesar
                            </button>
                            @if ($step === 2 || $step === 3)
                                <div class="inline-flex items-center gap-1 bg-surface-2 border border-line rounded-lg p-0.5">
                                    <button type="button" @click="zoomOut()" :disabled="scale <= minScale"
                                        aria-label="Perkecil skala" title="Perkecil skala"
                                        class="w-6 h-6 inline-flex items-center justify-center rounded text-xs font-bold text-body hover:bg-surface disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                                        &minus;
                                    </button>
                                    <button type="button" @click="resetZoom()"
                                        title="Klik untuk kembalikan ke skala otomatis"
                                        class="text-xs font-mono font-semibold text-body px-1.5 py-0.5 rounded hover:bg-surface cursor-pointer"
                                        x-text="`${Math.round(scale * 100)}%`"></button>
                                    <button type="button" @click="zoomIn()" :disabled="scale >= maxScale"
                                        aria-label="Perbesar skala" title="Perbesar skala"
                                        class="w-6 h-6 inline-flex items-center justify-center rounded text-xs font-bold text-body hover:bg-surface disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                                        +
                                    </button>
                                </div>
                                <button type="button" x-show="manualScale !== null" x-cloak @click="resetZoom()"
                                    class="text-[11px] font-semibold text-muted hover:text-accent-text hover:underline cursor-pointer">
                                    Pas
                                </button>
                            @else
                                <span class="text-xs text-muted font-medium">Skala:</span>
                                <span
                                    class="text-xs font-mono font-semibold text-body bg-surface-2 border border-line px-2 py-0.5 rounded"
                                    x-text="`${Math.round(scale * 100)}%`"></span>
                            @endif
                        </div>
                    </div>

                    {{-- Area Pratinjau Lembar Dokumen --}}
                    <div x-ref="previewContainer" wire:key="sop-preview-container"
                        :class="manualScale !== null && manualScale > fitScale ? 'overflow-auto' : 'overflow-hidden'"
                        class="w-full bg-surface-2 p-4 rounded-xl border border-line flex items-start shadow-inner">
                        <div :style="`height: ${wrapperHeight}px; width: ${Math.max(1, ($refs.previewSheet?.scrollWidth || 1047) * scale)}px;`"
                            class="relative shrink-0">
                            <div x-ref="previewSheet" id="sop-preview-sheet-content" wire:key="sop-preview-sheet"
                                class="sop-paper-sheet bg-white shadow-xl"
                                :style="`width: 1047px; transform: scale(${scale}); transform-origin: top left; visibility: ${scale > 0 ? 'visible' : 'hidden'};`">
                                @if ($step === 1)
                                    @include('sop.partials.cover', ['data' => $coverData])
                                @else
                                    @php
                                        $paginator = app(\App\Services\SopPaginator::class);
                                        $pagination = $paginator->paginateMemoized($sop, $executors, $activities);
                                    @endphp
                                    @foreach ($pagination['pages'] as $page)
                                        @include('sop.partials.table', [
                                            'sop' => $sop,
                                            'executors' => $executors,
                                            'activities' => $activities,
                                            'pagination' => [
                                                'pages' => [$page],
                                                'total_pages' => $pagination['total_pages'],
                                            ],
                                        ])
                                    @endforeach
                                @endif
                            </div>
                        </div>
                    </div>

                    @if ($step === 3 && !empty($pagination['interpage_arrows']))
                        <p
                            class="no-print print:hidden text-xs text-muted text-center mt-2.5 flex items-center justify-center gap-1.5 flex-wrap">
                            <span>Huruf di segilima (A, B, …) menandakan alur berlanjut ke halaman lain.</span>
                            <a href="{{ route('help') }}#konektor" target="_blank" rel="noopener noreferrer"
                                class="font-semibold text-accent-text underline">Pelajari</a>
                        </p>
                    @endif

                    <p class="text-[11px] text-muted text-center mt-2.5">
                        @if ($step === 1)
                            Format cetak otomatis berukuran A4 Landscape (277mm &times; 190mm)
                        @else
                            Header kolom pelaksana dan alur flowchart otomatis tersinkronisasi
                        @endif
                    </p>
                </div>
            </div>

        </div>

        {{-- Modal Preview Penuh (Langkah 1, 2, & 3, salin DOM pratinjau agar tidak render ulang di server) --}}
        <div wire:key="sop-fullscreen-preview-modal" x-data="{
            showModal: false,
            modalScale: 1,
            modalHeight: 0,
            openModal() {
                this.showModal = true;
                this.modalScale = 1;
                this.$nextTick(() => {
                    const src = document.getElementById('sop-preview-sheet-content');
                    if (src && this.$refs.modalSheet) {
                        this.$refs.modalSheet.innerHTML = src.innerHTML;
                    }
                    this.updateModalSize();
                    this.$refs.closeBtn?.focus();
                });
            },
            closeModal() {
                this.showModal = false;
                if (this.$refs.modalSheet) {
                    this.$refs.modalSheet.innerHTML = '';
                }
            },
            updateModalSize() {
                const sheet = this.$refs.modalSheet;
                if (!sheet) return;
                this.modalHeight = Math.ceil((sheet.scrollHeight || 720) * this.modalScale);
            }
        }"
            @open-preview-modal.window="openModal()"
            @open-cover-modal.window="openModal()"
            @close-modal.window="closeModal()"
            x-show="showModal" x-cloak style="display: none;"
            :class="!showModal ? 'pointer-events-none' : ''"
            class="fixed inset-0 z-[100] flex items-center justify-center bg-black/60 p-4"
            @keydown.escape.window="if (showModal) { closeModal(); }">
            <div @click.away="if (showModal) { closeModal(); }"
                class="bg-surface text-body border border-line rounded-2xl p-6 w-full max-w-[1160px] max-h-[90vh] flex flex-col shadow-2xl">
                <div class="flex flex-wrap justify-between items-center gap-3 mb-4 shrink-0">
                    <h3 class="font-bold text-lg text-body">
                        {{ $step === 1 ? 'Pratinjau Cover Penuh' : 'Pratinjau Tabel SOP Penuh' }}
                    </h3>
                    <div class="flex items-center gap-2">
                        @if ($step !== 1)
                            <div class="inline-flex items-center gap-1 bg-surface-2 border border-line rounded-lg p-0.5">
                                <button type="button"
                                    @click="modalScale = Math.max(0.6, Math.round((modalScale - 0.1) * 100) / 100); $nextTick(() => updateModalSize())"
                                    :disabled="modalScale <= 0.6"
                                    aria-label="Perkecil skala modal"
                                    class="w-7 h-7 inline-flex items-center justify-center rounded text-xs font-bold text-body hover:bg-surface disabled:opacity-40 cursor-pointer">
                                    &minus;
                                </button>
                                <button type="button"
                                    @click="modalScale = 1; $nextTick(() => updateModalSize())"
                                    class="text-xs font-mono font-semibold text-body px-2 py-0.5 rounded hover:bg-surface cursor-pointer"
                                    x-text="`${Math.round(modalScale * 100)}%`"></button>
                                <button type="button"
                                    @click="modalScale = Math.min(1.5, Math.round((modalScale + 0.1) * 100) / 100); $nextTick(() => updateModalSize())"
                                    :disabled="modalScale >= 1.5"
                                    aria-label="Perbesar skala modal"
                                    class="w-7 h-7 inline-flex items-center justify-center rounded text-xs font-bold text-body hover:bg-surface disabled:opacity-40 cursor-pointer">
                                    +
                                </button>
                            </div>
                        @endif
                        <button type="button" x-ref="closeBtn" @click="closeModal()"
                            class="text-muted hover:text-body p-2 rounded-full hover:bg-surface-2 cursor-pointer">
                            <x-icon name="x-mark" class="w-6 h-6" />
                        </button>
                    </div>
                </div>
                <div
                    class="flex-1 overflow-auto flex justify-center p-4 bg-surface-2 rounded-xl border border-line">
                    @if ($step === 1)
                        <div x-ref="modalSheet" class="sop-paper-sheet bg-white shadow-xl"></div>
                    @else
                        <div :style="`width: ${Math.ceil(1047 * modalScale)}px; height: ${modalHeight > 0 ? modalHeight + 'px' : 'auto'};`"
                            class="relative shrink-0">
                            <div x-ref="modalSheet"
                                class="sop-paper-sheet bg-white shadow-xl space-y-6"
                                :style="`width: 1047px; transform: scale(${modalScale}); transform-origin: top left;`"></div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @elseif ($step === 4)
        {{-- ══════════════════════════════════════
             LANGKAH 4: PRATINJAU FINAL & PENGESAHAN
        ═══════════════════════════════════════ --}}
        <div class="space-y-6">
            {{-- 1. Ringkasan Kelengkapan --}}
            <div class="card p-5 sm:p-6 space-y-4">
                <div
                    class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-line pb-4">
                    <div>
                        <h2 class="text-base font-bold text-body flex items-center gap-2">
                            <span class="w-2 h-5 bg-accent rounded-full"></span>
                            Ringkasan Kelengkapan Dokumen SOP
                        </h2>
                        <p class="text-xs text-muted mt-0.5">
                            Pastikan seluruh data cover, pelaksana, dan aktivitas terisi lengkap sebelum memfinalkan
                            SOP.
                        </p>
                    </div>
                    @if ($isAllValid)
                        <span
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-success-bg text-success-text border border-success-border shadow-2xs">
                            <svg class="w-4 h-4 text-success-text" fill="none" stroke="currentColor"
                                stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                            Lengkap &amp; Siap Difinalkan
                        </span>
                    @else
                        <span
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-warning-bg text-warning-text border border-warning-border shadow-2xs">
                            <svg class="w-4 h-4 text-warning-text" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                    clip-rule="evenodd" />
                            </svg>
                            Perlu Dilengkapi
                        </span>
                    @endif
                </div>

                {{-- 3 Kartu Kelengkapan --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    {{-- Kartu 1: Cover --}}
                    <div
                        class="p-4 rounded-xl border {{ empty($coverIssues) ? 'bg-success-bg border-success-border' : 'bg-danger-bg border-danger-border' }} flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span
                                    class="text-xs font-bold uppercase tracking-wider {{ empty($coverIssues) ? 'text-success-text' : 'text-danger-text' }}">Langkah
                                    1: Cover</span>
                                @if (empty($coverIssues))
                                    <span
                                        class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                            stroke-width="3" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                    </span>
                                @else
                                    <span
                                        class="w-6 h-6 rounded-full bg-rose-600 text-white flex items-center justify-center font-bold text-xs">!</span>
                                @endif
                            </div>
                            <h4 class="text-sm font-bold text-body mb-1">Identitas &amp; Pengesahan</h4>
                            @if (empty($coverIssues))
                                @if (empty($emptyOptionalCoverLists))
                                    <p class="text-xs text-success-text">Semua data identitas, tanggal, pengesahan,
                                        dan
                                        6
                                        butir daftar terisi lengkap.</p>
                                @else
                                    <p class="text-xs text-success-text mb-2">Data identitas, tanggal, pengesahan, dan
                                        dasar hukum terisi lengkap.</p>
                                    <div
                                        class="p-2.5 rounded-lg bg-warning-bg border border-warning-border text-xs text-warning-text space-y-1.5">
                                        <div class="flex items-start gap-1.5 font-medium">
                                            <x-icon name="exclamation-triangle"
                                                class="w-4 h-4 text-warning-text shrink-0 mt-0.5" />
                                            <span>Cover: {{ count($emptyOptionalCoverLists) }} bagian opsional masih
                                                kosong
                                                ({{ implode(', ', array_values($emptyOptionalCoverLists)) }})</span>
                                        </div>
                                        <div class="pt-0.5">
                                            <button type="button"
                                                wire:click="goToCoverList('{{ array_key_first($emptyOptionalCoverLists) }}')"
                                                class="text-xs font-bold text-warning-text underline hover:opacity-80 cursor-pointer inline-flex items-center gap-1">
                                                <span>Isi sekarang</span>
                                                <span>&rarr;</span>
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            @else
                                <ul class="text-xs text-danger-text space-y-1 list-disc list-inside mt-2">
                                    @foreach (array_slice($coverIssues, 0, 3) as $issue)
                                        <li>{{ $issue }}</li>
                                    @endforeach
                                    @if (count($coverIssues) > 3)
                                        <li class="italic">+ {{ count($coverIssues) - 3 }} masalah lainnya</li>
                                    @endif
                                </ul>
                            @endif
                        </div>
                        @if (!empty($coverIssues))
                            <div class="pt-3 mt-3 border-t border-danger-border">
                                <button type="button" wire:click="goToStep(1)"
                                    class="w-full py-1.5 px-3 rounded-lg text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 transition-colors shadow-2xs cursor-pointer">
                                    Perbaiki Cover &rarr;
                                </button>
                            </div>
                        @endif
                    </div>

                    {{-- Kartu 2: Pelaksana --}}
                    <div
                        class="p-4 rounded-xl border {{ empty($executorIssues) ? 'bg-success-bg border-success-border' : 'bg-danger-bg border-danger-border' }} flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span
                                    class="text-xs font-bold uppercase tracking-wider {{ empty($executorIssues) ? 'text-success-text' : 'text-danger-text' }}">Langkah
                                    2: Pelaksana</span>
                                @if (empty($executorIssues))
                                    <span
                                        class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                            stroke-width="3" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                    </span>
                                @else
                                    <span
                                        class="w-6 h-6 rounded-full bg-rose-600 text-white flex items-center justify-center font-bold text-xs">!</span>
                                @endif
                            </div>
                            <h4 class="text-sm font-bold text-body mb-1">{{ count($executors) }} Pelaksana
                                Terdaftar</h4>
                            @if (empty($executorIssues))
                                <p class="text-xs text-success-text">Daftar pelaksana valid dan tersusun rapi sebagai
                                    kolom tabel flowchart.</p>
                            @else
                                <ul class="text-xs text-danger-text space-y-1 list-disc list-inside mt-2">
                                    @foreach ($executorIssues as $issue)
                                        <li>{{ $issue }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                        @if (!empty($executorIssues))
                            <div class="pt-3 mt-3 border-t border-danger-border">
                                <button type="button" wire:click="goToStep(2)"
                                    class="w-full py-1.5 px-3 rounded-lg text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 transition-colors shadow-2xs cursor-pointer">
                                    Perbaiki Pelaksana &rarr;
                                </button>
                            </div>
                        @endif
                    </div>

                    {{-- Kartu 3: Aktivitas --}}
                    <div
                        class="p-4 rounded-xl border {{ empty($activityIssues) ? 'bg-success-bg border-success-border' : 'bg-danger-bg border-danger-border' }} flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span
                                    class="text-xs font-bold uppercase tracking-wider {{ empty($activityIssues) ? 'text-success-text' : 'text-danger-text' }}">Langkah
                                    3: Aktivitas</span>
                                @if (empty($activityIssues))
                                    <span
                                        class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                            stroke-width="3" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                    </span>
                                @else
                                    <span
                                        class="w-6 h-6 rounded-full bg-rose-600 text-white flex items-center justify-center font-bold text-xs">!</span>
                                @endif
                            </div>
                            <h4 class="text-sm font-bold text-body mb-1">{{ count($activities) }} Aktivitas
                                &amp; Alur</h4>
                            @if (empty($activityIssues))
                                <p class="text-xs text-success-text">Diagram alir (Mulai, Proses, Keputusan, Selesai)
                                    terhubung secara valid.</p>
                            @else
                                <ul class="text-xs text-danger-text space-y-1 list-disc list-inside mt-2">
                                    @foreach (array_slice($activityIssues, 0, 3) as $issue)
                                        <li>{{ $issue }}</li>
                                    @endforeach
                                    @if (count($activityIssues) > 3)
                                        <li class="italic">+ {{ count($activityIssues) - 3 }} masalah lainnya</li>
                                    @endif
                                </ul>
                            @endif
                        </div>
                        @if (!empty($activityIssues))
                            <div class="pt-3 mt-3 border-t border-danger-border">
                                <button type="button" wire:click="goToStep(3)"
                                    class="w-full py-1.5 px-3 rounded-lg text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 transition-colors shadow-2xs cursor-pointer">
                                    Perbaiki Aktivitas &rarr;
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- 2. Tombol Aksi Besar --}}
            <div
                class="card p-5 sm:p-6 flex flex-wrap items-center justify-between gap-4 bg-surface-2 border border-line shadow-sm">
                <div class="flex items-center gap-3">
                    <a href="{{ route('sop.print', $sop) }}?auto=1" target="_blank"
                        class="btn-primary text-sm sm:text-base px-6 py-3 flex items-center gap-2.5 font-bold shadow-md hover:shadow-lg transition-all">
                        <x-icon name="printer" class="w-5 h-5" />
                        <span>Cetak SOP</span>
                    </a>

                    @if (\App\Services\BrowsershotResolver::isAvailable())
                        <a href="{{ route('sop.pdf', $sop) }}" x-data="{ downloading: false }"
                            @click="downloading = true; setTimeout(() => downloading = false, 7000)"
                            :class="downloading ? 'opacity-70 pointer-events-none cursor-wait' : ''"
                            class="btn-secondary text-sm sm:text-base px-6 py-3 flex items-center gap-2.5 font-bold shadow-sm hover:shadow transition-all bg-surface">
                            <x-icon name="arrow-down-tray" class="w-5 h-5" />
                            <span x-text="downloading ? 'Membuat PDF, mohon tunggu...' : 'Unduh PDF'"></span>
                        </a>
                    @else
                        <button type="button" disabled
                            class="btn-secondary text-sm sm:text-base px-6 py-3 flex items-center gap-2.5 font-bold opacity-50 cursor-not-allowed bg-surface"
                            title="PDF otomatis tidak tersedia di server ini. Gunakan Cetak lalu Simpan sebagai PDF.">
                            <x-icon name="arrow-down-tray" class="w-5 h-5" />
                            <span>Unduh PDF</span>
                        </button>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" wire:click="goToStep(3)"
                        class="btn-secondary text-sm sm:text-base px-5 py-3 flex items-center gap-2 font-semibold bg-surface cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        <span>Kembali Edit</span>
                    </button>

                    <button type="button" wire:click="saveAsDraftAndExit" @click="isDirty = false"
                        wire:loading.attr="disabled" wire:target="saveAsDraftAndExit"
                        class="btn-secondary text-sm sm:text-base px-5 py-3 flex items-center gap-2 font-semibold bg-surface cursor-pointer">
                        <x-icon name="document-text" class="w-4 h-4" />
                        <span wire:loading.remove wire:target="saveAsDraftAndExit">Simpan sebagai Draft</span>
                        <span wire:loading wire:target="saveAsDraftAndExit">Menyimpan Draft...</span>
                    </button>

                    <button type="button" wire:click="finalize" wire:loading.attr="disabled" wire:target="finalize"
                        class="px-7 py-3 rounded-xl text-sm sm:text-base font-bold text-white bg-emerald-600 hover:bg-emerald-700 flex items-center gap-2.5 shadow-md hover:shadow-lg transition-all cursor-pointer {{ !$isAllValid ? 'opacity-80' : '' }}">
                        <svg wire:loading.remove wire:target="finalize" class="w-5 h-5" fill="none"
                            stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <svg wire:loading wire:target="finalize" class="w-5 h-5 animate-spin" fill="none"
                            viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10"
                                stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span wire:loading.remove wire:target="finalize">Simpan &amp; Selesai</span>
                        <span wire:loading wire:target="finalize">Memfinalkan SOP...</span>
                    </button>
                </div>
            </div>

            {{-- 3. Pratinjau Dokumen Penuh --}}
            <div class="space-y-6">
                {{-- Lembar 1: Cover --}}
                <div x-data="{
                    scale: 0.8,
                    wrapperHeight: 500,
                    updateScale() {
                        const container = this.$refs.coverContainer;
                        const sheet = this.$refs.coverSheet;
                        if (!container || !sheet) return;
                        const containerWidth = container.clientWidth - 48;
                        const sheetWidth = sheet.offsetWidth;
                        if (sheetWidth > 0 && containerWidth > 0) {
                            this.scale = Math.min(1.0, containerWidth / sheetWidth);
                            this.wrapperHeight = Math.ceil(sheet.offsetHeight * this.scale);
                        }
                    }
                }" x-init="$nextTick(() => updateScale());
                window.addEventListener('resize', () => updateScale());" class="card p-5 sm:p-6 overflow-hidden">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-line">
                        <h3 class="text-sm sm:text-base font-bold text-body flex items-center gap-2">
                            <span class="w-2 h-4 bg-accent rounded-full"></span>
                            Lembar 1: Cover Dokumen (A4 Landscape)
                        </h3>
                        <span
                            class="text-xs font-mono font-semibold text-muted bg-surface-2 border border-line px-2.5 py-1 rounded-md"
                            x-text="`Skala: ${Math.round(scale * 100)}%`"></span>
                    </div>

                    <div x-ref="coverContainer"
                        class="w-full overflow-x-auto bg-surface-2 p-6 rounded-xl flex justify-center border border-line shadow-inner">
                        <div :style="`height: ${wrapperHeight}px; width: 100%;`"
                            class="relative overflow-hidden flex justify-center">
                            <div x-ref="coverSheet"
                                class="sop-paper-sheet bg-white shadow-2xl border border-line origin-top transition-transform"
                                :style="`transform: scale(${scale}); transform-origin: top center;`">
                                @include('sop.partials.cover', ['data' => $coverData])
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Lembar 2+: Tabel SOP (Semua Halaman) --}}
                @php
                    $paginator = app(\App\Services\SopPaginator::class);
                    $pagination = $paginator->paginateMemoized($sop, $executors, $activities);
                @endphp
                @foreach ($pagination['pages'] as $page)
                    <x-doc-scaler :pageNumber="$page['page_number']" :totalPages="$pagination['total_pages'] + 1"
                        title="Lembar {{ $page['page_number'] }}: Tabel SOP (Halaman {{ $page['page_number'] - 1 }} dari {{ $pagination['total_pages'] }})">
                        @include('sop.partials.table', [
                            'sop' => $sop,
                            'executors' => $executors,
                            'activities' => $activities,
                            'pagination' => ['pages' => [$page], 'total_pages' => $pagination['total_pages']],
                        ])
                    </x-doc-scaler>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════
         STICKY BOTTOM ACTION BAR
    ═══════════════════════════════════════ --}}
    <div wire:poll.visible.60s="autosave"
        class="sticky bottom-4 z-30 bg-surface/95 backdrop-blur-md border border-line shadow-xl rounded-2xl p-4 sm:px-6 transition-all">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
            {{-- Indikator Status Simpan --}}
            <div class="flex items-center gap-3 w-full sm:w-auto">
                <div class="flex items-center gap-2 text-xs text-muted">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Tersimpan otomatis: <strong
                            class="text-body font-semibold">{{ $savedAt ?: now()->format('H:i') }}</strong></span>
                </div>
            </div>

            {{-- Tombol Aksi --}}
            <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto justify-end">
                @if ($step === 4)
                    <button type="button" wire:click="goToStep(3)"
                        class="btn-secondary text-sm px-4 py-2 flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        <span>Kembali Edit</span>
                    </button>

                    <button type="button" @click="handleCancel()"
                        class="btn-secondary text-sm px-4 py-2 flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        <span>Batal</span>
                    </button>

                    <a href="{{ route('sop.print', $sop) }}?auto=1" target="_blank"
                        class="btn-primary text-sm px-4 py-2 flex items-center gap-1.5 shadow-sm">
                        <x-icon name="printer" class="w-4 h-4" />
                        <span>Cetak</span>
                    </a>

                    @if (\App\Services\BrowsershotResolver::isAvailable())
                        <a href="{{ route('sop.pdf', $sop) }}"
                            class="btn-secondary text-sm px-4 py-2 flex items-center gap-1.5">
                            <x-icon name="arrow-down-tray" class="w-4 h-4" />
                            <span>Unduh PDF</span>
                        </a>
                    @else
                        <button type="button" disabled
                            class="btn-secondary text-sm px-4 py-2 flex items-center gap-1.5 opacity-50 cursor-not-allowed"
                            title="PDF otomatis tidak tersedia di server ini. Gunakan Cetak lalu Simpan sebagai PDF.">
                            <x-icon name="arrow-down-tray" class="w-4 h-4" />
                            <span>Unduh PDF</span>
                        </button>
                    @endif

                    <button type="button" wire:click="saveAsDraftAndExit" @click="isDirty = false"
                        wire:loading.attr="disabled" wire:target="saveAsDraftAndExit"
                        class="btn-secondary text-sm px-4 py-2 flex items-center gap-1.5 font-semibold cursor-pointer">
                        <x-icon name="document-text" class="w-4 h-4" />
                        <span wire:loading.remove wire:target="saveAsDraftAndExit">Simpan sebagai Draft</span>
                        <span wire:loading wire:target="saveAsDraftAndExit">Menyimpan...</span>
                    </button>

                    <button type="button" wire:click="finalize" @click="isDirty = false"
                        wire:loading.attr="disabled" wire:target="finalize"
                        class="px-5 py-2 rounded-lg text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 flex items-center gap-2 shadow-sm cursor-pointer {{ !$isAllValid ? 'opacity-80' : '' }}">
                        <span wire:loading.remove wire:target="finalize">Simpan &amp; Selesai</span>
                        <span wire:loading wire:target="finalize">Menyimpan...</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M5 13l4 4L19 7" />
                        </svg>
                    </button>
                @else
                    {{-- Ringkasan Error Dekat Tombol Lanjut --}}
                    @if ($errors->any())
                        <div
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-danger-bg text-danger-text border border-danger-border animate-pulse shadow-2xs">
                            <svg class="w-3.5 h-3.5 shrink-0 text-danger-text" fill="currentColor"
                                viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                    clip-rule="evenodd" />
                            </svg>
                            <span>{{ $errors->count() }} kesalahan belum diperbaiki</span>
                        </div>
                    @endif

                    {{-- Ringkasan Peringatan Cover Opsional Kosong di Langkah 1 --}}
                    @if ($step === 1 && count($emptyOptionalCoverLists) > 0)
                        <div
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-warning-bg text-warning-text border border-warning-border shadow-2xs">
                            <x-icon name="exclamation-triangle" class="w-3.5 h-3.5 text-warning-text shrink-0" />
                            <span>{{ count($emptyOptionalCoverLists) }} bagian cover masih kosong (opsional)</span>
                        </div>
                    @endif

                    {{-- Tombol Kembali (aktif di langkah 2 dan langkah 3) --}}
                    @if ($step > 1)
                        <button type="button" wire:click="previousStep" wire:loading.attr="disabled"
                            wire:target="previousStep"
                            class="btn-secondary text-sm px-4 py-2 flex items-center gap-1.5 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            <span>Kembali</span>
                        </button>
                    @endif

                    {{-- Tombol Batal (semua step) --}}
                    <button type="button" @click="handleCancel()"
                        class="btn-secondary text-sm px-4 py-2 flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        <span>Batal</span>
                    </button>

                    {{-- Simpan Draft --}}
                    <button type="button" wire:click="saveDraft(false)" wire:loading.attr="disabled"
                        wire:target="saveDraft"
                        class="btn-secondary text-sm px-4 py-2 flex items-center gap-1.5 cursor-pointer">
                        <svg wire:loading.remove wire:target="saveDraft" class="w-4 h-4" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                        </svg>
                        <svg wire:loading wire:target="saveDraft" class="w-4 h-4 animate-spin" fill="none"
                            viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10"
                                stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>Simpan Draft</span>
                    </button>

                    {{-- Lanjut ke Langkah Berikutnya --}}
                    <button type="button" wire:click="nextStep" wire:loading.attr="disabled"
                        wire:target="nextStep"
                        class="btn-primary text-sm px-5 py-2 flex items-center gap-2 cursor-pointer shadow-md hover:shadow-lg">
                        <span wire:loading.remove wire:target="nextStep">Lanjut</span>
                        <span wire:loading wire:target="nextStep">Memvalidasi...</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
