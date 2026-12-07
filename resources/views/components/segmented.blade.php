@props([
    'options' => [],
    'selected' => null,
    'action' => null,
    'disabled' => false,
])

<div {{ $attributes->merge(['class' => 'grid grid-cols-2 gap-1 p-1 rounded-xl bg-surface-2 border border-line']) }} role="group">
    @foreach ($options as $val => $label)
        @php
            $isActive = (string) $selected === (string) $val;
        @endphp
        <button
            type="button"
            @if ($action && !$disabled)
                wire:click="{{ $action }}('{{ $val }}')"
            @endif
            @if ($disabled) disabled @endif
            aria-pressed="{{ $isActive ? 'true' : 'false' }}"
            class="min-h-[38px] px-2.5 py-1.5 rounded-lg text-xs transition-all flex items-center justify-center gap-1 whitespace-nowrap {{ $disabled ? 'opacity-65 cursor-not-allowed' : 'cursor-pointer' }} {{ $isActive ? 'bg-accent-muted text-accent-text font-medium border border-accent shadow-xs' : 'bg-transparent text-muted font-medium border border-transparent hover:text-body hover:bg-surface' }}"
        >
            @if ($isActive)
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
            @endif
            <span>{{ $label }}</span>
        </button>
    @endforeach
</div>
