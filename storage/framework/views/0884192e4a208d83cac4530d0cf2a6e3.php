<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'size' => 'md',
    'mini' => false,
    'variant' => 'light',
]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter(([
    'size' => 'md',
    'mini' => false,
    'variant' => 'light',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $nama = config('sopacak.nama', 'SOPACAK');
    $sizeClasses = match ($size) {
        'sm' => 'text-sm',
        'lg' => 'text-2xl sm:text-3xl',
        default => 'text-base',
    };
    $colorClasses = $variant === 'dark' ? 'text-white' : 'text-accent-text';
?>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($mini): ?>
    <img src="<?php echo e(asset('images/logo-bps.png')); ?>"
         alt="<?php echo e($nama); ?>"
         title="<?php echo e($nama); ?>"
         data-tooltip="<?php echo e($nama); ?>"
         <?php echo e($attributes->merge(['class' => 'w-8 h-8 shrink-0 object-contain'])); ?> />
<?php else: ?>
    <span <?php echo e($attributes->merge(['class' => "brand-logo inline-flex items-baseline font-sans tracking-tight leading-none {$sizeClasses} {$colorClasses}"])); ?>

          aria-label="<?php echo e($nama); ?>">
        <span class="font-extrabold">SOP</span><span class="font-medium">ACAK</span>
    </span>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

<?php /**PATH C:\laragon\www\SopProject\resources\views/components/brand-logo.blade.php ENDPATH**/ ?>