@props([
    'dirty' => false,
    'saving' => 'save',
    'label' => 'Simpan Pengaturan',
    'cancelLabel' => 'Batalkan',
    'statusText' => 'Ada perubahan yang belum disimpan',
    'cancelAction' => 'resetForm',
    'saveAction' => 'save',
    'formId' => null,
])

<div
    x-data="{
        dirty: @js($dirty),
        confirmCancel() {
            if (confirm('Batalkan semua perubahan dan kembalikan ke nilai awal?')) {
                $wire.call('{{ $cancelAction }}');
            }
        }
    }"
    x-init="
        $watch('$wire.isDirty', value => {
            dirty = Boolean(value);
        });

        const onBeforeUnload = (e) => {
            if (dirty) {
                e.preventDefault();
                e.returnValue = '';
            }
        };
        window.addEventListener('beforeunload', onBeforeUnload);

        const onNavClick = (e) => {
            const link = e.target.closest('a[wire\\:navigate], a[href]:not([target]):not([href^=\'#\']):not([href^=\'javascript:\'])');
            if (link && dirty) {
                if (!confirm('Ada perubahan yang belum disimpan. Yakin ingin meninggalkan halaman ini?')) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                }
            }
        };
        document.addEventListener('click', onNavClick, true);

        $watch('$el', () => {
            return () => {
                window.removeEventListener('beforeunload', onBeforeUnload);
                document.removeEventListener('click', onNavClick, true);
            };
        });
    "
    x-show="dirty"
    x-transition:enter="transition ease-out duration-150 transform"
    x-transition:enter-start="translate-y-full opacity-0"
    x-transition:enter-end="translate-y-0 opacity-100"
    x-transition:leave="transition ease-in duration-150 transform"
    x-transition:leave-start="translate-y-0 opacity-100"
    x-transition:leave-end="translate-y-full opacity-0"
    class="sticky bottom-0 z-30 -mx-6 -mb-6 bg-surface/95 backdrop-blur-xs border-t border-line shadow-[0_-4px_12px_rgba(0,0,0,0.06)] px-4 sm:px-6 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom,0px))]"
    style="display: none;"
    {{ $attributes }}
>
    <div class="max-w-5xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-3 min-h-[44px]">
        {{-- Status Kiri: Titik Oranye + Pesan --}}
        <div class="flex items-center gap-2.5 text-body font-medium w-full sm:w-auto justify-start select-none">
            <span class="relative flex h-2.5 w-2.5 shrink-0">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-amber-500"></span>
            </span>
            <span class="text-xs sm:text-sm font-medium text-body">
                {{ $statusText }}
            </span>
        </div>

        {{-- Tombol Kanan: Batalkan & Simpan --}}
        <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end shrink-0">
            {{-- Tombol Batalkan --}}
            <button
                type="button"
                @click="confirmCancel()"
                class="inline-flex items-center justify-center px-4 py-2 min-h-[40px] rounded-lg border border-line-strong bg-surface text-body font-medium text-xs sm:text-sm hover:bg-surface-2 focus:outline-none focus:ring-2 focus:ring-accent-text focus:ring-offset-2 transition-colors cursor-pointer shadow-2xs whitespace-nowrap"
            >
                <span>{{ $cancelLabel }}</span>
            </button>

            {{-- Tombol Simpan --}}
            @if ($formId)
                <button
                    type="submit"
                    form="{{ $formId }}"
                    wire:loading.attr="disabled"
                    wire:target="{{ $saving }}"
                    class="btn-primary min-h-[40px] px-5 py-2 text-xs sm:text-sm cursor-pointer whitespace-nowrap disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="{{ $saving }}" class="inline-flex items-center gap-1.5">
                        <x-icon name="check-circle" class="w-4 h-4" />
                        <span>{{ $label }}</span>
                    </span>
                    <span wire:loading.flex wire:target="{{ $saving }}" class="items-center justify-center gap-1.5 leading-none">
                        <x-icon name="arrow-path" class="w-4 h-4 animate-spin" />
                        <span>Menyimpan...</span>
                    </span>
                </button>
            @else
                <button
                    type="button"
                    wire:click="{{ $saveAction }}"
                    wire:loading.attr="disabled"
                    wire:target="{{ $saving }}"
                    class="btn-primary min-h-[40px] px-5 py-2 text-xs sm:text-sm cursor-pointer whitespace-nowrap disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="{{ $saving }}" class="inline-flex items-center gap-1.5">
                        <x-icon name="check-circle" class="w-4 h-4" />
                        <span>{{ $label }}</span>
                    </span>
                    <span wire:loading.flex wire:target="{{ $saving }}" class="items-center justify-center gap-1.5 leading-none">
                        <x-icon name="arrow-path" class="w-4 h-4 animate-spin" />
                        <span>Menyimpan...</span>
                    </span>
                </button>
            @endif
        </div>
    </div>
</div>

