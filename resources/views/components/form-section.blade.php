@props(['title', 'subtitle' => null, 'accent' => 'blue', 'badge' => null])

@php
    $accentColor = match ($accent) {
        'orange' => 'bg-orange',
        'green' => 'bg-bps-green',
        default => 'bg-accent',
    };
@endphp

<section {{ $attributes->merge(['class' => 'card p-5 sm:p-6 space-y-4']) }}>
    <div class="border-b border-line pb-3 flex items-start justify-between gap-3">
        <div>
            <h2 class="text-sm sm:text-base font-bold text-body flex items-center gap-2">
                <span class="w-2 h-4 {{ $accentColor }} rounded-full shrink-0"></span>
                <span>{{ $title }}</span>
            </h2>
            @if ($subtitle)
                <p class="text-xs text-muted mt-0.5">{{ $subtitle }}</p>
            @endif
        </div>
        @if ($badge)
            <span
                class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-surface-2 text-muted border border-line text-xs font-semibold shrink-0 select-none">
                {{ $badge }}
            </span>
        @endif
    </div>

    <div class="space-y-4">
        {{ $slot }}
    </div>
</section>
