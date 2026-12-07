<div class="max-w-[1400px] mx-auto space-y-6 pb-12">

    {{-- Notifikasi Flash Session --}}
    @if (session()->has('success'))
        <div role="alert"
            class="p-4 rounded-xl bg-success-bg border border-[var(--success-border)] text-success-text flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-full bg-surface/40 flex items-center justify-center shrink-0">
                    <x-icon name="check-circle" class="w-5 h-5 text-success-text" />
                </div>
                <div>
                    <h4 class="text-sm font-bold text-success-text">Berhasil!</h4>
                    <p class="text-xs text-success-text">{{ session('success') }}</p>
                </div>
            </div>
            <button type="button" @click="$el.parentElement.remove()" aria-label="Tutup notifikasi"
                class="p-1.5 rounded-lg text-success-text hover:opacity-80 transition-colors cursor-pointer">
                <x-icon name="x-mark" class="w-4 h-4" />
            </button>
        </div>
    @endif

    {{-- ══════════════════════════════════════
         MODAL KONFIRMASI HAPUS (DUA LANGKAH)
    ═══════════════════════════════════════ --}}
    @if ($showDeleteModal)
        <div role="dialog" aria-modal="true" aria-labelledby="modal-delete-sop-title"
            @keydown.escape.window="$wire.set('showDeleteModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div class="bg-surface text-body rounded-2xl p-6 max-w-md w-full shadow-2xl border border-line space-y-4">
                <div class="flex items-center gap-3 text-danger-text">
                    <div class="w-10 h-10 rounded-full bg-danger-bg flex items-center justify-center shrink-0">
                        <x-icon name="trash" class="w-5 h-5 text-danger-text" />
                    </div>
                    <div>
                        <h3 id="modal-delete-sop-title" class="text-base font-bold text-body">Konfirmasi Hapus SOP</h3>
                        <p class="text-xs text-muted">Tindakan ini memerlukan konfirmasi</p>
                    </div>
                </div>

                <p class="text-sm text-body leading-relaxed">
                    Hapus SOP <strong>"{{ $deletingSopName }}"</strong>? Tindakan ini menyembunyikan SOP ke kotak
                    sampah.
                </p>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-line">
                    <button type="button" wire:click="$set('showDeleteModal', false)"
                        class="btn-secondary min-h-[44px] text-sm px-4 py-2 cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="confirmDelete" wire:loading.attr="disabled"
                        class="btn-danger min-h-[44px] px-5 py-2 cursor-pointer">
                        <span wire:loading.remove wire:target="confirmDelete">Ya, Hapus SOP</span>
                        <span wire:loading wire:target="confirmDelete">Menghapus...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════
         1. HEADER & BREADCRUMB
    ═══════════════════════════════════════ --}}
    <div class="card p-5 space-y-3">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-muted">
            <a href="{{ route('dashboard') }}" wire:navigate class="hover:text-body transition-colors">Dashboard</a>
            <span>/</span>
            <span class="text-body font-medium">Daftar SOP</span>
            @if ($kategori === 'inovasi')
                <span>/</span>
                <span class="text-warning-text font-semibold">SOP Inovasi</span>
            @elseif ($tim && $selectedTeam)
                <span>/</span>
                <span class="text-accent-text font-semibold">{{ $selectedTeam->nama }}</span>
            @endif
        </nav>

        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pt-1">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-body flex items-center gap-2.5">
                    <span class="w-2.5 h-6 bg-accent rounded-full"></span>
                    Daftar Standar Operasional Prosedur (SOP)
                </h1>
                <p class="text-xs sm:text-sm text-muted mt-1">
                    Kelola dan telusuri seluruh SOP operasional terstruktur per tim dan inovasi mandiri.
                </p>
            </div>

            <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end shrink-0">
                @if (!$isTimOtherView)
                    @can('viewTrash', \App\Models\Sop::class)
                        <a href="{{ route('sop.trash') }}" wire:navigate
                            class="btn-secondary text-xs sm:text-sm flex items-center gap-1.5 py-2 min-h-[44px]">
                            <x-icon name="trash" class="w-4 h-4" />
                            <span>Kotak Sampah</span>
                        </a>
                    @endcan

                    @can('create', \App\Models\Sop::class)
                        @php
                            $createParams = [];
                            if ($kategori === 'inovasi') {
                                $createParams = ['kategori' => 'inovasi'];
                            } elseif ($kategori === 'reguler' && !empty($tim) && $tim !== 'none') {
                                $createParams = ['kategori' => 'reguler', 'tim' => $tim];
                            } else {
                                $createParams = ['kategori' => 'reguler'];
                            }
                        @endphp

                        <a href="{{ route('sop.create', $createParams) }}" wire:navigate
                            class="btn-primary text-xs sm:text-sm flex items-center gap-1.5 py-2.5 px-4 shadow-sm min-h-[44px] whitespace-nowrap">
                            <x-icon name="plus" class="w-4 h-4" />
                            <span>Buat SOP Baru</span>
                        </a>
                    @endcan
                @endif
            </div>
        </div>

        @if ($canSwitchPandangan)
            <div class="pt-3 border-t border-line flex flex-wrap items-center justify-between gap-2">
                <div class="inline-flex items-center gap-1 rounded-xl bg-surface-2 border border-line p-1 text-xs" role="tablist" aria-label="Pandangan SOP">
                    <button type="button" role="tab" aria-selected="{{ $pandangan === 'saya' ? 'true' : 'false' }}"
                        wire:click="$set('pandangan', 'saya')"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-semibold transition-colors cursor-pointer {{ $pandangan === 'saya' ? 'bg-accent text-on-accent shadow-2xs' : 'text-muted hover:text-body' }}">
                        <span>SOP Tim Saya</span>
                        <span class="tabular-nums text-[11px] px-1.5 py-0.5 rounded-full {{ $pandangan === 'saya' ? 'bg-surface/20 text-on-accent' : 'bg-surface text-muted border border-line' }}">
                            {{ $ownTeamTotalCount }}
                        </span>
                    </button>
                    <button type="button" role="tab" aria-selected="{{ $pandangan === 'lain' ? 'true' : 'false' }}"
                        wire:click="$set('pandangan', 'lain')"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-semibold transition-colors cursor-pointer {{ $pandangan === 'lain' ? 'bg-accent text-on-accent shadow-2xs' : 'text-muted hover:text-body' }}">
                        <span>SOP Tim Lain (baca saja)</span>
                        <span class="tabular-nums text-[11px] px-1.5 py-0.5 rounded-full {{ $pandangan === 'lain' ? 'bg-surface/20 text-on-accent' : 'bg-surface text-muted border border-line' }}">
                            {{ $otherTeamsFinalCount }}
                        </span>
                    </button>
                </div>

                @if ($isTimOtherView)
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-surface-2 text-muted border border-line">
                            <x-icon name="eye" class="w-3.5 h-3.5" />
                            <span>Baca saja &bull; Hanya SOP Final</span>
                        </span>
                        <button type="button" wire:click="$set('pandangan', 'saya')"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-accent-text hover:underline transition-colors cursor-pointer shrink-0">
                            <x-icon name="arrow-left" class="w-3.5 h-3.5" />
                            <span>Kembali ke SOP tim saya</span>
                        </button>
                    </div>
                @else
                    <button type="button" wire:click="$set('pandangan', 'lain')"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-accent-text hover:underline transition-colors cursor-pointer shrink-0">
                        <span>Lihat SOP tim lain ({{ $otherTeamsFinalCount }})</span>
                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                    </button>
                @endif
            </div>
        @endif
    </div>

    {{-- ══════════════════════════════════════
         2. DUA TAB BESAR KATEGORI
    ═══════════════════════════════════════ --}}
    <div role="tablist" aria-label="Kategori SOP" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        {{-- Tab 1: SOP Teknis & Non Teknis --}}
        <button type="button" role="tab" aria-selected="{{ $kategori === 'reguler' ? 'true' : 'false' }}"
            wire:click="$set('kategori', 'reguler')"
            class="p-4 rounded-xl border text-left transition-all duration-150 flex items-center justify-between cursor-pointer min-h-[64px]
                   {{ $kategori === 'reguler'
                       ? 'bg-surface border-accent-text ring-2 ring-accent-text/20 shadow-sm'
                       : 'bg-surface-2 hover:bg-surface border-line text-muted' }}">
            <div class="flex items-center gap-3">
                <div
                    class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0
                            {{ $kategori === 'reguler' ? 'bg-accent text-white' : 'bg-surface border border-line text-muted' }}">
                    <x-icon name="document-text" class="w-5 h-5" />
                </div>
                <div>
                    <h2 class="text-sm font-bold {{ $kategori === 'reguler' ? 'text-body' : 'text-body' }}">
                        SOP Teknis &amp; Non Teknis
                    </h2>
                    <p class="text-xs text-muted">SOP resmi per Tim Kerja</p>
                </div>
            </div>
            <span
                class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold
                         {{ $kategori === 'reguler' ? 'bg-surface-2 text-accent-text border border-line' : 'bg-surface text-muted border border-line' }}">
                {{ $totalRegulerCount }} SOP
            </span>
        </button>

        {{-- Tab 2: SOP Inovasi --}}
        <button type="button" role="tab" aria-selected="{{ $kategori === 'inovasi' ? 'true' : 'false' }}"
            wire:click="$set('kategori', 'inovasi')"
            class="p-4 rounded-xl border text-left transition-all duration-150 flex items-center justify-between cursor-pointer min-h-[64px]
                   {{ $kategori === 'inovasi'
                       ? 'bg-surface border-orange ring-2 ring-orange/20 shadow-sm'
                       : 'bg-surface-2 hover:bg-surface border-line text-muted' }}">
            <div class="flex items-center gap-3">
                <div
                    class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0
                            {{ $kategori === 'inovasi' ? 'bg-orange text-white' : 'bg-surface border border-line text-muted' }}">
                    <x-icon name="light-bulb" class="w-5 h-5" />
                </div>
                <div>
                    <h2 class="text-sm font-bold {{ $kategori === 'inovasi' ? 'text-body' : 'text-body' }}">
                        SOP Inovasi
                    </h2>
                    <p class="text-xs text-muted">Inisiatif mandiri tanpa tim</p>
                </div>
            </div>
            <span
                class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold
                         {{ $kategori === 'inovasi' ? 'bg-warning-bg text-warning-text' : 'bg-surface text-muted border border-line' }}">
                {{ $totalInovasiCount }} SOP
            </span>
        </button>
    </div>

    {{-- ══════════════════════════════════════
         3. CHIP FILTER TIM (HANYA TAB REGULER)
    ═══════════════════════════════════════ --}}
    @if ($kategori === 'reguler' && !empty($activeTeams) && $activeTeams->isNotEmpty())
        <div class="bg-surface rounded-xl p-3 shadow-xs border border-line">
            <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs no-scrollbar">
                @if (!$isTimRestrictedView)
                    {{-- Chip: Semua Tim --}}
                    <button type="button" wire:click="$set('tim', '')"
                        :aria-pressed="{{ $tim === '' || $tim === null ? 'true' : 'false' }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-medium whitespace-nowrap transition-colors cursor-pointer min-h-[36px]
                               {{ $tim === '' || $tim === null
                                   ? 'bg-accent text-white shadow-xs'
                                   : 'bg-surface-2 text-body hover:opacity-90 border border-line' }}">
                        <span>{{ $isTimOtherView ? 'Semua Tim Lain' : 'Semua Tim' }}</span>
                        <span
                            class="text-[11px] px-1.5 py-0.5 rounded-full {{ $tim === '' || $tim === null ? 'bg-surface/20 text-on-accent' : 'bg-surface text-muted' }}">
                            {{ $totalRegulerCount }}
                        </span>
                    </button>
                @endif

                {{-- Chip per Tim Aktif --}}
                @foreach ($activeTeams as $t)
                    @php
                        $cnt = $teamSopCounts[$t->id] ?? 0;
                        $isSelected = (string) $tim === (string) $t->id;
                    @endphp
                    <button type="button" wire:click="$set('tim', '{{ $t->id }}')"
                        aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-medium whitespace-nowrap transition-colors cursor-pointer min-h-[36px]
                               {{ $isSelected
                                   ? 'bg-accent text-white shadow-xs'
                                   : 'bg-surface-2 text-body hover:opacity-90 border border-line' }}"
                        title="{{ $t->nama }}">
                        <span class="max-w-[200px] truncate">{{ $t->nama }}</span>
                        <span
                            class="text-[11px] px-1.5 py-0.5 rounded-full {{ $isSelected ? 'bg-surface/20 text-on-accent' : 'bg-surface text-muted' }}">
                            {{ $cnt }}
                        </span>
                    </button>
                @endforeach

                {{-- Chip: Belum Ada Tim (Bila ada SOP tanpa tim) --}}
                @if ($unassignedRegulerCount > 0)
                    @php $isUnassignedSelected = ($tim === 'none'); @endphp
                    <button type="button" wire:click="$set('tim', 'none')"
                        aria-pressed="{{ $isUnassignedSelected ? 'true' : 'false' }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-medium whitespace-nowrap transition-colors cursor-pointer min-h-[36px]
                               {{ $isUnassignedSelected
                                   ? 'bg-amber-600 text-white shadow-xs'
                                   : 'bg-warning-bg text-warning-text border border-[var(--warning-border)] hover:opacity-90' }}">
                        <x-icon name="folder-minus" class="w-3.5 h-3.5" />
                        <span>Belum Ada Tim</span>
                        <span
                            class="text-[11px] px-1.5 py-0.5 rounded-full {{ $isUnassignedSelected ? 'bg-surface/20 text-on-accent' : 'bg-surface/40 text-warning-text' }}">
                            {{ $unassignedRegulerCount }}
                        </span>
                    </button>
                @endif
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════
         4. BARIS PENCARIAN & FILTER KEDUA TAB
    ═══════════════════════════════════════ --}}
    <div class="card p-4 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            {{-- Pencarian --}}
            <div class="lg:col-span-2 relative">
                <label for="sop-search-input" class="sr-only">Cari nomor, judul, atau kata kunci SOP</label>
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-muted pointer-events-none">
                    <x-icon name="magnifying-glass" class="w-4 h-4" />
                </span>
                <input id="sop-search-input" type="text" wire:model.live.debounce.300ms="search"
                    placeholder="Cari nomor, judul, atau kata kunci..."
                    class="w-full text-xs sm:text-sm rounded-lg border-line-strong bg-surface pl-9 py-2 text-body placeholder-muted focus:border-accent-text focus:ring-2 focus:ring-accent-text/20 transition-shadow">
            </div>

            {{-- Filter Status --}}
            <div>
                <label for="sop-filter-status" class="sr-only">Filter berdasarkan status SOP</label>
                <select id="sop-filter-status" wire:model.live="filterStatus"
                    wire:key="filter-status-{{ $filterStatus }}"
                    class="w-full text-xs sm:text-sm rounded-lg border-line-strong bg-surface py-2 text-body focus:border-accent-text focus:ring-2 focus:ring-accent-text/20 transition-shadow">
                    <option value="">Semua Status</option>
                    <option value="draft">Draft</option>
                    <option value="final">Final</option>
                </select>
            </div>

            {{-- Filter Tahun --}}
            <div>
                <label for="sop-filter-tahun" class="sr-only">Filter berdasarkan tahun pembuatan SOP</label>
                <select id="sop-filter-tahun" wire:model.live="tahun" wire:key="filter-tahun-{{ $tahun }}"
                    class="w-full text-xs sm:text-sm rounded-lg border-line-strong bg-surface py-2 text-body focus:border-accent-text focus:ring-2 focus:ring-accent-text/20 transition-shadow">
                    <option value="">Semua Tahun</option>
                    @foreach ($availableYears as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Urutkan --}}
            <div>
                <label for="sop-filter-sort" class="sr-only">Urutkan daftar SOP</label>
                <select id="sop-filter-sort" wire:model.live="sortBy" wire:key="filter-sort-{{ $sortBy }}"
                    class="w-full text-xs sm:text-sm rounded-lg border-line-strong bg-surface py-2 text-body focus:border-accent-text focus:ring-2 focus:ring-accent-text/20 transition-shadow">
                    <option value="latest">Urut: Terbaru</option>
                    <option value="oldest">Urut: Terlama</option>
                    <option value="name_asc">Urut: Nama (A-Z)</option>
                    <option value="name_desc">Urut: Nama (Z-A)</option>
                </select>
            </div>
        </div>

        @php
            $hasActiveFilters = $search !== '' || $filterStatus !== '' || $tahun !== '' || $sortBy !== 'latest';
            $sortLabels = [
                'latest' => 'Terbaru',
                'oldest' => 'Terlama',
                'name_asc' => 'Nama (A-Z)',
                'name_desc' => 'Nama (Z-A)',
            ];
        @endphp

        @if ($hasActiveFilters)
            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-line text-xs">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-muted font-medium">Filter aktif:</span>

                    @if ($search !== '')
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs bg-surface-2 text-body border border-line">
                            <span>Cari: "{{ $search }}"</span>
                            <button type="button" wire:click="resetSearch" wire:loading.attr="disabled"
                                class="text-muted hover:text-body cursor-pointer ml-0.5 inline-flex items-center"
                                title="Hapus filter pencarian">
                                <x-icon name="x-mark" class="w-3.5 h-3.5" />
                            </button>
                        </span>
                    @endif

                    @if ($filterStatus !== '')
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs bg-surface-2 text-body border border-line">
                            <span>Status: {{ ucfirst($filterStatus) }}</span>
                            <button type="button" wire:click="resetStatus" wire:loading.attr="disabled"
                                class="text-muted hover:text-body cursor-pointer ml-0.5 inline-flex items-center"
                                title="Hapus filter status">
                                <x-icon name="x-mark" class="w-3.5 h-3.5" />
                            </button>
                        </span>
                    @endif

                    @if ($tahun !== '')
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs bg-surface-2 text-body border border-line">
                            <span>Tahun: {{ $tahun }}</span>
                            <button type="button" wire:click="resetTahun" wire:loading.attr="disabled"
                                class="text-muted hover:text-body cursor-pointer ml-0.5 inline-flex items-center"
                                title="Hapus filter tahun">
                                <x-icon name="x-mark" class="w-3.5 h-3.5" />
                            </button>
                        </span>
                    @endif

                    @if ($sortBy !== 'latest')
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs bg-surface-2 text-body border border-line">
                            <span>Urut: {{ $sortLabels[$sortBy] ?? $sortBy }}</span>
                            <button type="button" wire:click="resetSort" wire:loading.attr="disabled"
                                class="text-muted hover:text-body cursor-pointer ml-0.5 inline-flex items-center"
                                title="Hapus filter urutan">
                                <x-icon name="x-mark" class="w-3.5 h-3.5" />
                            </button>
                        </span>
                    @endif
                </div>

                <button type="button" wire:click="resetFilter" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-danger-text hover:underline cursor-pointer disabled:opacity-50">
                    <x-icon name="x-mark" class="w-3.5 h-3.5" />
                    <span>Reset Filter</span>
                </button>
            </div>
        @endif
    </div>

    {{-- ══════════════════════════════════════
         5. TAMPILAN KONTEN UTAMA
    ═══════════════════════════════════════ --}}
    @if ($kategori === 'reguler')
        {{-- ── TAB REGULER: TABEL DATAR (SEMUA TIM & FILTER TIM TERTENTU) ── --}}
        @php
            $showTeamColumn = empty($tim) || $isTimOtherView;
            $createTimParam =
                $selectedTeam && $selectedTeam->id !== 'none'
                    ? ['kategori' => 'reguler', 'tim' => $selectedTeam->id]
                    : ['kategori' => 'reguler'];
        @endphp

        <div class="card overflow-hidden">
            <div class="p-4 border-b border-line bg-surface-2 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-body flex items-center gap-2">
                        @if ($selectedTeam)
                            <span>{{ \Illuminate\Support\Str::startsWith($selectedTeam->nama, 'SOP ') ? $selectedTeam->nama : 'SOP '.$selectedTeam->nama }} ({{ $sops->total() }})</span>
                        @elseif ($isTimOtherView)
                            <span>SOP Final Tim Lain ({{ $sops->total() }})</span>
                        @else
                            <span>Semua SOP ({{ $sops->total() }})</span>
                        @endif
                        @if ($isTimOtherView)
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-surface text-muted border border-line">Baca saja</span>
                        @endif
                    </h2>
                    <p class="text-xs text-muted">
                        @if ($isTimOtherView)
                            SOP berstatus Final milik tim kerja lain (hanya baca)
                        @elseif ($selectedTeam)
                            Daftar SOP untuk tim ini
                        @else
                            Seluruh SOP reguler dari semua tim kerja
                        @endif
                    </p>
                </div>
            </div>

            @if ($sops->isEmpty())
                <div class="py-12 px-4 text-center">
                    <div
                        class="w-12 h-12 rounded-xl bg-accent-muted text-accent-text flex items-center justify-center mx-auto mb-3">
                        <x-icon name="document-text" class="w-6 h-6" />
                    </div>
                    <h3 class="text-base font-bold text-body">
                        @if ($selectedTeam)
                            Belum ada SOP untuk {{ $selectedTeam->nama }}
                        @elseif ($search || $filterStatus || $milik)
                            Tidak ada SOP yang sesuai filter
                        @else
                            Belum ada dokumen SOP
                        @endif
                    </h3>
                    <p class="text-xs text-muted mt-1">
                        @if ($search || $filterStatus || $milik)
                            Coba ubah kata kunci pencarian atau reset filter.
                        @else
                            Mulai buat dokumen SOP operasional baru.
                        @endif
                    </p>
                    @if (!$isTimOtherView)
                        <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
                            @can('create', \App\Models\Sop::class)
                                <a href="{{ route('sop.create', $createTimParam) }}" wire:navigate
                                    class="btn-primary text-xs font-bold px-4 py-2">
                                    <x-icon name="plus" class="w-4 h-4" />
                                    <span>Buat SOP</span>
                                </a>
                            @endcan
                            @if ($canSwitchPandangan && $otherTeamsFinalCount > 0)
                                <button type="button" wire:click="$set('pandangan', 'lain')"
                                    class="btn-secondary text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                                    <span>Lihat SOP tim lain ({{ $otherTeamsFinalCount }})</span>
                                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm table-fixed min-w-[960px]">
                        @if ($showTeamColumn)
                            <colgroup>
                                <col class="w-[4%]">
                                <col class="w-[18%] min-w-[190px]">
                                <col class="w-[23%]">
                                <col class="w-[19%]">
                                <col class="w-[12%]">
                                <col class="w-[6%]">
                                <col class="w-[8%]">
                                <col class="w-[10%]">
                            </colgroup>
                            <thead>
                                <tr class="bg-surface-2 border-b border-line text-xs font-semibold text-muted">
                                    <th scope="col" class="py-3 px-4 w-[4%] text-center whitespace-nowrap">No</th>
                                    <th scope="col" class="py-3 px-4 w-[18%] min-w-[190px] text-left whitespace-nowrap">Nomor SOP</th>
                                    <th scope="col" class="py-3 px-4 w-[23%] text-left whitespace-nowrap">Nama SOP</th>
                                    <th scope="col" class="py-3 pl-0 pr-6 w-[19%] text-left whitespace-nowrap">Tim</th>
                                    <th scope="col" class="py-3 px-4 w-[12%] text-left whitespace-nowrap">Tgl Pembuatan</th>
                                    <th scope="col" class="py-3 px-4 text-center w-[6%] whitespace-nowrap">Versi</th>
                                    <th scope="col" class="py-3 px-4 text-center w-[8%] whitespace-nowrap">Status</th>
                                    <th scope="col" class="py-3 px-4 text-right w-[10%] whitespace-nowrap">Aksi</th>
                                </tr>
                            </thead>
                        @else
                            <colgroup>
                                <col class="w-[4%]">
                                <col class="w-[20%] min-w-[190px]">
                                <col class="w-[32%]">
                                <col class="w-[16%]">
                                <col class="w-[8%]">
                                <col class="w-[9%]">
                                <col class="w-[11%]">
                            </colgroup>
                            <thead>
                                <tr class="bg-surface-2 border-b border-line text-xs font-semibold text-muted">
                                    <th scope="col" class="py-3 px-4 w-[4%] text-center whitespace-nowrap">No</th>
                                    <th scope="col" class="py-3 px-4 w-[20%] min-w-[190px] text-left whitespace-nowrap">Nomor SOP</th>
                                    <th scope="col" class="py-3 px-4 w-[32%] text-left whitespace-nowrap">Nama SOP</th>
                                    <th scope="col" class="py-3 px-4 w-[16%] text-left whitespace-nowrap">Tgl Pembuatan</th>
                                    <th scope="col" class="py-3 px-4 text-center w-[8%] whitespace-nowrap">Versi</th>
                                    <th scope="col" class="py-3 px-4 text-center w-[9%] whitespace-nowrap">Status</th>
                                    <th scope="col" class="py-3 px-4 text-right w-[11%] whitespace-nowrap">Aksi</th>
                                </tr>
                            </thead>
                        @endif
                        <tbody wire:loading.class="opacity-50 transition-opacity duration-150"
                            class="divide-y divide-line">
                            @foreach ($sops as $i => $sop)
                                @include('livewire.sop.partials.row-reguler', [
                                    'sop' => $sop,
                                    'index' => $sops->firstItem() + $i,
                                    'showTeamColumn' => $showTeamColumn,
                                ])
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($sops->hasPages())
                    <div class="p-4 border-t border-line">
                        {{ $sops->links() }}
                    </div>
                @endif
            @endif
        </div>
    @else
        {{-- ── TAB INOVASI (TABEL PAGINATE 15) ── --}}
        <div class="card overflow-hidden">
            <div class="p-4 border-b border-line bg-warning-bg flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-warning-text">SOP Inovasi</h2>
                    <p class="text-xs text-warning-text">Inisiatif terobosan mandiri tanpa ikatan Tim Kerja</p>
                </div>
            </div>

            @if ($sops->isEmpty())
                <div class="py-12 px-4 text-center">
                    <div
                        class="w-12 h-12 rounded-xl bg-warning-bg text-orange flex items-center justify-center mx-auto mb-3">
                        <x-icon name="light-bulb" class="w-6 h-6" />
                    </div>
                    <p class="text-sm font-semibold text-body">Belum ada SOP Inovasi</p>
                    <p class="text-xs text-muted mt-1">Dokumentasikan inovasi layanan atau terobosan kerja baru di
                        sini.</p>
                    @if (!$isTimOtherView)
                        <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
                            @can('create', \App\Models\Sop::class)
                                <a href="{{ route('sop.create', ['kategori' => 'inovasi']) }}" wire:navigate
                                    class="btn-warning text-xs font-bold">
                                    <x-icon name="plus" class="w-4 h-4" />
                                    <span>Buat SOP Inovasi</span>
                                </a>
                            @endcan
                            @if ($canSwitchPandangan && $otherTeamsFinalCount > 0)
                                <button type="button" wire:click="$set('pandangan', 'lain')"
                                    class="btn-secondary text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                                    <span>Lihat SOP tim lain ({{ $otherTeamsFinalCount }})</span>
                                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm table-fixed min-w-[960px]">
                        <colgroup>
                            <col class="w-[4%]">
                            <col class="w-[18%] min-w-[190px]">
                            <col class="w-[23%]">
                            <col class="w-[19%]">
                            <col class="w-[12%]">
                            <col class="w-[6%]">
                            <col class="w-[8%]">
                            <col class="w-[10%]">
                        </colgroup>
                        <thead>
                            <tr class="bg-surface-2 border-b border-line text-xs font-semibold text-muted">
                                <th scope="col" class="py-3 px-4 w-[4%] text-center whitespace-nowrap">No</th>
                                <th scope="col"
                                    class="py-3 px-4 w-[18%] min-w-[190px] text-left whitespace-nowrap">Nomor SOP</th>
                                <th scope="col" class="py-3 px-4 w-[23%] text-left whitespace-nowrap">Nama SOP</th>
                                <th scope="col" class="py-3 pl-0 pr-6 w-[19%] text-left whitespace-nowrap">Tim
                                    Kerja</th>
                                <th scope="col" class="py-3 px-4 w-[12%] text-left whitespace-nowrap">Tgl Pembuatan
                                </th>
                                <th scope="col" class="py-3 px-4 text-center w-[6%] whitespace-nowrap">Versi</th>
                                <th scope="col" class="py-3 px-4 text-center w-[8%] whitespace-nowrap">Status</th>
                                <th scope="col" class="py-3 px-4 text-right w-[10%] whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody wire:loading.class="opacity-50 transition-opacity duration-150"
                            class="divide-y divide-line">
                            @foreach ($sops as $i => $sop)
                                <tr class="hover:bg-surface-2 transition-colors h-14 min-h-[56px]">
                                    <td
                                        class="py-3 px-4 text-center text-xs text-muted align-middle whitespace-nowrap">
                                        {{ $sops->firstItem() + $i }}
                                    </td>
                                    <td
                                        class="py-3 px-4 min-w-[190px] text-xs tabular-nums font-medium text-body whitespace-nowrap align-middle">
                                        <span class="block whitespace-nowrap tabular-nums"
                                            title="{{ $sop->nomor_sop ?: 'Draft (Belum ada nomor)' }}">
                                            {{ $sop->nomor_sop ?: 'Draft (Belum ada nomor)' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 align-middle">
                                        <div class="flex flex-col justify-center">
                                            <a href="{{ route('sop.show', $sop) }}" wire:navigate
                                                class="font-semibold text-body hover:text-accent-text transition-colors leading-snug line-clamp-2"
                                                title="{{ $sop->nama_sop ?: 'Tanpa Judul SOP' }}">
                                                {{ $sop->nama_sop ?: 'Tanpa Judul SOP' }}
                                            </a>
                                            @if ($sop->isRevising())
                                                <span
                                                    class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-warning-bg text-warning-text w-fit mt-1">
                                                    Revisi v{{ $sop->revising_from_version }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3 pl-0 pr-6 text-xs text-muted align-middle">
                                        @php
                                            $namaTimTampil = \App\Support\Cover::namaTimTampil($sop->bagian_tim_kerja);
                                        @endphp
                                        <span class="block max-w-[170px] truncate"
                                            title="{{ $namaTimTampil !== '' ? $namaTimTampil : '—' }}">
                                            {{ $namaTimTampil !== '' ? $namaTimTampil : '—' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-xs text-left text-muted whitespace-nowrap align-middle">
                                        {{ $sop->tgl_pembuatan ? $sop->tgl_pembuatan->locale('id')->translatedFormat('d M Y') : '—' }}
                                    </td>
                                    <td class="py-3 px-4 text-center align-middle whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center justify-center text-xs font-bold text-warning-text bg-warning-bg border border-warning-border px-2 py-0.5 rounded-md min-w-[36px]">
                                            v{{ $sop->current_version ?: 1 }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-center align-middle whitespace-nowrap">
                                        @if ($sop->status === 'final')
                                            <span class="badge-final">Final</span>
                                        @else
                                            <span class="badge-draft">Draft</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-right align-middle whitespace-nowrap">
                                        @include('livewire.sop.partials.row-actions', ['sop' => $sop])
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($sops->hasPages())
                    <div class="p-4 border-t border-line">
                        {{ $sops->links() }}
                    </div>
                @endif
            @endif
        </div>
    @endif

</div>
