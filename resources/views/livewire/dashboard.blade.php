<div class="space-y-5 pb-8 max-w-[1400px] mx-auto">

    {{-- ══════════════════════════════════════════════════════════════
         1. HERO RAMPING (Tinggi ±96px, Sapaan Waktu, Tanpa Subjudul Panjang)
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-bps-primary to-bps-primary-dark py-4 px-5 sm:px-6 text-white shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 min-h-[80px]">
        {{-- Pola garis & lingkaran tipis transparan --}}
        <div class="absolute inset-0 pointer-events-none opacity-15 overflow-hidden">
            <svg class="w-full h-full" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none" viewBox="0 0 800 120">
                <circle cx="760" cy="20" r="110" stroke="white" stroke-width="1.5" fill="none" opacity="0.5" />
                <circle cx="760" cy="20" r="170" stroke="white" stroke-width="1.5" fill="none" opacity="0.3" />
                <circle cx="90" cy="110" r="120" stroke="white" stroke-width="1.5" fill="none" opacity="0.3" />
                <line x1="-30" y1="10" x2="830" y2="110" stroke="white" stroke-width="1" stroke-dasharray="8 6" opacity="0.25" />
            </svg>
        </div>

        <div class="relative z-10 min-w-0 flex-1">
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-white leading-tight truncate">
                {{ $sapaanWaktu }}, {{ $firstName }}
            </h1>
            <p class="text-xs text-blue-100 font-medium mt-0.5 truncate">
                {{ $tanggalLengkap }}
            </p>
        </div>

        @can('create', \App\Models\Sop::class)
            <div class="relative z-10 shrink-0">
                <a href="{{ route('sop.create') }}"
                   wire:navigate
                   class="hero-btn-light inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-accent text-on-accent border border-white/30 font-semibold text-sm shadow-xs hover:bg-bps-primary-darker focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 transition-all duration-150 cursor-pointer min-h-[44px]">
                    <x-icon name="plus" class="w-4 h-4" />
                    <span>Buat SOP Baru</span>
                </a>
            </div>
        @endcan
    </div>

    {{-- ══════════════════════════════════════════════════════════════
         2. BARIS STATISTIK: 3 KARTU (Tinggi Minimum ±120px, Fleksibel untuk A+)
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-surface rounded-xl p-4 shadow-xs border border-line flex flex-col justify-between gap-2 min-h-[120px]">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-muted uppercase tracking-wider">Total SOP</span>
                <div class="w-7 h-7 rounded-lg bg-surface-2 text-muted flex items-center justify-center shrink-0">
                    <x-icon name="document-duplicate" class="w-4 h-4" />
                </div>
            </div>

            <div>
                <p class="text-2xl sm:text-3xl font-extrabold text-body tracking-tight leading-none">
                    {{ number_format($totalSop) }}
                </p>
            </div>

            <div class="space-y-1.5">
                {{-- Stacked progress bar: Hijau (Final) + Oranye (Draft) --}}
                <div class="h-2 w-full bg-surface-2 rounded-full overflow-hidden flex" role="progressbar" aria-label="Proporsi SOP Final dan Draft" aria-valuenow="{{ $totalSop > 0 ? round(($totalFinal / $totalSop) * 100) : 0 }}" aria-valuemin="0" aria-valuemax="100">
                    @php
                        $finalPct = $totalSop > 0 ? round(($totalFinal / $totalSop) * 100) : 0;
                        $draftPct = $totalSop > 0 ? round(($totalDraft / $totalSop) * 100) : 0;
                    @endphp
                    <div class="h-full transition-all duration-300" style="width: {{ $finalPct }}%; background-color: var(--green);" title="{{ $totalFinal }} Final ({{ $finalPct }}%)"></div>
                    <div class="h-full transition-all duration-300" style="width: {{ $draftPct }}%; background-color: var(--orange);" title="{{ $totalDraft }} Draft ({{ $draftPct }}%)"></div>
                </div>
                <div class="flex items-center gap-2 text-[11px] text-muted font-medium">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full inline-block" style="background-color: var(--green);"></span>
                        <span>{{ $totalFinal }} final</span>
                    </span>
                    <span>&middot;</span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full inline-block" style="background-color: var(--orange);"></span>
                        <span>{{ $totalDraft }} draft</span>
                    </span>
                </div>
            </div>
        </div>

        {{-- Kartu 2: SOP Teknis & Non Teknis (Aksen Biru) --}}
        <a href="{{ route('sop.index', ['kategori' => 'reguler']) }}"
           wire:navigate
           class="group bg-surface rounded-xl p-4 shadow-xs border border-line hover:border-accent-text hover:shadow-md hover:-translate-y-0.5 transition-all duration-150 flex flex-col justify-between gap-2 min-h-[120px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-text focus-visible:ring-offset-2">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="text-xs font-semibold text-body truncate">SOP Teknis & Non Teknis</span>
                    <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-full bg-surface-2 text-accent-text border border-line whitespace-nowrap">
                        {{ $activeTeamsCount }} tim
                    </span>
                </div>
                <div class="w-6 h-6 rounded-md bg-surface-2 text-accent-text flex items-center justify-center shrink-0 group-hover:bg-accent group-hover:text-white transition-colors">
                    <x-icon name="chevron-right" class="w-3.5 h-3.5" />
                </div>
            </div>

            <div class="flex items-baseline justify-between">
                <p class="text-2xl sm:text-3xl font-extrabold text-accent-text tracking-tight leading-none">
                    {{ number_format($totalReguler) }}
                </p>
                <span class="text-xs font-bold text-muted">{{ $regulerPercent }}%</span>
            </div>

            <div class="space-y-1.5">
                <div class="h-2 w-full bg-surface-2 rounded-full overflow-hidden" role="progressbar" aria-label="Persentase SOP Teknis dan Non Teknis" aria-valuenow="{{ $regulerPercent }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="bg-accent h-full rounded-full transition-all duration-300" style="width: {{ $regulerPercent }}%"></div>
                </div>
                <div class="flex items-center gap-2 text-[11px] text-muted font-medium">
                    <span>{{ $regulerFinal }} final</span>
                    <span>&middot;</span>
                    <span>{{ $regulerDraft }} draft</span>
                </div>
            </div>
        </a>

        {{-- Kartu 3: SOP Inovasi (Aksen Oranye) --}}
        <a href="{{ route('sop.index', ['kategori' => 'inovasi']) }}"
           wire:navigate
           class="group bg-surface rounded-xl p-4 shadow-xs border border-line hover:border-orange hover:shadow-md hover:-translate-y-0.5 transition-all duration-150 flex flex-col justify-between gap-2 min-h-[120px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange focus-visible:ring-offset-2">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="text-xs font-semibold text-body truncate">SOP Inovasi</span>
                    <x-icon name="light-bulb" class="w-4 h-4 text-orange shrink-0 icon-fixed" />
                </div>
                <div class="w-6 h-6 rounded-md bg-warning-bg text-orange flex items-center justify-center shrink-0 group-hover:bg-orange group-hover:text-white transition-colors">
                    <x-icon name="chevron-right" class="w-3.5 h-3.5" />
                </div>
            </div>

            <div class="flex items-baseline justify-between">
                <p class="text-2xl sm:text-3xl font-extrabold text-orange tracking-tight leading-none">
                    {{ number_format($totalInovasi) }}
                </p>
                <span class="text-xs font-bold text-muted">{{ $inovasiPercent }}%</span>
            </div>

            <div class="space-y-1.5">
                <div class="h-2 w-full bg-surface-2 rounded-full overflow-hidden" role="progressbar" aria-label="Persentase SOP Inovasi" aria-valuenow="{{ $inovasiPercent }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="bg-orange h-full rounded-full transition-all duration-300" style="width: {{ $inovasiPercent }}%"></div>
                </div>
                <div class="flex items-center gap-2 text-[11px] text-muted font-medium">
                    <span>{{ $inovasiFinal }} final</span>
                    <span>&middot;</span>
                    <span>{{ $inovasiDraft }} draft</span>
                </div>
            </div>
        </a>
    </div>

    {{-- ══════════════════════════════════════════════════════════════
         KARTU REKAP SOP PER TAHUN (Lebar Penuh, di bawah 3 kartu statistik)
    ═══════════════════════════════════════════════════════════════ --}}
    @php
        $hasSopData = $totalSop > 0;
        $rekapTableDesc = array_reverse($rekapPerTahun);
        $totalRangeSum = array_sum(array_column($rekapPerTahun, 'total'));
        $finalRangeSum = array_sum(array_column($rekapPerTahun, 'final'));
        $draftRangeSum = array_sum(array_column($rekapPerTahun, 'draft'));
        $inovasiRangeSum = array_sum(array_column($rekapPerTahun, 'inovasi'));
        $revisiRangeSum = array_sum(array_column($rekapPerTahun, 'revisi'));
    @endphp

    <div class="bg-surface rounded-[12px] p-5 shadow-xs border border-line space-y-4">
        {{-- Header Kartu --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-line pb-3">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-[18px] font-bold text-body tracking-tight leading-snug">
                        Rekap SOP per Tahun
                    </h2>

                    {{-- Pemilih Rentang Kecil --}}
                    @if ($hasSopData)
                        <div class="inline-flex items-center gap-1 rounded-lg bg-surface-2 border border-line p-0.5 text-xs">
                            <button type="button"
                                    wire:click="$set('rentang', '5')"
                                    class="px-2.5 py-1 rounded-md transition-colors cursor-pointer {{ $rentang !== 'semua' ? 'bg-accent-muted text-accent-text font-medium border border-accent shadow-2xs' : 'bg-transparent text-muted font-medium border border-transparent hover:text-body' }}">
                                5 tahun terakhir
                            </button>
                            <button type="button"
                                    wire:click="$set('rentang', 'semua')"
                                    class="px-2.5 py-1 rounded-md transition-colors cursor-pointer {{ $rentang === 'semua' ? 'bg-accent-muted text-accent-text font-medium border border-accent shadow-2xs' : 'bg-transparent text-muted font-medium border border-transparent hover:text-body' }}">
                                Semua tahun
                            </button>
                        </div>
                    @endif
                </div>
                <p class="text-xs sm:text-sm text-muted mt-0.5 truncate">
                    Jumlah SOP berdasarkan tahun pembuatan
                </p>
            </div>

            <div class="shrink-0">
                <a href="{{ route('rekap') }}"
                   wire:navigate
                   class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-accent-text hover:underline transition-colors cursor-pointer">
                    <span>Lihat rekap lengkap &rarr;</span>
                </a>
            </div>
        </div>

        @if (!$hasSopData)
            {{-- Empty state bila belum ada SOP --}}
            <div class="py-12 px-4 text-center space-y-3">
                <div class="w-12 h-12 rounded-full bg-surface-2 text-muted mx-auto flex items-center justify-center">
                    <x-icon name="chart-bar" class="w-6 h-6" />
                </div>
                <div class="max-w-md mx-auto space-y-1">
                    <p class="text-sm font-medium text-body">
                        Belum ada data rekap. Rekap muncul setelah SOP pertama dibuat.
                    </p>
                    <p class="text-xs text-muted">
                        Buat SOP perdana Anda untuk melihat distribusi statistik per tahun.
                    </p>
                </div>
                @can('create', \App\Models\Sop::class)
                    <div>
                        <a href="{{ route('sop.create') }}"
                           wire:navigate
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-accent text-white font-semibold text-xs shadow-xs hover:opacity-95 transition-colors">
                            <x-icon name="plus" class="w-3.5 h-3.5" />
                            <span>Buat SOP Baru</span>
                        </a>
                    </div>
                @endcan
            </div>
        @else
            {{-- Konten: Kiri Grafik (±60%), Kanan Tabel (±40%) --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                {{-- Kiri: Grafik Batang Bertumpuk SVG --}}
                <div class="lg:col-span-7 xl:col-span-7 w-full">
                    <x-rekap-chart :data="$rekapPerTahun" :height="225" />
                </div>

                {{-- Kanan: Tabel Ringkas (Sejajar vertikal dengan bagian atas grafik) --}}
                <div class="lg:col-span-5 xl:col-span-5 w-full overflow-x-auto self-start">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-line text-[11px] font-semibold text-muted uppercase tracking-wider">
                                <th class="py-2 px-2.5">Tahun</th>
                                <th class="py-2 px-2 text-right">Total</th>
                                <th class="py-2 px-2 text-right text-success-text">Final</th>
                                <th class="py-2 px-2 text-right text-warning-text">Draft</th>
                                <th class="py-2 px-2 text-right">Inovasi</th>
                                <th class="py-2 px-2 text-right">Revisi</th>
                                <th class="py-2 px-2 text-right whitespace-nowrap">vs tahun lalu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($rekapTableDesc as $row)
                                @php
                                    $isZero = $row['total'] == 0;
                                @endphp
                                <tr onclick="window.location='{{ route('sop.index', ['tahun' => $row['tahun']]) }}'"
                                    class="group cursor-pointer hover:bg-surface-2 transition-colors {{ $row['is_current_year'] ? 'bg-surface-2/80' : '' }} {{ $isZero ? 'text-muted' : '' }}">
                                    <td class="py-2 px-2.5 font-medium {{ $row['is_current_year'] ? 'font-bold text-accent-text' : ($isZero ? 'text-muted' : 'text-body') }}">
                                        <span>{{ $row['tahun'] }}</span>
                                        @if ($row['is_current_year'])
                                            <span class="inline-block ml-1 text-[9px] font-bold uppercase tracking-tight px-1 py-0.2 rounded bg-surface border border-line text-accent-text">INI</span>
                                        @endif
                                    </td>
                                    <td class="py-2 px-2 text-right font-bold {{ $isZero ? 'text-muted' : 'text-body group-hover:text-accent-text' }}">
                                        {{ $row['total'] }}
                                    </td>
                                    <td class="py-2 px-2 text-right font-medium {{ $isZero ? 'text-muted' : 'text-success-text' }}">
                                        {{ $row['final'] }}
                                    </td>
                                    <td class="py-2 px-2 text-right font-medium {{ $isZero ? 'text-muted' : 'text-warning-text' }}">
                                        {{ $row['draft'] }}
                                    </td>
                                    <td class="py-2 px-2 text-right {{ $isZero ? 'text-muted' : 'text-muted' }}">
                                        {{ $row['inovasi'] }}
                                    </td>
                                    <td class="py-2 px-2 text-right {{ $isZero ? 'text-muted' : 'text-muted' }}">
                                        {{ $row['revisi'] }}
                                    </td>
                                    <td class="py-2 px-2 text-right whitespace-nowrap font-medium">
                                        @if ($row['diff_prev'] === null || $row['diff_prev'] === 0)
                                            <span class="text-muted">—</span>
                                        @elseif ($row['diff_prev'] > 0)
                                            <span class="text-success-text font-semibold inline-flex items-center gap-0.5">
                                                <span>▲</span> +{{ $row['diff_prev'] }}
                                            </span>
                                        @else
                                            <span class="text-danger-text font-semibold inline-flex items-center gap-0.5">
                                                <span>▼</span> {{ $row['diff_prev'] }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t-2 border-line-strong font-bold text-body bg-surface-2">
                                <td class="py-2 px-2.5">Jumlah</td>
                                <td class="py-2 px-2 text-right">{{ $totalRangeSum }}</td>
                                <td class="py-2 px-2 text-right text-success-text">{{ $finalRangeSum }}</td>
                                <td class="py-2 px-2 text-right text-warning-text">{{ $draftRangeSum }}</td>
                                <td class="py-2 px-2 text-right">{{ $inovasiRangeSum }}</td>
                                <td class="py-2 px-2 text-right">{{ $revisiRangeSum }}</td>
                                <td class="py-2 px-2 text-right text-muted">—</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @endif
    </div>

    {{-- ══════════════════════════════════════════════════════════════
         3. BAGIAN UTAMA: GRID 12 KOLOM
         (Desktop ≥1280px: Kiri 8 Kolom, Kanan 4 Kolom Sticky)
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">

        {{-- ── KOLOM KIRI (8 KOLOM): SOP PER TIM KERJA ── --}}
        <div class="xl:col-span-8 space-y-3">
            <div class="flex items-center justify-between gap-3 pb-1">
                <div>
                    <h2 class="text-[18px] font-semibold text-body tracking-tight">
                        {{ $isTimView ? 'SOP Tim Anda' : 'SOP per Tim Kerja' }}
                    </h2>
                    <p class="text-sm text-muted">
                        {{ $isTimView ? 'Ringkasan SOP reguler tim kerja Anda' : 'Distribusi SOP reguler pada tim aktif ' . config('sopacak.instansi') }}
                    </p>
                </div>
                @if (auth()->user()?->isAdmin())
                    <a href="{{ route('admin.teams') }}"
                       wire:navigate
                       class="inline-flex items-center gap-1 text-xs font-semibold text-accent-text hover:underline transition-colors shrink-0">
                        <span>Kelola tim</span>
                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                    </a>
                @elseif ($canViewOtherTeams)
                    <a href="{{ route('sop.index', ['pandangan' => 'lain']) }}"
                       wire:navigate
                       class="inline-flex items-center gap-1 text-xs font-semibold text-accent-text hover:underline transition-colors shrink-0">
                        <span>Lihat SOP tim lain</span>
                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                    </a>
                @endif
            </div>

            @php
                $teamCardsCount = $teamsWithCounts->count() + ($unassignedTotal > 0 ? 1 : 0);
                $isOddTotal = ($teamCardsCount % 2 !== 0);
            @endphp

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ($teamsWithCounts as $index => $team)
                    @php
                        // Bersihkan awalan "SOP Tim " atau "Tim " bila ada agar tidak berulang
                        $cleanTeamName = preg_replace('/^(SOP\s+)?Tim\s+/i', '', $team['nama']);
                        $isLastCard = ($loop->last && $unassignedTotal === 0);
                        $spanClass = ($isLastCard && $isOddTotal) ? 'sm:col-span-2' : '';
                    @endphp

                    <div class="card p-3 flex flex-col justify-between min-h-[84px] h-[88px] hover:-translate-y-0.5 hover:shadow-md transition-all duration-150 border border-line hover:border-line-strong relative {{ $spanClass }}">
                        <a href="{{ route('sop.index', ['kategori' => 'reguler', 'tim' => $team['id']]) }}" wire:navigate class="absolute inset-0 z-0"></a>
                        
                        <div class="flex items-center gap-3 min-w-0 relative z-10 pointer-events-none">
                            {{-- Kotak ikon 40px --}}
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $team['jenis'] === 'teknis' ? 'bg-surface-2 text-accent-text border border-line' : 'bg-surface-2 text-muted' }}">
                                <x-icon name="users" class="w-5 h-5" />
                            </div>

                            {{-- Nama Tim + Badge --}}
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-body line-clamp-1 leading-snug" title="{{ $team['nama'] }}">
                                    {{ $cleanTeamName }}
                                </p>
                                <div class="mt-0.5">
                                    <span class="inline-block text-[10px] font-semibold px-1.5 py-0.5 rounded {{ $team['jenis'] === 'teknis' ? 'bg-surface-2 text-accent-text' : 'bg-surface-2 text-muted' }}">
                                        {{ $team['jenis'] === 'teknis' ? 'Teknis' : 'Non Teknis' }}
                                    </span>
                                </div>
                            </div>

                            {{-- Angka Besar / Empty state --}}
                            <div class="text-right shrink-0">
                                @if ($team['total'] > 0)
                                    <span class="text-xl font-bold text-body leading-none">
                                        {{ $team['total'] }}
                                    </span>
                                @else
                                    <span class="text-xs text-muted font-medium block">Belum ada SOP</span>
                                    @can('create', \App\Models\Sop::class)
                                        <a href="{{ route('sop.create', ['tim' => $team['id'], 'kategori' => 'reguler']) }}" 
                                           wire:navigate 
                                           class="text-xs text-accent-text font-semibold hover:underline block pointer-events-auto">
                                            Buat
                                        </a>
                                    @endcan
                                @endif
                            </div>
                        </div>

                        {{-- Baris Bawah: Bar Progres + "{f} final · {d} draft" --}}
                        <div class="flex items-center gap-2 pt-1 border-t border-line text-[11px] text-muted font-medium relative z-10 pointer-events-none">
                            <div class="flex-1 h-1.5 bg-surface-2 rounded-full overflow-hidden">
                                @if ($team['total'] > 0)
                                    <div class="bg-accent h-full rounded-full transition-all duration-300" style="width: {{ $team['percent'] }}%"></div>
                                @endif
                            </div>
                            <span class="shrink-0 whitespace-nowrap">
                                {{ $team['final'] }} final &middot; {{ $team['draft'] }} draft
                            </span>
                        </div>
                    </div>
                @endforeach

                {{-- Kartu Khusus: SOP Reguler Belum Ada Tim (jika ada) --}}
                @if ($unassignedTotal > 0)
                    @php
                        $spanUnassigned = $isOddTotal ? 'sm:col-span-2' : '';
                    @endphp
                    <a href="{{ route('sop.index', ['kategori' => 'reguler', 'tim' => 'none']) }}"
                       wire:navigate
                       class="card p-3 flex flex-col justify-between min-h-[84px] h-[88px] hover:-translate-y-0.5 hover:shadow-md transition-all duration-150 border border-[var(--warning-border)] bg-warning-bg/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange focus-visible:ring-offset-2 {{ $spanUnassigned }}">
                        
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-warning-bg text-warning-text flex items-center justify-center shrink-0">
                                <x-icon name="folder" class="w-5 h-5" />
                            </div>

                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-body line-clamp-1 leading-snug">
                                    Belum Ada Tim
                                </p>
                                <div class="mt-0.5">
                                    <span class="inline-block text-[10px] font-semibold px-1.5 py-0.5 rounded bg-warning-bg text-warning-text">
                                        Perlu Ditata
                                    </span>
                                </div>
                            </div>

                            <div class="text-right shrink-0">
                                <span class="text-xl font-bold text-warning-text leading-none">
                                    {{ $unassignedTotal }}
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 pt-1 border-t border-[var(--warning-border)] text-[11px] text-warning-text font-medium">
                            <div class="flex-1 h-1.5 bg-surface-2 rounded-full overflow-hidden">
                                <div class="bg-orange h-full rounded-full transition-all duration-300" style="width: {{ $unassignedPercent }}%"></div>
                            </div>
                            <span class="shrink-0 whitespace-nowrap">
                                {{ $unassignedFinal }} final &middot; {{ $unassignedDraft }} draft
                            </span>
                        </div>
                    </a>
                @endif
            </div>
        </div>

        {{-- ── KOLOM KANAN (4 KOLOM): PANEL KERJA STICKY ── --}}
        <div class="xl:col-span-4 space-y-4 xl:sticky xl:top-20">
            {{-- Panel 1: Perlu Dilanjutkan (Draft Milik Pengguna, Max 3) --}}
            <div class="bg-surface rounded-xl p-4 shadow-xs border border-line space-y-3">
                <div class="flex items-center justify-between gap-2 border-b border-line pb-2.5">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-md bg-warning-bg text-warning-text flex items-center justify-center shrink-0">
                            <x-icon name="pencil-square" class="w-3.5 h-3.5" />
                        </div>
                        <h3 class="text-sm font-bold text-body">Perlu Dilanjutkan</h3>
                    </div>
                    @if ($myDraftsTotalCount > 0)
                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-warning-bg text-warning-text">
                            {{ $myDraftsTotalCount }}
                        </span>
                    @endif
                </div>

                @if ($myDrafts->isEmpty())
                    <div class="py-5 px-3 text-center space-y-2">
                        <div class="w-9 h-9 rounded-full bg-success-bg text-success-text mx-auto flex items-center justify-center">
                            <x-icon name="check" class="w-4 h-4" />
                        </div>
                        <p class="text-xs font-medium text-muted">
                            Tidak ada draft. Semua pekerjaan Anda sudah selesai.
                        </p>
                    </div>
                @else
                    <div class="divide-y divide-line">
                        @foreach ($myDrafts as $draft)
                            <div class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-3 group">
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold text-body truncate group-hover:text-accent-text transition-colors" title="{{ $draft->nama_sop ?: 'Draft Tanpa Judul' }}">
                                        {{ $draft->nama_sop ?: 'Draft Tanpa Judul' }}
                                    </p>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-0.5 text-[10px] text-muted">
                                        @if ($draft->isInovasi())
                                            <span class="px-1.5 py-0.5 rounded font-medium bg-warning-bg text-warning-text">Inovasi</span>
                                        @elseif ($draft->team)
                                            <span class="px-1.5 py-0.5 rounded font-medium bg-surface-2 text-accent-text truncate max-w-[120px]">{{ preg_replace('/^Tim\s+/i', '', $draft->team->nama) }}</span>
                                        @endif
                                        @if ($draft->user)
                                            <span>&middot;</span>
                                            <span class="truncate max-w-[110px]" title="{{ $draft->user->name }}">{{ $draft->user->name }}</span>
                                        @endif
                                        <span>&middot;</span>
                                        <span>{{ $draft->updated_at?->diffForHumans() }}</span>
                                    </div>
                                </div>

                                @can('update', $draft)
                                    <a href="{{ route('sop.edit', $draft) }}"
                                       wire:navigate
                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold rounded-lg bg-surface-2 text-accent-text hover:bg-accent hover:text-white border border-line transition-colors shrink-0 min-h-[32px]">
                                        <span>Lanjutkan</span>
                                        <x-icon name="arrow-right" class="w-3 h-3" />
                                    </a>
                                @endcan
                            </div>
                        @endforeach
                    </div>

                    @if ($myDraftsTotalCount > 3)
                        <div class="pt-2 border-t border-line text-center">
                            <a href="{{ route('sop.index', ['status' => 'draft', 'milik' => 'saya']) }}"
                               wire:navigate
                               class="text-xs font-semibold text-accent-text hover:underline inline-flex items-center gap-1">
                                <span>Lihat semua draft saya ({{ $myDraftsTotalCount }})</span>
                                <x-icon name="arrow-right" class="w-3 h-3" />
                            </a>
                        </div>
                    @endif
                @endif
            </div>

            {{-- Panel 2: Aktivitas Terbaru (Max 5 Baris Ringkas) --}}
            <div class="bg-surface rounded-xl p-4 shadow-xs border border-line space-y-3">
                <div class="flex items-center gap-2 border-b border-line pb-2.5">
                    <div class="w-6 h-6 rounded-md bg-surface-2 text-muted flex items-center justify-center shrink-0">
                        <x-icon name="clock" class="w-3.5 h-3.5" />
                    </div>
                    <h3 class="text-sm font-bold text-body">Aktivitas Terbaru</h3>
                </div>

                @if ($recentActivity->isEmpty())
                    <p class="text-xs text-muted py-3 text-center">Belum ada riwayat aktivitas.</p>
                @else
                    <div class="divide-y divide-line">
                        @foreach ($recentActivity as $rev)
                            @php
                                $verb = match ($rev->action) {
                                    'finalized'  => 'memfinalkan',
                                    'created'    => 'membuat',
                                    'revised'    => 'merevisi',
                                    'restored'   => 'memulihkan',
                                    'duplicated' => 'menduplikasi',
                                    default      => $rev->action,
                                };
                                $userName = $rev->user?->name ?? 'User';
                                $initial = strtoupper(substr($userName, 0, 1));
                                $sopTitle = $rev->sop?->nama_sop ?: 'SOP';
                                $sopNumber = $rev->sop?->nomor_sop ?: '-';
                            @endphp

                            <div class="py-2.5 first:pt-0 last:pb-0 flex items-center gap-2.5 min-w-0">
                                {{-- Avatar inisial 28px --}}
                                <div class="w-7 h-7 rounded-full bg-surface-2 text-accent-text border border-line font-bold text-xs flex items-center justify-center shrink-0">
                                    {{ $initial }}
                                </div>

                                {{-- Teks Utama (truncate) --}}
                                <div class="flex-1 min-w-0 text-xs text-body truncate">
                                    <span class="font-semibold text-body">{{ $userName }}</span>
                                    <span class="text-muted">{{ $verb }}</span>
                                    @if ($rev->sop)
                                        <a href="{{ route('sop.show.history', $rev->sop) }}?dari=dashboard"
                                           wire:navigate
                                           class="font-medium text-accent-text hover:underline"
                                           title="{{ $sopTitle }}">
                                            {{ $sopTitle }}
                                        </a>
                                    @else
                                        <span class="text-muted">{{ $sopTitle }}</span>
                                    @endif
                                </div>

                                {{-- Nomor & Versi (tidak truncate) --}}
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <span class="text-[11px] tabular-nums whitespace-nowrap text-muted" title="{{ $sopNumber }}">{{ $sopNumber }}</span>
                                    <span class="text-[11px] tabular-nums whitespace-nowrap text-muted">v{{ $rev->version }}</span>
                                </div>

                                {{-- Waktu Relatif --}}
                                <span class="text-[11px] text-muted shrink-0 whitespace-nowrap">
                                    {{ $rev->created_at?->diffForHumans(short: true) }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-2 border-t border-line text-center">
                        <a href="{{ route('sop.history') }}?dari=dashboard"
                           wire:navigate
                           class="text-xs font-semibold text-accent-text hover:underline inline-flex items-center gap-1">
                            <span>Semua riwayat</span>
                            <x-icon name="arrow-right" class="w-3 h-3" />
                        </a>
                    </div>
                @endif
            </div>
        </div>

    </div>

</div>
