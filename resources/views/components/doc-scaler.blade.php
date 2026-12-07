@props(['pageNumber', 'totalPages', 'title' => null])
<div x-data="{
    scale: 0.8,
    wrapperHeight: 600,
    updateScale() {
        const container = this.$refs.container;
        const sheet = this.$refs.sheet;
        if (!container || !sheet) return;
        const availableWidth = container.clientWidth - 48;
        const sheetWidth = sheet.offsetWidth;
        if (availableWidth > 0 && sheetWidth > 0) {
            this.scale = Math.min(1, availableWidth / sheetWidth);
            this.wrapperHeight = Math.ceil(sheet.offsetHeight * this.scale);
        }
    }
}"
    x-init="$nextTick(() => updateScale()); window.addEventListener('resize', () => updateScale())"
    {{ $attributes->merge(['class' => 'card p-5 sm:p-6 overflow-hidden']) }}>
    <div class="flex items-center justify-between pb-3 mb-4 border-b border-line">
        <h2 class="text-sm font-bold text-body">{{ $title ?? "Lembar {$pageNumber} dari {$totalPages}" }}</h2>
        <span class="text-xs font-mono font-semibold text-muted bg-surface-2 px-2 py-0.5 rounded" x-text="`Skala: ${Math.round(scale * 100)}%`"></span>
    </div>
    <div x-ref="container" class="w-full overflow-x-auto bg-surface-2 p-6 rounded-xl flex justify-center border border-line shadow-inner">
        <div :style="`height: ${wrapperHeight}px; width: 100%;`" class="relative flex justify-center">
            <div x-ref="sheet" class="sop-paper-sheet bg-white shadow-2xl border border-line origin-top transition-transform" :style="`transform: scale(${scale}); transform-origin: top center;`">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
