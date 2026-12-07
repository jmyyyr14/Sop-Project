@props([
    'size' => 'md',
    'mini' => false,
    'variant' => 'light',
])

@php
    $nama = config('sopacak.nama', 'SOPACAK');
    $sizeClasses = match ($size) {
        'sm' => 'text-sm',
        'lg' => 'text-2xl sm:text-3xl',
        default => 'text-base',
    };
    $colorClasses = $variant === 'dark' ? 'text-white' : 'text-accent-text';
@endphp

@if ($mini)
    <img src="{{ asset('images/logo-bps.png') }}"
         alt="{{ $nama }}"
         title="{{ $nama }}"
         data-tooltip="{{ $nama }}"
         {{ $attributes->merge(['class' => 'w-8 h-8 shrink-0 object-contain']) }} />
@else
    <span {{ $attributes->merge(['class' => "brand-logo inline-flex items-baseline font-sans tracking-tight leading-none {$sizeClasses} {$colorClasses}"]) }}
          aria-label="{{ $nama }}">
        <span class="font-extrabold">SOP</span><span class="font-medium">ACAK</span>
    </span>
@endif

