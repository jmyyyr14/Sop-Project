@props([
    'model',
    'label',
    'items' => [],
    'placeholder' => 'Ketik butir di sini...',
    'helpText' => null,
    'minItems' => 1,
    'optional' => false,
    'examples' => null,
])

@php
    $examples = $examples !== null ? $examples : (config("sop_examples.{$model}") ?? []);
    $hasFilledItem = false;
    foreach ($items as $it) {
        if (trim((string) $it) !== '') {
            $hasFilledItem = true;
            break;
        }
    }
    $isOptional = $optional || $minItems === 0;
@endphp

<div class="space-y-2.5">
    <div class="flex items-center justify-between">
        <label class="block text-sm font-semibold text-body">
            {{ $label }}
            @if ($isOptional)
                <span class="text-xs text-muted font-normal ml-1">(opsional)</span>
            @else
                <span class="text-danger-text">*</span>
            @endif
        </label>
        <span class="text-xs text-muted font-medium">
            {{ count($items) }} butir
        </span>
    </div>

    @if ($helpText)
        <p class="text-xs text-muted -mt-1">{{ $helpText }}</p>
    @endif

    {{-- Peringatan lunak bila daftar opsional masih kosong --}}
    @if ($isOptional && ! $hasFilledItem)
        <div class="flex items-center gap-2 p-2.5 rounded-lg bg-warning-bg border border-[var(--warning-border)] text-warning-text text-xs sm:text-[13px] leading-relaxed">
            <x-icon name="exclamation-triangle" class="w-4 h-4 text-warning-text shrink-0" />
            <span>Bagian ini masih kosong. Boleh dikosongkan bila memang tidak ada.</span>
        </div>
    @endif

    {{-- Blok contoh isian bila daftar kosong (count === 0) --}}
    @if (count($items) === 0)
        @if (!empty($examples))
            <div class="py-2.5 px-3 rounded-lg border border-dashed border-line bg-surface-2 space-y-1.5 text-xs">
                <span class="block font-semibold text-body">Contoh isian:</span>
                <ol class="list-decimal list-inside space-y-1 text-muted italic pl-0.5">
                    @foreach (array_slice($examples, 0, 3) as $ex)
                        <li class="leading-relaxed">{{ $ex }}</li>
                    @endforeach
                </ol>
            </div>
        @else
            <div class="py-3 px-3.5 rounded-lg border border-dashed border-line bg-surface-2 text-xs text-muted">
                Belum ada butir. Klik + Tambah butir bila diperlukan.
            </div>
        @endif
    @endif

    <div class="space-y-2">
        @foreach ($items as $index => $item)
            @php
                $itemError = $errors->first($model . '.' . $index);
                if (!empty($examples)) {
                    $itemPlaceholder = isset($examples[$index])
                        ? 'Contoh: ' . $examples[$index]
                        : 'Ketik butir berikutnya';
                } else {
                    $itemPlaceholder = $placeholder;
                }
                $isLongPlaceholder = strlen($itemPlaceholder) > 60;
            @endphp
            <div class="flex items-start gap-2.5" wire:key="{{ $model }}-item-{{ $index }}">
                {{-- Nomor Butir --}}
                <div class="w-7 h-7 rounded-lg bg-surface-2 text-accent-text font-bold text-xs flex items-center justify-center shrink-0 mt-1.5 border border-line shadow-xs">
                    {{ $index + 1 }}
                </div>

                {{-- Textarea Auto-grow --}}
                <div class="flex-1 min-w-0">
                    <textarea
                        wire:model.live.debounce.300ms="{{ $model }}.{{ $index }}"
                        placeholder="{{ $itemPlaceholder }}"
                        rows="{{ $isLongPlaceholder ? 2 : 1 }}"
                        x-data="{
                            resize() {
                                $el.style.height = 'auto';
                                $el.style.height = Math.max($el.scrollHeight, {{ $isLongPlaceholder ? 56 : 40 }}) + 'px';
                            }
                        }"
                        x-init="$nextTick(() => resize())"
                        @input="resize()"
                        class="w-full text-sm rounded-lg border transition-colors duration-150 resize-none py-2 px-3 leading-relaxed text-body
                               {{ $itemError
                                   ? 'border-rose-400 focus:border-rose-500 focus:ring-2 focus:ring-rose-200 bg-danger-bg'
                                   : 'border-line-strong focus:border-accent-text focus:ring-2 focus:ring-accent-text/20 bg-surface' }}"
                    ></textarea>

                    @if ($itemError)
                        <p class="text-xs text-danger-text mt-0.5 font-medium flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                            </svg>
                            {{ $itemError }}
                        </p>
                    @endif
                </div>

                {{-- Tombol Hapus per Butir --}}
                <button
                    type="button"
                    wire:click="removeListItem('{{ $model }}', {{ $index }})"
                    @if (count($items) <= $minItems) disabled @endif
                    title="{{ count($items) <= $minItems ? ($minItems > 0 ? 'Minimal ' . $minItems . ' butir diperlukan' : '') : 'Hapus butir ini' }}"
                    class="mt-1.5 p-2 rounded-lg text-muted transition-colors duration-150 shrink-0
                           {{ count($items) <= $minItems
                               ? 'opacity-30 cursor-not-allowed'
                               : 'hover:text-danger-text hover:bg-danger-bg cursor-pointer' }}"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/>
                    </svg>
                </button>
            </div>
        @endforeach
    </div>

    {{-- Error keseluruhan list --}}
    @error($model)
        <p class="text-xs text-rose-600 font-medium flex items-center gap-1">
            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            {{ $message }}
        </p>
    @enderror

    {{-- Tombol Tambah Butir --}}
    <div class="pt-1">
        <button
            type="button"
            wire:click="addListItem('{{ $model }}')"
            data-add-item="{{ $model }}"
            class="btn-add-item inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold
                   text-accent-text bg-accent-muted hover:bg-accent hover:text-on-accent
                   border border-accent transition-colors duration-150 cursor-pointer shadow-2xs"
        >
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
            + Tambah butir
        </button>
    </div>
</div>
