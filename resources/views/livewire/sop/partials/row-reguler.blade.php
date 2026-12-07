@props(['sop', 'index' => 1, 'showTeamColumn' => false])

<tr class="hover:bg-surface-2 transition-colors h-14 min-h-[56px] {{ empty($sop->team_id) ? 'bg-warning-bg/30' : '' }}">
    {{-- 1. No --}}
    <td class="py-3 px-4 text-center text-xs text-muted align-middle whitespace-nowrap">
        {{ $index }}
    </td>

    {{-- 2. Nomor SOP --}}
    <td class="py-3 px-4 min-w-[190px] text-xs tabular-nums font-medium text-body whitespace-nowrap align-middle">
        <span class="block whitespace-nowrap tabular-nums" title="{{ $sop->nomor_sop ?: 'Draft (Belum ada nomor)' }}">
            {{ $sop->nomor_sop ?: 'Draft (Belum ada nomor)' }}
        </span>
    </td>

    {{-- 3. Nama SOP --}}
    <td class="py-3 px-4 align-middle">
        <div class="flex flex-col justify-center">
            <a href="{{ route('sop.show', $sop) }}" wire:navigate
                class="font-semibold text-body hover:text-accent-text transition-colors leading-snug line-clamp-2"
                title="{{ $sop->nama_sop ?: 'Tanpa Judul SOP' }}">
                {{ $sop->nama_sop ?: 'Tanpa Judul SOP' }}
            </a>
            <div class="flex flex-wrap items-center gap-1.5 mt-1">
                @if ($sop->isRevising())
                    <span
                        class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-warning-bg text-warning-text w-fit">
                        Revisi dari v{{ $sop->revising_from_version }}
                    </span>
                @endif
                @if (!$showTeamColumn && empty($sop->team_id))
                    <div class="inline-flex items-center gap-1.5">
                        <span
                            class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-warning-bg text-warning-text">
                            Belum ada tim
                        </span>
                        @can('update', $sop)
                            <a href="{{ route('sop.edit', $sop) }}" wire:navigate
                                class="text-xs text-accent-text font-semibold hover:underline">
                                Pilih tim
                            </a>
                        @endcan
                    </div>
                @endif
            </div>
        </div>
    </td>

    {{-- 4. Tim (Hanya jika tampil di tabel Semua Tim) --}}
    @if ($showTeamColumn)
        <td class="py-3 pl-0 pr-6 text-xs text-left align-middle">
            @if ($sop->team)
                <span
                    class="inline-block max-w-[170px] px-2.5 py-1 rounded-md text-[11px] font-semibold bg-team-badge-bg text-team-badge-text border border-team-badge-border shadow-2xs whitespace-nowrap overflow-hidden text-ellipsis align-middle"
                    title="{{ $sop->team->nama }}">
                    {{ preg_replace('/^(SOP\s+)?Tim\s+/i', '', $sop->team->nama) }}
                </span>
            @else
                <div class="inline-flex items-center gap-1.5 whitespace-nowrap max-w-[170px]"
                    title="SOP belum ditentukan tim kerja">
                    <span
                        class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-warning-bg text-warning-text">
                        Belum ada tim
                    </span>
                    @can('update', $sop)
                        <a href="{{ route('sop.edit', $sop) }}" wire:navigate
                            class="text-xs text-accent-text font-semibold hover:underline whitespace-nowrap">
                            Pilih tim
                        </a>
                    @endcan
                </div>
            @endif
        </td>
    @endif

    {{-- 5. Tgl Pembuatan --}}
    <td class="py-3 px-4 text-xs text-left text-muted whitespace-nowrap align-middle">
        {{ $sop->tgl_pembuatan ? $sop->tgl_pembuatan->locale('id')->translatedFormat('d M Y') : '—' }}
    </td>

    {{-- 6. Versi --}}
    <td class="py-3 px-4 text-center align-middle whitespace-nowrap">
        <span
            class="inline-flex items-center justify-center text-xs font-bold text-accent-text bg-surface-2 border border-line px-2 py-0.5 rounded-md min-w-[36px]">
            v{{ $sop->current_version ?: 1 }}
        </span>
    </td>

    {{-- 7. Status --}}
    <td class="py-3 px-4 text-center align-middle whitespace-nowrap">
        @if ($sop->status === 'final')
            <span class="badge-final">Final</span>
        @else
            <span class="badge-draft">Draft</span>
        @endif
    </td>

    {{-- 8. Aksi --}}
    <td class="py-3 px-4 text-right align-middle whitespace-nowrap">
        @include('livewire.sop.partials.row-actions', ['sop' => $sop])
    </td>
</tr>
