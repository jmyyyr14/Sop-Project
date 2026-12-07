<div>
    @if ($showLockConflictModal)
        <div role="dialog" aria-modal="true" aria-labelledby="modal-edit-lock-conflict-title"
            class="fixed inset-0 z-[110] flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div class="bg-surface text-body rounded-2xl p-6 max-w-md w-full shadow-2xl border border-line space-y-4">
                <div class="flex items-center gap-3 text-danger-text">
                    <div class="w-10 h-10 rounded-full bg-danger-bg flex items-center justify-center shrink-0">
                        <x-icon name="exclamation-triangle" class="w-5 h-5 text-danger-text" />
                    </div>
                    <div>
                        <h3 id="modal-edit-lock-conflict-title" class="text-base font-bold text-body">Konflik Penyimpanan</h3>
                        <p class="text-xs text-muted">Perubahan terbaru ditemukan di server</p>
                    </div>
                </div>

                <p class="text-sm text-body leading-relaxed">
                    SOP ini baru saja diperbarui oleh <strong>{{ $lockConflictEditorName }}</strong>. Muat ulang halaman untuk melihat versi terbaru sebelum menyimpan perubahan Anda.
                </p>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-line">
                    <button type="button" onclick="window.location.reload()"
                        class="btn-primary min-h-[44px] px-5 py-2 text-sm font-semibold cursor-pointer">
                        <x-icon name="arrow-path" class="w-4 h-4" />
                        <span>Muat Ulang Halaman</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($sop->isFinal())
        <div class="max-w-xl mx-auto my-12 card p-8 text-center space-y-6">
            <div class="w-16 h-16 rounded-full bg-warning-bg text-warning-text flex items-center justify-center mx-auto">
                <x-icon name="pencil-square" class="w-8 h-8" />
            </div>
            <div>
                <h2 class="text-xl font-bold text-body">Konfirmasi Mode Revisi</h2>
                <p class="text-sm text-body mt-2">
                    SOP ini sudah final. Mengedit akan membuat revisi baru (v{{ ($sop->current_version ?: 1) + 1 }}). Lanjutkan?
                </p>
                <p class="text-xs text-muted mt-1">
                    Versi final v{{ $sop->current_version }} tetap tersimpan sampai revisi ini diselesaikan.
                </p>
            </div>
            <div class="flex items-center justify-center gap-3 pt-2">
                <button
                    type="button"
                    wire:click="cancel"
                    class="btn-secondary px-5 py-2.5 text-sm font-semibold cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    wire:click="startRevision"
                    class="btn-primary px-6 py-2.5 text-sm font-bold shadow-sm cursor-pointer"
                >
                    Lanjutkan Revisi (v{{ ($sop->current_version ?: 1) + 1 }})
                </button>
            </div>
        </div>
    @else
        <livewire:sop.wizard :sop="$sop" />
    @endif
</div>
