<div class="flex items-center justify-end gap-1">
    {{-- Lihat --}}
    <a href="{{ route('sop.show', $sop) }}" wire:navigate class="icon-btn-blue" title="Lihat SOP" aria-label="Lihat SOP {{ $sop->nama_sop ?: $sop->nomor_sop }}">
        <x-icon name="eye" class="w-4 h-4" />
    </a>

    {{-- Edit --}}
    @can('update', $sop)
        <a href="{{ route('sop.edit', $sop) }}" wire:navigate class="icon-btn" title="Edit SOP" aria-label="Edit SOP {{ $sop->nama_sop ?: $sop->nomor_sop }}">
            <x-icon name="pencil-square" class="w-4 h-4" />
        </a>
    @endcan

    {{-- Cetak --}}
    <a href="{{ route('sop.print', $sop) }}?auto=1" target="_blank" class="icon-btn-green" title="Cetak SOP" aria-label="Cetak SOP {{ $sop->nama_sop ?: $sop->nomor_sop }}">
        <x-icon name="printer" class="w-4 h-4" />
    </a>

    {{-- Dropdown Menu Titik Tiga --}}
    <x-dropdown-teleport id="dropdown-sop-{{ $sop->id }}">
        <a href="{{ route('sop.show.history', $sop) }}?dari=daftar&balik={{ urlencode(request()->getRequestUri()) }}" wire:navigate class="dropdown-item">
            <x-icon name="clock" class="w-4 h-4 shrink-0" />
            <span>Riwayat Revisi</span>
        </a>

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

        @can('duplicate', $sop)
            <button
                type="button"
                wire:click="duplicate({{ $sop->id }})"
                class="dropdown-item w-full text-left cursor-pointer"
            >
                <x-icon name="document-duplicate" class="w-4 h-4 shrink-0" />
                <span>Duplikat SOP</span>
            </button>
        @endcan

        @can('delete', $sop)
            <div class="my-1 border-t border-line"></div>
            <button
                type="button"
                wire:click="openDeleteModal({{ $sop->id }})"
                class="dropdown-item-danger w-full text-left cursor-pointer"
            >
                <x-icon name="trash" class="w-4 h-4 shrink-0" />
                <span>Hapus SOP</span>
            </button>
        @endcan
    </x-dropdown-teleport>
</div>
