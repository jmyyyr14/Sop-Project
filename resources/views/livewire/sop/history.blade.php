<div class="max-w-7xl mx-auto space-y-6">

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
            <button type="button" @click="$el.parentElement.remove()" class="text-success-text hover:opacity-80">
                <x-icon name="x-mark" class="w-4 h-4" />
            </button>
        </div>
    @endif

    @if (session()->has('error'))
        <div role="alert" class="p-4 rounded-xl bg-danger-bg border border-danger-border text-danger-text flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-full bg-surface flex items-center justify-center shrink-0">
                    <x-icon name="exclamation-triangle" class="w-5 h-5 text-danger-text" />
                </div>
                <div>
                    <h4 class="text-sm font-bold text-danger-text">Perhatian!</h4>
                    <p class="text-xs text-danger-text">{{ session('error') }}</p>
                </div>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-danger-text hover:opacity-80">
                <x-icon name="x-mark" class="w-4 h-4" />
            </button>
        </div>
    @endif

    @if ($sop)
        {{-- ══════════════════════════════════════
             HEADER RIWAYAT SPESIFIK SOP
        ═══════════════════════════════════════ --}}
        @php
            $backTargets = [
                'riwayat' => route('sop.riwayat'),
                'dashboard' => route('dashboard'),
                'daftar' => route('sop.index'),
                'detail' => route('sop.show', $sop),
                '' => route('sop.show', $sop),
            ];
            $backLabels = [
                'riwayat' => 'Kembali ke Riwayat',
                'dashboard' => 'Kembali ke Dashboard',
                'daftar' => 'Kembali ke Daftar SOP',
                'detail' => 'Kembali ke SOP',
                '' => 'Kembali ke SOP',
            ];
            $backUrl = $back !== '' ? $back : $backTargets[$from];
            $backLabel = $back !== '' ? $backLabels[$from] : $backLabels[$from];
            $historyHeaderTitle = 'Riwayat Revisi — ' . ($sop->nama_sop ?: 'SOP');
        @endphp
        <div class="card p-5 space-y-3">
            {{-- Baris 1: Tombol kembali + judul selebar penuh --}}
            <div class="flex items-start gap-2.5 min-w-0">
                <a href="{{ $backUrl }}" wire:navigate
                    class="shrink-0 mt-0.5 p-1.5 -ml-1.5 rounded-lg text-muted hover:text-body hover:bg-surface-2 transition-colors"
                    title="{{ $backLabel }}" aria-label="{{ $backLabel }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                </a>
                <h1 class="text-xl font-bold text-body leading-snug line-clamp-3 min-w-0 flex-1 break-words"
                    title="{{ $historyHeaderTitle }}">{{ $historyHeaderTitle }}</h1>
            </div>

            {{-- Baris 2: Meta kiri + kelompok tombol kanan --}}
            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <div class="flex flex-wrap items-center gap-2 min-w-0">
                    @if ($sop->status === 'final')
                        <span class="badge-final shrink-0">Final</span>
                    @else
                        <span class="badge-draft shrink-0">Draft</span>
                    @endif
                    <span class="text-xs font-semibold text-accent-text bg-accent-muted border border-accent px-2 py-0.5 rounded shrink-0">
                        Versi Saat Ini: v{{ $sop->current_version ?: 1 }}
                    </span>
                    @if ($sop->isRevising())
                        <span class="text-xs font-bold text-warning-text bg-warning-bg border border-warning-border px-2 py-0.5 rounded shrink-0">
                            Mode Revisi (dari v{{ $sop->revising_from_version }})
                        </span>
                    @endif
                    <span class="text-xs text-muted min-w-0 break-words">
                        <span class="tabular-nums whitespace-nowrap" title="{{ $sop->nomor_sop ?: 'Belum ada nomor' }}">{{ $sop->nomor_sop ?: 'Belum ada nomor' }}</span> &bull; {{ \App\Support\Cover::namaTimTampil($sop->bagian_tim_kerja) ?: 'Belum ada tim kerja' }}
                    </span>
                </div>

                <div data-sop-header-actions class="flex items-center gap-2 whitespace-nowrap shrink-0">
                    <a href="{{ route('sop.show', $sop) }}" wire:navigate class="btn-secondary h-10 py-0 px-3.5 text-sm flex items-center gap-1.5 whitespace-nowrap shrink-0">
                        <x-icon name="document-text" class="w-4 h-4 shrink-0" />
                        <span>Lihat SOP Aktif</span>
                    </a>
                    @can('update', $sop)
                        <a href="{{ route('sop.edit', $sop) }}" wire:navigate class="btn-primary h-10 py-0 px-3.5 text-sm flex items-center gap-1.5 whitespace-nowrap shrink-0">
                            <x-icon name="pencil-square" class="w-4 h-4 shrink-0" />
                            <span>Edit SOP</span>
                        </a>
                    @endcan
                </div>
            </div>
        </div>

        {{-- ══════════════════════════════════════
             MODAL PULIHKAN VERSI
        ═══════════════════════════════════════ --}}
        @if ($showRestoreModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
                <div class="bg-surface rounded-2xl p-6 max-w-lg w-full shadow-2xl border border-line space-y-4">
                    <div class="flex items-center gap-3 text-purple-text">
                        <div class="w-10 h-10 rounded-full bg-purple-bg flex items-center justify-center shrink-0">
                            <x-icon name="arrow-path" class="w-5 h-5 text-purple-text" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-body">Pulihkan Versi v{{ $selectedVersion }}</h3>
                            <p class="text-xs text-muted">Isi seluruh SOP akan dikembalikan ke data versi v{{ $selectedVersion }}</p>
                        </div>
                    </div>

                    <div class="p-3 bg-purple-bg rounded-xl border border-purple-border text-xs text-purple-text leading-relaxed">
                        Tindakan ini akan membuat versi baru aktif <strong>(v{{ ($sop->current_version ?: 1) + 1 }})</strong> dengan status <strong>Final</strong>, berisi salinan seluruh data dan bagan alir dari versi v{{ $selectedVersion }}.
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-sm font-semibold text-body">
                            Catatan Pemulihan <span class="text-danger-text">*</span>
                        </label>
                        <textarea
                            wire:model="catatanRestore"
                            rows="2"
                            placeholder="Contoh: Mengembalikan alur kerja ke versi v{{ $selectedVersion }}"
                            class="form-input rounded-xl py-2 px-3"
                        ></textarea>
                        @error('catatanRestore')
                            <p class="text-xs text-danger-text mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button
                            type="button"
                            wire:click="$set('showRestoreModal', false)"
                            class="btn-secondary text-sm px-4 py-2 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            wire:click="confirmRestore"
                            wire:loading.attr="disabled"
                            class="px-5 py-2 rounded-xl text-sm font-bold text-white bg-purple-600 hover:bg-purple-700 transition-colors shadow-sm flex items-center gap-2 cursor-pointer"
                        >
                            <span wire:loading.remove wire:target="confirmRestore">Pulihkan Versi Ini</span>
                            <span wire:loading wire:target="confirmRestore">Memulihkan...</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- ══════════════════════════════════════
             TIMELINE REVISI SOP
        ═══════════════════════════════════════ --}}
        <div class="card p-6">
            <h2 class="text-base font-bold text-body mb-6 flex items-center gap-2">
                <span class="w-2 h-5 bg-accent rounded-full"></span>
                Daftar Riwayat Revisi &amp; Versi
            </h2>

            @if ($revisions->isEmpty())
                <p class="text-sm text-muted py-6 text-center">Belum ada riwayat revisi tercatat untuk SOP ini.</p>
            @else
                <div class="relative pl-6 sm:pl-8 border-l-2 border-line space-y-6 sm:space-y-8">
                    @foreach ($revisions as $rev)
                        @php
                            $hasSnapshot = !empty($rev->snapshot);
                            $isVersionAction = in_array($rev->action, ['finalized', 'revised', 'restored'], true);
                            $isActiveVersion = ($activeRevisionId !== null && $rev->id === $activeRevisionId && $isVersionAction);
                        @endphp
                        <div class="relative group">
                            {{-- Pin Timeline --}}
                            <div class="absolute -left-[17px] sm:-left-[19px] top-1.5 w-5 h-5 rounded-full border-4 border-surface shadow-sm flex items-center justify-center {{ $isActiveVersion ? 'bg-accent ring-4 ring-accent-muted' : 'bg-line-strong' }}"></div>

                            <div class="bg-surface rounded-xl border {{ $isActiveVersion ? 'border-accent shadow-sm ring-1 ring-accent' : 'border-line shadow-2xs' }} p-4 sm:p-5 transition-all">
                                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pb-3 border-b border-line">
                                    <div class="flex flex-wrap items-center gap-2">
                                        {{-- Badge Versi --}}
                                        <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-accent text-on-accent">
                                            v{{ $rev->version }}
                                        </span>

                                        {{-- Badge Aksi --}}
                                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full border {{ $rev->actionBadgeClasses() }}">
                                            {{ $rev->actionLabel() }}
                                        </span>

                                        @if ($isActiveVersion)
                                            <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-success-bg text-success-text border border-success-border flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 text-success-text" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                                Versi Aktif
                                            </span>
                                        @endif
                                    </div>

                                    <div class="text-xs text-muted flex items-center gap-1.5 flex-shrink-0">
                                        <span>{{ $rev->created_at->isoFormat('D MMMM Y, HH:mm') }}</span>
                                        <span>&bull;</span>
                                        <span>({{ $rev->created_at->diffForHumans() }})</span>
                                    </div>
                                </div>

                                <div class="py-3">
                                    <p class="text-sm text-muted">
                                        Oleh: <strong class="text-body font-semibold">{{ $rev->user?->name ?? 'Pengguna' }}</strong>
                                    </p>
                                    @if ($rev->catatan)
                                        <p class="text-sm text-body mt-1 italic bg-surface-2 p-2.5 rounded-lg border border-line">
                                            "{{ $rev->catatan }}"
                                        </p>
                                    @endif
                                </div>

                                {{-- Tombol Aksi per Baris --}}
                                @if ($hasSnapshot && $isVersionAction)
                                    <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-line justify-end">
                                        @if ($isActiveVersion)
                                            <a href="{{ route('sop.show', $sop) }}" wire:navigate class="btn-secondary text-xs px-3 py-1.5 flex items-center gap-1">
                                                <x-icon name="eye" class="w-3.5 h-3.5" />
                                                <span>Lihat</span>
                                            </a>
                                            <a href="{{ route('sop.print', $sop) }}?auto=1" target="_blank" class="btn-secondary text-xs px-3 py-1.5 flex items-center gap-1">
                                                <x-icon name="printer" class="w-3.5 h-3.5" />
                                                <span>Cetak</span>
                                            </a>
                                            @if (\App\Services\BrowsershotResolver::isAvailable())
                                                <a href="{{ route('sop.pdf', $sop) }}" class="btn-secondary text-xs px-3 py-1.5 flex items-center gap-1">
                                                    <x-icon name="arrow-down-tray" class="w-3.5 h-3.5" />
                                                    <span>Unduh PDF</span>
                                                </a>
                                            @else
                                                <button type="button" disabled
                                                        class="btn-secondary text-xs px-3 py-1.5 flex items-center gap-1 opacity-50 cursor-not-allowed"
                                                        title="PDF otomatis tidak tersedia di server ini. Gunakan Cetak lalu Simpan sebagai PDF.">
                                                    <x-icon name="arrow-down-tray" class="w-3.5 h-3.5" />
                                                    <span>Unduh PDF</span>
                                                </button>
                                            @endif
                                        @else
                                            <a href="{{ route('sop.show.version', ['sop' => $sop, 'version' => $rev->version]) }}" wire:navigate class="btn-secondary text-xs px-3 py-1.5 flex items-center gap-1">
                                                <x-icon name="eye" class="w-3.5 h-3.5" />
                                                <span>Lihat</span>
                                            </a>
                                            <a href="{{ route('sop.version.print', ['sop' => $sop, 'version' => $rev->version]) }}?auto=1" target="_blank" class="btn-secondary text-xs px-3 py-1.5 flex items-center gap-1">
                                                <x-icon name="printer" class="w-3.5 h-3.5" />
                                                <span>Cetak</span>
                                            </a>
                                            @if (\App\Services\BrowsershotResolver::isAvailable())
                                                <a href="{{ route('sop.version.pdf', ['sop' => $sop, 'version' => $rev->version]) }}" class="btn-secondary text-xs px-3 py-1.5 flex items-center gap-1">
                                                    <x-icon name="arrow-down-tray" class="w-3.5 h-3.5" />
                                                    <span>Unduh PDF</span>
                                                </a>
                                            @else
                                                <button type="button" disabled
                                                        class="btn-secondary text-xs px-3 py-1.5 flex items-center gap-1 opacity-50 cursor-not-allowed"
                                                        title="PDF otomatis tidak tersedia di server ini. Gunakan Cetak lalu Simpan sebagai PDF.">
                                                    <x-icon name="arrow-down-tray" class="w-3.5 h-3.5" />
                                                    <span>Unduh PDF</span>
                                                </button>
                                            @endif

                                            {{-- Pulihkan versi ini --}}
                                            @can('restoreVersion', $sop)
                                                @if ($sop->isRevising())
                                                    <button
                                                        type="button"
                                                        disabled
                                                        title="Tidak dapat memulihkan saat SOP sedang dalam mode revisi."
                                                        class="btn-secondary text-xs px-3 py-1.5 opacity-50 cursor-not-allowed flex items-center gap-1"
                                                    >
                                                        <x-icon name="arrow-path" class="w-3.5 h-3.5" />
                                                        <span>Pulihkan</span>
                                                    </button>
                                                @else
                                                    <button
                                                        type="button"
                                                        wire:click="openRestoreModal({{ $rev->id }}, {{ $rev->version }})"
                                                        class="btn-secondary text-xs px-3 py-1.5 flex items-center gap-1 cursor-pointer"
                                                    >
                                                        <x-icon name="arrow-path" class="w-3.5 h-3.5" />
                                                        <span>Pulihkan versi ini</span>
                                                    </button>
                                                @endif
                                            @endcan
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    @else
        {{-- ══════════════════════════════════════
             RIWAYAT LINTAS SOP (/riwayat & /history)
        ═══════════════════════════════════════ --}}
        <div class="card p-6 space-y-6">
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 border-b border-line pb-4">
                <div>
                    <h1 class="text-xl font-bold text-body flex items-center gap-2">
                        <span class="w-2 h-5 bg-accent rounded-full"></span>
                        Riwayat Aktivitas &amp; Revisi Seluruh SOP
                    </h1>
                    <p class="text-xs text-muted mt-0.5">
                        Rekam jejak pembuatan, finalisasi, revisi, pemulihan, dan duplikasi SOP di lingkungan BPS Bangka Barat.
                    </p>
                </div>
            </div>

            {{-- Filter Bar --}}
            <div class="bg-surface-2 rounded-xl border border-line p-4">
                <div class="grid grid-cols-12 gap-3 items-end">
                    <div class="col-span-6 relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <x-icon name="magnifying-glass" class="w-4 h-4 text-muted" />
                        </div>
                        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau nomor SOP" class="form-input h-10 pl-9 text-sm rounded-lg">
                    </div>
                    <div class="col-span-3">
                        <select wire:model.live="filterAction" class="form-input h-10 pl-3 pr-9 py-0 text-sm rounded-lg" aria-label="Filter Aksi">
                            <option value="">Semua aksi</option>
                            <option value="created">Dibuat</option>
                            <option value="finalized">Difinalkan</option>
                            <option value="revised">Direvisi</option>
                            <option value="restored">Dipulihkan</option>
                            <option value="duplicated">Diduplikasi</option>
                        </select>
                    </div>
                    <div class="col-span-3">
                        <select wire:model.live="filterSopId" class="form-input h-10 pl-3 pr-9 py-0 text-sm rounded-lg" aria-label="Filter SOP">
                            <option value="">Semua SOP</option>
                            @foreach ($allSops as $s)
                                <option value="{{ $s->id }}">{{ $s->nama_sop }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <p class="text-sm text-muted">{{ $revisions->total() }} aktivitas ditemukan</p>

            {{-- Timeline Lintas SOP --}}
            @if ($revisions->isEmpty())
                <div class="flex flex-col items-center justify-center py-12 px-4 text-center">
                    <div class="w-14 h-14 rounded-2xl bg-accent-muted text-accent-text flex items-center justify-center mb-3">
                        <x-icon name="clock" class="w-7 h-7" />
                    </div>
                    <h3 class="text-base font-bold text-body">Tidak ada aktivitas yang cocok</h3>
                    <p class="text-xs text-muted mt-1 max-w-sm">
                        Tidak ada aktivitas revisi sesuai filter yang dipilih.
                    </p>
                    <div class="flex items-center gap-3 mt-4">
                        <button type="button" wire:click="resetFilters" class="btn-secondary text-xs px-4 py-2">Reset Filter</button>
                        <a href="{{ route('sop.index') }}" wire:navigate class="btn-primary text-xs px-4 py-2">Buka Daftar SOP</a>
                    </div>
                </div>
            @else
                <ul class="space-y-3">
                    @foreach ($revisions as $rev)
                        <li class="flex items-start gap-3.5 p-3 rounded-xl border border-line hover:border-line-strong bg-surface shadow-2xs transition-all">
                            <div class="w-8 h-8 rounded-full bg-accent-muted flex items-center justify-center shrink-0 mt-0.5">
                                <span class="text-accent-text text-[10px] font-bold">{{ strtoupper(substr($rev->user?->name ?? '?', 0, 1)) }}</span>
                            </div>

                            <div class="flex-1 min-w-0">
                                <p class="text-sm text-body leading-snug">
                                    <strong class="font-semibold text-body">{{ $rev->user?->name ?? 'Pengguna' }}</strong>
                                    {{ $rev->actionVerb() }}
                                    @if ($rev->sop)
                                        <a href="{{ route('sop.show.history', $rev->sop) }}?dari=riwayat&balik={{ urlencode(request()->getRequestUri()) }}" wire:navigate class="font-medium text-accent-text hover:underline">{{ $rev->sop->nama_sop }}</a>
                                        <span class="text-[10px] tabular-nums whitespace-nowrap text-muted bg-surface-2 border border-line px-1.5 py-0.5 rounded ml-1" title="{{ $rev->sop->nomor_sop ?: '-' }}">{{ $rev->sop->nomor_sop ?: '-' }}</span>
                                    @else
                                        <span class="text-muted italic">SOP terhapus</span>
                                    @endif
                                    <span class="text-[10px] font-semibold text-muted bg-surface-2 px-1.5 py-0.5 rounded ml-1">v{{ $rev->version }}</span>
                                </p>

                                @if ($rev->catatan && !in_array($rev->action, ['created', 'finalized', 'duplicated']))
                                    <p class="text-xs text-body mt-1 italic bg-surface-2 p-1.5 rounded border border-line">"{{ $rev->catatan }}"</p>
                                @endif

                                <p class="text-[11px] text-muted mt-1 flex items-center gap-2">
                                    <span>{{ $rev->created_at->isoFormat('D MMMM Y, HH:mm') }}</span>
                                    @if ($rev->sop)
                                        <span>&bull;</span>
                                        <a href="{{ route('sop.show.history', $rev->sop) }}?dari=riwayat&balik={{ urlencode(request()->getRequestUri()) }}" wire:navigate class="text-accent-text hover:underline font-medium">Lihat timeline &rarr;</a>
                                    @endif
                                </p>
                            </div>
                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full border shrink-0 {{ $rev->actionBadgeClasses() }}">{{ $rev->actionLabel() }}</span>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-4 pt-4 border-t border-line">
                    <div class="flex items-center gap-2 text-sm text-muted whitespace-nowrap shrink-0">
                        <span>Tampilkan</span>
                        <select wire:model.live="perPage" aria-label="Jumlah aktivitas per halaman"
                            class="form-input w-auto h-9 min-w-[72px] pl-3 pr-8 py-0 text-sm leading-normal rounded-lg tabular-nums cursor-pointer">
                            <option value="20">20</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span>per halaman</span>
                    </div>
                    {{ $revisions->links() }}
                </div>
            @endif
        </div>
    @endif

</div>
