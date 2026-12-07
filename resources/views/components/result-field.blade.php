@props([
    'label' => 'Nomor SOP (otomatis)',
    'value' => '',
    'badge' => null,
    'hint' => null,
    'kodeLabel' => 'Kode tim',
])

@php
    $segments = null;
    if (preg_match('/^(SOP)-(\d+)-([A-Z0-9]+)\/([A-Z0-9]+)\/(\d{4})$/i', trim((string) $value), $m)) {
        $segments = [
            'dokumen' => $m[1],
            'revisi' => $m[2],
            'urut' => $m[3],
            'kode' => $m[4],
            'tahun' => $m[5],
        ];
    }
@endphp

<div {{ $attributes->merge(['class' => 'space-y-1.5 pt-2 border-t border-line']) }}>
    @if ($label)
        <div class="flex items-center justify-between gap-2">
            <span class="block text-xs font-semibold text-body">{{ $label }}</span>
        </div>
    @endif

    {{-- String utuh untuk pembaca layar & kompatibilitas pencarian teks --}}
    <span class="sr-only">{{ $value }}</span>

    <div
        class="w-full rounded-xl border border-line bg-surface-2 text-body py-2.5 px-3.5 flex flex-wrap items-center justify-between gap-2.5 select-all tabular-nums"
        aria-label="{{ $label }}: {{ $value }}"
    >
        @if ($segments)
            <div class="flex flex-wrap items-start gap-x-2 sm:gap-x-2.5 gap-y-1.5" aria-hidden="true">
                {{-- Dokumen --}}
                <div class="flex flex-col items-center">
                    <span class="text-body leading-none" style="font-family: Arial, 'Liberation Sans', Helvetica, sans-serif; font-size: 15px; font-weight: 700;">{{ $segments['dokumen'] }}</span>
                    <span class="text-[10px] font-medium text-muted mt-1">Dokumen</span>
                </div>

                <span class="text-muted font-bold text-sm leading-none select-none">-</span>

                {{-- Revisi --}}
                <div class="flex flex-col items-center min-w-[26px]">
                    <span class="text-body leading-none" style="font-family: Arial, 'Liberation Sans', Helvetica, sans-serif; font-size: 15px; font-weight: 700;">{{ $segments['revisi'] }}</span>
                    <span class="text-[10px] font-medium text-muted mt-1">Revisi</span>
                </div>

                <span class="text-muted font-bold text-sm leading-none select-none">-</span>

                {{-- Urut --}}
                <div class="flex flex-col items-center min-w-[26px]">
                    <span class="{{ $segments['urut'] === 'XX' ? 'text-muted' : 'text-body' }} leading-none" style="font-family: Arial, 'Liberation Sans', Helvetica, sans-serif; font-size: 15px; font-weight: 700;">{{ $segments['urut'] }}</span>
                    <span class="text-[10px] font-medium text-muted mt-1">Urut</span>
                </div>

                <span class="text-muted font-bold text-sm leading-none select-none">/</span>

                {{-- Kode tim / satker --}}
                <div class="flex flex-col items-center min-w-[38px]">
                    <span class="{{ $segments['kode'] === 'XXXXX' ? 'text-warning-text' : 'text-body' }} leading-none" style="font-family: Arial, 'Liberation Sans', Helvetica, sans-serif; font-size: 15px; font-weight: 700;">{{ $segments['kode'] }}</span>
                    <span class="text-[10px] font-medium text-muted mt-1">{{ $kodeLabel }}</span>
                </div>

                <span class="text-muted font-bold text-sm leading-none select-none">/</span>

                {{-- Tahun --}}
                <div class="flex flex-col items-center min-w-[36px]">
                    <span class="text-body leading-none" style="font-family: Arial, 'Liberation Sans', Helvetica, sans-serif; font-size: 15px; font-weight: 700;">{{ $segments['tahun'] }}</span>
                    <span class="text-[10px] font-medium text-muted mt-1">Tahun</span>
                </div>
            </div>
        @else
            <span style="font-family: Arial, 'Liberation Sans', Helvetica, sans-serif; font-size: 15px; font-weight: 700;">{{ $value }}</span>
        @endif

        @if ($badge)
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-surface text-muted border border-line text-[11px] font-semibold shrink-0 select-none">
                {{ $badge }}
            </span>
        @endif
    </div>

    @if ($hint)
        <p class="text-xs text-muted">{{ $hint }}</p>
    @endif
</div>
