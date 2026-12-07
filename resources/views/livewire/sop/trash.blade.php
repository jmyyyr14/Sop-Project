<div class="max-w-[1400px] mx-auto space-y-6 pb-12">
    @if ($permanentlyDeletingSopId)
        <div role="dialog"
             aria-modal="true"
             aria-labelledby="modal-permanent-delete-title"
             @keydown.escape.window="$wire.set('permanentlyDeletingSopId', null)"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div class="w-full max-w-md rounded-2xl bg-surface p-6 shadow-2xl border border-line space-y-4">
                <div class="flex items-center gap-3 text-danger-text">
                    <div class="w-10 h-10 rounded-full bg-danger-bg flex items-center justify-center shrink-0">
                        <x-icon name="trash" class="w-5 h-5 text-danger-text" />
                    </div>
                    <div>
                        <h2 id="modal-permanent-delete-title" class="text-base font-bold text-body">Hapus SOP permanen?</h2>
                        <p class="text-xs text-muted">Tindakan ini tidak dapat dibatalkan</p>
                    </div>
                </div>
                <p class="text-sm text-body leading-relaxed">SOP ini akan dihapus selamanya dan tidak dapat dipulihkan.</p>
                <div class="pt-3 border-t border-line flex justify-end gap-3">
                    <button type="button" wire:click="$set('permanentlyDeletingSopId', null)" class="btn-secondary min-h-[44px] text-sm px-4 py-2 cursor-pointer">Batal</button>
                    <button type="button" wire:click="permanentlyDelete" wire:loading.attr="disabled" class="btn-danger min-h-[44px] px-4 py-2 cursor-pointer">
                        <x-icon name="trash" class="w-4 h-4" />
                        <span>Hapus permanen</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($confirmDeleteAll)
        <div role="dialog"
             aria-modal="true"
             aria-labelledby="modal-delete-all-title"
             @keydown.escape.window="$wire.set('confirmDeleteAll', false)"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div class="w-full max-w-md rounded-2xl bg-surface p-6 shadow-2xl border border-line space-y-4">
                <div class="flex items-center gap-3 text-danger-text">
                    <div class="w-10 h-10 rounded-full bg-danger-bg flex items-center justify-center shrink-0">
                        <x-icon name="exclamation-triangle" class="w-5 h-5 text-danger-text" />
                    </div>
                    <div>
                        <h2 id="modal-delete-all-title" class="text-base font-bold text-body">Hapus semua SOP permanen?</h2>
                        <p class="text-xs text-muted">Kosongkan seluruh kotak sampah</p>
                    </div>
                </div>
                <p class="text-sm text-body leading-relaxed">Semua SOP di kotak sampah akan dihapus selamanya dan tidak dapat dipulihkan.</p>
                <div class="pt-3 border-t border-line flex justify-end gap-3">
                    <button type="button" wire:click="$set('confirmDeleteAll', false)" class="btn-secondary min-h-[44px] text-sm px-4 py-2 cursor-pointer">Batal</button>
                    <button type="button" wire:click="deleteAllPermanently" wire:loading.attr="disabled" class="btn-danger min-h-[44px] px-4 py-2 cursor-pointer">
                        <x-icon name="trash" class="w-4 h-4" />
                        <span>Hapus Semua</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Notifikasi Flash Session --}}
    @if (session()->has('success'))
        <div role="alert" class="p-4 rounded-xl bg-success-bg border border-success-border text-success-text flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-full bg-surface flex items-center justify-center shrink-0">
                    <x-icon name="check-circle" class="w-5 h-5 text-success-text" />
                </div>
                <div>
                    <h4 class="text-sm font-bold text-success-text">Berhasil!</h4>
                    <p class="text-xs text-success-text">{{ session('success') }}</p>
                </div>
            </div>
            <button type="button" @click="$el.parentElement.remove()" aria-label="Tutup notifikasi" class="p-1.5 rounded-lg text-success-text hover:opacity-80 transition-colors cursor-pointer">
                <x-icon name="x-mark" class="w-4 h-4" />
            </button>
        </div>
    @endif

    <div class="card p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('sop.index') }}" wire:navigate aria-label="Kembali ke Daftar SOP" class="p-1.5 -ml-1.5 rounded-lg text-muted hover:text-body hover:bg-surface-2 transition-colors" title="Kembali ke Daftar SOP">
                    <x-icon name="arrow-left" class="w-5 h-5" />
                </a>
                <h1 class="text-xl font-bold text-body flex items-center gap-2">
                    <span class="w-2 h-5 bg-rose-600 rounded-full"></span>
                    Kotak Sampah SOP (Terhapus)
                </h1>
            </div>
            <p class="text-xs text-muted mt-1">
                Daftar SOP yang dihapus (soft-delete). Administrator dapat memulihkan dokumen sewaktu-waktu.
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('sop.index') }}" wire:navigate class="btn-secondary text-sm flex items-center gap-1.5 py-2 min-h-[44px]">
                <x-icon name="document-text" class="w-4 h-4" />
                <span>Kembali ke Daftar SOP</span>
            </a>
            @if (!$trashedSops->isEmpty() && auth()->user()?->isAdmin())
                <button
                    type="button"
                    wire:click="openDeleteAllConfirmation"
                    class="trash-delete-all inline-flex items-center gap-1.5 px-4 py-2 min-h-[44px] rounded-xl border text-sm font-semibold shadow-sm transition-all duration-200 hover:bg-amber-600 cursor-pointer"
                >
                    <x-icon name="trash" class="w-4 h-4" />
                    <span>Hapus Semua</span>
                </button>
            @endif
        </div>
    </div>

    <div class="card overflow-hidden">
        @if ($trashedSops->isEmpty())
            <div class="py-12 text-center text-muted">
                <x-icon name="trash" class="w-12 h-12 text-muted mx-auto mb-3" />
                <p class="text-base font-semibold text-body">Kotak Sampah Kosong</p>
                <p class="text-xs text-muted mt-1">Tidak ada SOP yang terhapus saat ini.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-surface-2 border-b border-line text-xs font-semibold text-muted">
                            <th scope="col" class="py-3 px-4">Nama SOP</th>
                            <th scope="col" class="py-3 px-4">Tim Kerja</th>
                            <th scope="col" class="py-3 px-4">Pembuat</th>
                            <th scope="col" class="py-3 px-4">Waktu Dihapus</th>
                            <th scope="col" class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($trashedSops as $s)
                            <tr class="hover:bg-surface-2">
                                <td class="py-3 px-4">
                                    <p class="font-semibold text-body">{{ $s->nama_sop ?: 'Tanpa Judul' }}</p>
                                    <p class="text-xs text-muted tabular-nums whitespace-nowrap" title="{{ $s->nomor_sop ?: 'Draft' }}">{{ $s->nomor_sop ?: 'Draft' }}</p>
                                </td>
                                <td class="py-3 px-4 text-xs text-muted">
                                    {{ \App\Support\Cover::namaTimTampil($s->bagian_tim_kerja) ?: '—' }}
                                </td>
                                <td class="py-3 px-4 text-xs text-muted">
                                    {{ $s->user?->name ?? '—' }}
                                </td>
                                <td class="py-3 px-4 text-xs text-muted">
                                    {{ $s->deleted_at->isoFormat('D MMM Y, HH:mm') }}
                                    <span class="text-muted block text-2xs">({{ $s->deleted_at->diffForHumans() }})</span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <div class="inline-flex items-center justify-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="restore({{ $s->id }})"
                                            class="trash-restore inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border shadow-sm transition-all duration-200 cursor-pointer group"
                                        >
                                            <x-icon name="arrow-path" class="w-4 h-4 transition-transform group-hover:rotate-180" />
                                            <span class="text-xs font-bold">Pulihkan SOP</span>
                                        </button>
                                        @can('forceDelete', $s)
                                            <button
                                                type="button"
                                                wire:click="confirmPermanentDelete({{ $s->id }})"
                                                class="trash-delete inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border shadow-sm transition-all duration-200 cursor-pointer group"
                                            >
                                                <x-icon name="trash" class="w-4 h-4 transition-transform group-hover:scale-110" />
                                                <span class="text-xs font-bold">Hapus Permanen</span>
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($trashedSops->hasPages())
                <div class="p-4 border-t border-line">
                    {{ $trashedSops->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
