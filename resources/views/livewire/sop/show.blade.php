<div class="max-w-[1400px] mx-auto space-y-6 pb-12">
    {{-- Notifikasi Flash Session --}}
    @if (session()->has('success'))
        <div role="alert"
            class="p-4 rounded-xl bg-success-bg border border-success-border text-success-text flex items-center justify-between shadow-xs">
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

    @if (session()->has('error'))
        <div role="alert"
            class="p-4 rounded-xl bg-danger-bg border border-danger-border text-danger-text flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-full bg-surface flex items-center justify-center shrink-0">
                    <x-icon name="exclamation-triangle" class="w-5 h-5 text-danger-text" />
                </div>
                <div>
                    <h4 class="text-sm font-bold text-danger-text">Perhatian</h4>
                    <p class="text-xs text-danger-text">{{ session('error') }}</p>
                </div>
            </div>
            <button type="button" @click="$el.parentElement.remove()" aria-label="Tutup peringatan" class="p-1.5 rounded-lg text-danger-text hover:opacity-80 transition-colors cursor-pointer">
                <x-icon name="x-mark" class="w-4 h-4" />
            </button>
        </div>
    @endif

    {{-- Banner Versi Lama --}}
    @if ($isOldVersion)
        <div
            class="p-4 sm:p-5 rounded-2xl bg-surface-2 border-2 border-line-strong text-body flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-sm">
            <div class="flex items-center gap-3">
                <div
                    class="w-10 h-10 rounded-full bg-surface text-body border border-line flex items-center justify-center shrink-0">
                    <x-icon name="clock" class="w-5 h-5" />
                </div>
                <div>
                    <h4 class="text-sm sm:text-base font-bold text-body">Melihat Versi Lama (v{{ $version }})
                    </h4>
                    <p class="text-xs sm:text-sm text-muted mt-0.5">
                        Anda melihat versi lama v{{ $version }}. Ini bukan versi aktif.
                    </p>
                </div>
            </div>
            <a href="{{ route('sop.show', $sop) }}" wire:navigate
                class="btn-primary text-xs sm:text-sm font-bold px-4 py-2 shrink-0">
                Kembali ke Versi Aktif (v{{ $sop->current_version ?: 1 }}) &rarr;
            </a>
        </div>
    @endif

    @if (!$displaySop)
        <div class="card p-12 text-center space-y-4">
            <div class="w-16 h-16 rounded-full bg-surface-2 text-muted flex items-center justify-center mx-auto">
                <x-icon name="document-text" class="w-8 h-8" />
            </div>
            <h2 class="text-lg font-bold text-body">Data versi ini tidak tersedia</h2>
            <p class="text-sm text-muted max-w-md mx-auto">
                Versi v{{ $version }} tidak memiliki data snapshot final atau merupakan catatan peristiwa.
            </p>
            <div class="pt-2">
                <a href="{{ route('sop.show', $sop) }}" wire:navigate
                    class="btn-primary text-sm font-semibold px-5 py-2">
                    Kembali ke Versi Aktif
                </a>
            </div>
        </div>
    @else
        {{-- Header & Aksi --}}
        @php
            $headerTitle = $displaySop->nama_sop ?: 'Draft SOP';
            $headerVersion = $isOldVersion ? $version : ($sop->current_version ?: 1);
            $headerNomor = $displaySop->nomor_sop ?: 'Belum ada nomor';
            $headerTim = \App\Support\Cover::namaTimTampil($displaySop->bagian_tim_kerja) ?: 'Belum ditentukan tim kerja';
            $currentUser = auth()->user();
            $isOtherTeamReadOnly = $currentUser instanceof \App\Models\User
                && $currentUser->isTim()
                && (int) $sop->owner_team_id !== (int) $currentUser->team_id;
            $ownerTeamLabel = $sop->ownerTeam?->nama ?: ($sop->team?->nama ?: ($headerTim ?: 'Tim Lain'));
        @endphp

        @if ($isOtherTeamReadOnly)
            <div role="status"
                class="p-3.5 sm:px-5 rounded-xl bg-surface-2 border border-line text-body flex items-center gap-2.5 text-xs sm:text-sm shadow-2xs">
                <x-icon name="eye" class="w-4 h-4 text-accent-text shrink-0" />
                <span class="font-medium">SOP milik <strong>{{ $ownerTeamLabel }}</strong>. Baca saja.</span>
            </div>
        @endif
        <div class="card p-5 space-y-3">
            {{-- Baris 1: Tombol kembali + judul selebar penuh --}}
            <div class="flex items-start gap-2.5 min-w-0">
                <a href="{{ route('sop.index') }}" wire:navigate
                    aria-label="Kembali ke Daftar SOP"
                    class="shrink-0 mt-0.5 p-1.5 -ml-1.5 rounded-lg text-muted hover:text-body hover:bg-surface-2 transition-colors"
                    title="Kembali ke Daftar SOP">
                    <x-icon name="arrow-left" class="w-5 h-5" />
                </a>
                <h1 class="text-xl font-bold text-body leading-snug line-clamp-3 min-w-0 flex-1 break-words"
                    title="{{ $headerTitle }}">{{ $headerTitle }}</h1>
            </div>

            {{-- Baris 2: Meta kiri + kelompok tombol kanan --}}
            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <div class="flex flex-wrap items-center gap-2 min-w-0">
                    @if ($sop->status === 'final')
                        <span class="badge-final shrink-0">Final</span>
                    @else
                        <span class="badge-draft shrink-0">Draft</span>
                    @endif
                    <span
                        class="text-xs font-semibold text-accent-text bg-accent-muted border border-accent px-2 py-0.5 rounded shrink-0">
                        v{{ $headerVersion }}@if ($isOldVersion) (Arsip)@endif
                    </span>
                    <span class="text-xs text-muted min-w-0 break-words">
                        <span class="tabular-nums whitespace-nowrap" title="{{ $headerNomor }}">{{ $headerNomor }}</span>
                        @if ($currentUser?->isAdmin() && ! $isOldVersion && $sop->isFinal())
                            <button type="button" wire:click="openCorrectNumberModal"
                                class="ml-1.5 inline-flex items-center gap-1 text-[11px] font-semibold text-accent-text hover:underline cursor-pointer">
                                Koreksi Nomor
                            </button>
                        @endif
                        &bull; {{ $headerTim }}
                    </span>
                </div>

                {{-- Kelompok Tombol Desktop/Tablet (>= 640px) --}}
                <div data-sop-header-actions class="hidden sm:flex items-center gap-2 whitespace-nowrap shrink-0">
                    {{-- Riwayat --}}
                    <a href="{{ route('sop.show.history', $sop) }}?dari=detail" wire:navigate
                        class="btn-secondary h-10 py-0 px-3.5 text-sm flex items-center gap-1.5 whitespace-nowrap shrink-0">
                        <x-icon name="clock" class="w-4 h-4 shrink-0" />
                        <span>Riwayat</span>
                    </a>

                    @if (!$isOldVersion)
                        {{-- Edit SOP --}}
                        @can('update', $sop)
                            <a href="{{ route('sop.edit', $sop) }}" wire:navigate
                                class="btn-secondary h-10 py-0 px-3.5 text-sm flex items-center gap-1.5 whitespace-nowrap shrink-0">
                                <x-icon name="pencil-square" class="w-4 h-4 shrink-0" />
                                <span>Edit SOP</span>
                            </a>
                        @endcan

                        {{-- Unduh PDF --}}
                        @if (\App\Services\BrowsershotResolver::isAvailable())
                            <a href="{{ route('sop.pdf', $sop) }}" x-data="{ downloading: false }"
                                @click="downloading = true; setTimeout(() => downloading = false, 7000)"
                                :class="downloading ? 'opacity-70 pointer-events-none cursor-wait' : ''"
                                class="btn-secondary h-10 py-0 px-3.5 text-sm flex items-center gap-1.5 whitespace-nowrap shrink-0">
                                <x-icon name="arrow-down-tray" class="w-4 h-4 shrink-0" />
                                <span x-text="downloading ? 'Membuat PDF...' : 'Unduh PDF'"></span>
                            </a>
                        @else
                            <button type="button" disabled
                                class="btn-secondary h-10 py-0 px-3.5 text-sm flex items-center gap-1.5 whitespace-nowrap shrink-0 opacity-50 cursor-not-allowed"
                                title="PDF otomatis tidak tersedia di server ini. Gunakan Cetak lalu Simpan sebagai PDF.">
                                <x-icon name="arrow-down-tray" class="w-4 h-4 shrink-0" />
                                <span>Unduh PDF</span>
                            </button>
                        @endif

                        {{-- Cetak SOP --}}
                        <a href="{{ route('sop.print', $sop) }}?auto=1" target="_blank"
                            class="btn-primary h-10 py-0 px-3.5 text-sm flex items-center gap-1.5 whitespace-nowrap shrink-0 shadow-sm">
                            <x-icon name="printer" class="w-4 h-4 shrink-0" />
                            <span>Cetak SOP</span>
                        </a>
                    @else
                        {{-- Unduh PDF Versi Lama --}}
                        @if (\App\Services\BrowsershotResolver::isAvailable())
                            <a href="{{ route('sop.version.pdf', ['sop' => $sop, 'version' => $version]) }}"
                                x-data="{ downloading: false }"
                                @click="downloading = true; setTimeout(() => downloading = false, 7000)"
                                :class="downloading ? 'opacity-70 pointer-events-none cursor-wait' : ''"
                                class="btn-secondary h-10 py-0 px-3.5 text-sm flex items-center gap-1.5 whitespace-nowrap shrink-0">
                                <x-icon name="arrow-down-tray" class="w-4 h-4 shrink-0" />
                                <span x-text="downloading ? 'Membuat PDF...' : 'Unduh PDF v{{ $version }}'"></span>
                            </a>
                        @else
                            <button type="button" disabled
                                class="btn-secondary h-10 py-0 px-3.5 text-sm flex items-center gap-1.5 whitespace-nowrap shrink-0 opacity-50 cursor-not-allowed"
                                title="PDF otomatis tidak tersedia di server ini. Gunakan Cetak lalu Simpan sebagai PDF.">
                                <x-icon name="arrow-down-tray" class="w-4 h-4 shrink-0" />
                                <span>Unduh PDF v{{ $version }}</span>
                            </button>
                        @endif

                        {{-- Cetak SOP Versi Lama --}}
                        <a href="{{ route('sop.version.print', ['sop' => $sop, 'version' => $version]) }}?auto=1"
                            target="_blank" class="btn-primary h-10 py-0 px-3.5 text-sm flex items-center gap-1.5 whitespace-nowrap shrink-0 shadow-sm">
                            <x-icon name="printer" class="w-4 h-4 shrink-0" />
                            <span>Cetak v{{ $version }}</span>
                        </a>
                    @endif
                </div>

                {{-- Kelompok Tombol Mobile (< 640px): Dropdown Aksi + Cetak SOP --}}
                <div class="flex sm:hidden items-center gap-2 whitespace-nowrap shrink-0">
                    <x-dropdown-teleport id="sop-detail-actions-{{ $sop->id }}" width="w-52">
                        <x-slot:trigger>
                            <button type="button"
                                class="btn-secondary h-10 py-0 px-3 text-sm flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer"
                                aria-label="Menu Aksi">
                                <span>Aksi</span>
                                <x-icon name="chevron-down" class="w-4 h-4 shrink-0" />
                            </button>
                        </x-slot:trigger>

                        <a href="{{ route('sop.show.history', $sop) }}?dari=detail" wire:navigate class="dropdown-item">
                            <x-icon name="clock" class="w-4 h-4 shrink-0" />
                            <span>Riwayat</span>
                        </a>

                        @if (!$isOldVersion)
                            @can('update', $sop)
                                <a href="{{ route('sop.edit', $sop) }}" wire:navigate class="dropdown-item">
                                    <x-icon name="pencil-square" class="w-4 h-4 shrink-0" />
                                    <span>Edit SOP</span>
                                </a>
                            @endcan

                            @if (\App\Services\BrowsershotResolver::isAvailable())
                                <a href="{{ route('sop.pdf', $sop) }}" class="dropdown-item">
                                    <x-icon name="arrow-down-tray" class="w-4 h-4 shrink-0" />
                                    <span>Unduh PDF</span>
                                </a>
                            @else
                                <button type="button" disabled
                                    class="dropdown-item opacity-50 cursor-not-allowed"
                                    title="PDF otomatis tidak tersedia di server ini. Gunakan Cetak lalu Simpan sebagai PDF.">
                                    <x-icon name="arrow-down-tray" class="w-4 h-4 shrink-0" />
                                    <span>Unduh PDF</span>
                                </button>
                            @endif
                        @else
                            @if (\App\Services\BrowsershotResolver::isAvailable())
                                <a href="{{ route('sop.version.pdf', ['sop' => $sop, 'version' => $version]) }}" class="dropdown-item">
                                    <x-icon name="arrow-down-tray" class="w-4 h-4 shrink-0" />
                                    <span>Unduh PDF v{{ $version }}</span>
                                </a>
                            @else
                                <button type="button" disabled
                                    class="dropdown-item opacity-50 cursor-not-allowed"
                                    title="PDF otomatis tidak tersedia di server ini. Gunakan Cetak lalu Simpan sebagai PDF.">
                                    <x-icon name="arrow-down-tray" class="w-4 h-4 shrink-0" />
                                    <span>Unduh PDF v{{ $version }}</span>
                                </button>
                            @endif
                        @endif
                    </x-dropdown-teleport>

                    @if (!$isOldVersion)
                        <a href="{{ route('sop.print', $sop) }}?auto=1" target="_blank"
                            class="btn-primary h-10 py-0 px-3.5 text-sm flex items-center gap-1.5 whitespace-nowrap shrink-0 shadow-sm">
                            <x-icon name="printer" class="w-4 h-4 shrink-0" />
                            <span>Cetak SOP</span>
                        </a>
                    @else
                        <a href="{{ route('sop.version.print', ['sop' => $sop, 'version' => $version]) }}?auto=1"
                            target="_blank" class="btn-primary h-10 py-0 px-3.5 text-sm flex items-center gap-1.5 whitespace-nowrap shrink-0 shadow-sm">
                            <x-icon name="printer" class="w-4 h-4 shrink-0" />
                            <span>Cetak v{{ $version }}</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>

        @php
            $paginator = app(\App\Services\SopPaginator::class);
            $pagination = $paginator->paginateMemoized($displaySop, $executors, $activities);
        @endphp

        <x-doc-scaler :pageNumber="1" :totalPages="$pagination['total_pages'] + 1" title="Lembar 1: Cover Dokumen">
            @include('sop.partials.cover', ['data' => $displaySop])
        </x-doc-scaler>

        {{-- Lembar 2..N: Tabel SOP (Auto-scale Container) --}}
        <div
            class="sticky top-0 z-10 bg-surface/95 backdrop-blur border-b border-line py-2 px-4 flex items-center gap-2 text-xs">
            <span class="font-semibold text-body">Total {{ $pagination['total_pages'] + 1 }} lembar</span>
            <span class="text-muted">|</span>
            <span class="text-muted">Lompat ke:</span>
            <div class="flex flex-wrap gap-1">
                <a href="#sop-page-1" class="px-2 py-0.5 rounded bg-surface-2 hover:bg-accent-muted hover:text-accent-text text-body border border-line">1</a>
                @foreach (range(2, $pagination['total_pages'] + 1) as $n)
                    <a href="#sop-page-{{ $n }}"
                        class="px-2 py-0.5 rounded bg-surface-2 hover:bg-accent-muted hover:text-accent-text text-body border border-line">{{ $n }}</a>
                @endforeach
            </div>
        </div>

        @foreach ($pagination['pages'] as $page)
            <x-doc-scaler :pageNumber="$page['page_number']" :totalPages="$pagination['total_pages'] + 1"
                title="Lembar {{ $page['page_number'] }}: Tabel SOP ({{ $page['page_number'] }} dari {{ $pagination['total_pages'] + 1 }})">
                @include('sop.partials.table', [
                    'sop' => $displaySop,
                    'executors' => $executors,
                    'activities' => $activities,
                    'pagination' => ['pages' => [$page], 'total_pages' => $pagination['total_pages']],
                ])
            </x-doc-scaler>
        @endforeach
    @endif

    @if ($showCorrectNumberModal)
        <div role="dialog" aria-modal="true" aria-labelledby="modal-correct-number-title"
            @keydown.escape.window="$wire.set('showCorrectNumberModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div class="bg-surface text-body rounded-2xl p-6 max-w-md w-full shadow-2xl border border-line space-y-4">
                <div class="flex items-center justify-between border-b border-line pb-3">
                    <div>
                        <h2 id="modal-correct-number-title" class="text-lg font-bold text-body">Koreksi Nomor SOP</h2>
                        <p class="text-xs text-muted">Khusus Admin untuk menyesuaikan nomor urut &amp; tahun SOP Final</p>
                    </div>
                    <button type="button" wire:click="$set('showCorrectNumberModal', false)" aria-label="Tutup modal"
                        class="text-muted hover:text-body cursor-pointer">
                        <x-icon name="x-mark" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit.prevent="saveCorrectNumber" class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="correct-nomor-urut" class="block text-sm font-medium text-body mb-1">Nomor Urut</label>
                            <input id="correct-nomor-urut" type="number" min="1" max="999" step="1"
                                wire:model.live="correctNomorUrut" class="form-input min-h-[44px] tabular-nums" required>
                            @error('correctNomorUrut')
                                <p class="text-xs text-danger-text mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="correct-nomor-tahun" class="block text-sm font-medium text-body mb-1">Tahun</label>
                            <input id="correct-nomor-tahun" type="number" min="2000"
                                max="{{ (int) now('Asia/Jakarta')->format('Y') + 1 }}" step="1"
                                wire:model.live="correctNomorTahun" class="form-input min-h-[44px] tabular-nums" required>
                            @error('correctNomorTahun')
                                <p class="text-xs text-danger-text mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @if ($correctUsedNumbersInfo)
                        <div class="p-3 rounded-xl bg-surface-2 border border-line text-xs text-muted leading-relaxed">
                            @if (! empty($correctUsedNumbersInfo['used']))
                                <span>
                                    Sudah terpakai ({{ $correctUsedNumbersInfo['kode'] }}/{{ $correctUsedNumbersInfo['tahun'] }}):
                                    <strong class="text-body font-mono tabular-nums">{{ implode(', ', array_map(fn ($n) => str_pad((string) $n, 2, '0', STR_PAD_LEFT), $correctUsedNumbersInfo['used'])) }}</strong>.
                                </span>
                            @else
                                <span>
                                    Belum ada nomor lain untuk {{ $correctUsedNumbersInfo['kode'] }}/{{ $correctUsedNumbersInfo['tahun'] }}.
                                </span>
                            @endif
                        </div>
                    @endif

                    <div class="flex items-center justify-end gap-3 pt-2 border-t border-line">
                        <button type="button" wire:click="$set('showCorrectNumberModal', false)"
                            class="btn-secondary min-h-[44px] px-4 py-2 text-sm cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled"
                            class="btn-primary min-h-[44px] px-5 py-2 text-sm cursor-pointer">
                            Simpan Nomor
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
