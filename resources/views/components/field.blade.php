@props([
    'label' => null,
    'for' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'badge' => null,
])

<div {{ $attributes->merge(['class' => 'space-y-1.5']) }}>
    @if ($label)
        <div class="flex items-center justify-between gap-2">
            <label @if ($for) for="{{ $for }}" @endif class="block text-sm font-semibold text-body">
                <span>{{ $label }}</span>
                @if ($required)
                    <span class="text-danger-text">*</span>
                @endif
            </label>
            @if ($badge)
                <span class="text-xs text-muted">{{ $badge }}</span>
            @endif
        </div>
    @endif

    {{ $slot }}

    @if ($hint)
        <p class="text-xs text-muted leading-relaxed">{{ $hint }}</p>
    @endif

    @if (isset($afterHint))
        {{ $afterHint }}
    @endif

    @if ($error)
        <p class="text-xs text-danger-text font-medium">{{ $error }}</p>
    @endif
</div>
