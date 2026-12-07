<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo e($title ?? 'Masuk'); ?> | <?php echo e(config('sopacak.nama')); ?></title>
    <meta name="description"
        content="<?php echo e(config('sopacak.nama')); ?> — <?php echo e(config('sopacak.kepanjangan')); ?> (<?php echo e(config('sopacak.instansi')); ?>)">
    <link rel="icon" type="image/png" href="<?php echo e(asset('images/logo-bps.png')); ?>">
    <script>
        (function() {
            var pref = 'light';
            try {
                var savedTheme = localStorage.getItem('sopacak-theme');
                if (savedTheme === 'light' || savedTheme === 'dark' || savedTheme === 'system') {
                    pref = savedTheme;
                }
            } catch (e) {}
            var resolved = pref;
            if (pref === 'system') {
                try {
                    resolved = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ?
                        'dark' : 'light';
                } catch (e) {
                    resolved = 'light';
                }
            }
            document.documentElement.setAttribute('data-theme', resolved);
            document.documentElement.setAttribute('data-theme-pref', pref);
            document.documentElement.style.colorScheme = resolved;

            try {
                var savedSize = localStorage.getItem('fontSizePreference') || 'normal';
                document.documentElement.setAttribute('data-font-size', savedSize);
            } catch (e) {
                document.documentElement.setAttribute('data-font-size', 'normal');
            }
        })();
    </script>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
    <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::styles(); ?>

</head>

<body class="font-sans antialiased min-h-screen bg-page text-body flex items-center justify-center p-4 lg:p-8 relative">

    
    <div class="fixed top-4 right-4 z-40">
        <?php if (isset($component)) { $__componentOriginal785aa89cb5e4b7a0bdd2387b4230b4ed = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal785aa89cb5e4b7a0bdd2387b4230b4ed = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.theme-switcher','data' => ['id' => 'guest-theme-switcher']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('theme-switcher'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['id' => 'guest-theme-switcher']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal785aa89cb5e4b7a0bdd2387b4230b4ed)): ?>
<?php $attributes = $__attributesOriginal785aa89cb5e4b7a0bdd2387b4230b4ed; ?>
<?php unset($__attributesOriginal785aa89cb5e4b7a0bdd2387b4230b4ed); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal785aa89cb5e4b7a0bdd2387b4230b4ed)): ?>
<?php $component = $__componentOriginal785aa89cb5e4b7a0bdd2387b4230b4ed; ?>
<?php unset($__componentOriginal785aa89cb5e4b7a0bdd2387b4230b4ed); ?>
<?php endif; ?>
    </div>

    <div
        class="w-full max-w-4xl bg-surface rounded-3xl shadow-xl overflow-hidden border border-line flex flex-col lg:flex-row min-h-[520px]">

        
        <div
            class="lg:w-1/2 bg-gradient-to-br from-bps-primary to-bps-primary-dark p-8 lg:p-12 text-white flex flex-col justify-between relative overflow-hidden">
            
            <div class="absolute -top-16 -left-16 w-56 h-56 rounded-full bg-surface/5 pointer-events-none"></div>
            <div class="absolute -bottom-20 -right-20 w-72 h-72 rounded-full bg-surface/5 pointer-events-none"></div>
            <div
                class="absolute inset-0 bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:24px_24px] opacity-10 pointer-events-none">
            </div>

            <div class="relative z-10">
                <div
                    class="w-20 h-20 rounded-2xl bg-surface/10 backdrop-blur-xs border border-white/20 flex items-center justify-center p-3 shadow-md mb-8">
                    <img src="<?php echo e(asset('images/logo-bps.png')); ?>" alt="Logo BPS" class="w-14 h-14 object-contain"
                        onerror="this.outerHTML='<span class=\'text-white font-black text-2xl tracking-wider\'>BPS</span>'">
                </div>

                <h1 class="mb-2">
                    <?php if (isset($component)) { $__componentOriginal8741a05e11b0c77d19ec61b6b35b26b3 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8741a05e11b0c77d19ec61b6b35b26b3 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.brand-logo','data' => ['size' => 'lg','variant' => 'dark']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('brand-logo'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['size' => 'lg','variant' => 'dark']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8741a05e11b0c77d19ec61b6b35b26b3)): ?>
<?php $attributes = $__attributesOriginal8741a05e11b0c77d19ec61b6b35b26b3; ?>
<?php unset($__attributesOriginal8741a05e11b0c77d19ec61b6b35b26b3); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8741a05e11b0c77d19ec61b6b35b26b3)): ?>
<?php $component = $__componentOriginal8741a05e11b0c77d19ec61b6b35b26b3; ?>
<?php unset($__componentOriginal8741a05e11b0c77d19ec61b6b35b26b3); ?>
<?php endif; ?>
                </h1>
                <p class="text-white/95 text-base font-semibold leading-snug mb-3">
                    <?php echo e(config('sopacak.kepanjangan')); ?>

                </p>
                <p class="text-blue-100/90 text-sm leading-relaxed">
                    <?php echo e(config('sopacak.tagline')); ?>

                </p>
            </div>

            <div class="relative z-10 pt-8 border-t border-white/15 mt-8">
                <p class="text-xs text-blue-200/80 font-medium">
                    <?php echo e(config('sopacak.instansi')); ?>

                </p>
            </div>
        </div>

        
        <div class="lg:w-1/2 p-8 lg:p-12 flex flex-col justify-center bg-surface">
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-body tracking-tight">Masuk ke <?php echo e(config('sopacak.nama')); ?></h2>
                <p class="text-sm text-muted mt-1">Gunakan akun resmi Anda untuk melanjutkan</p>
            </div>

            <?php echo e($slot); ?>


            <div class="mt-8 pt-6 border-t border-line text-center">
                <p class="text-xs text-muted">
                    &copy; <?php echo e(date('Y')); ?> <?php echo e(config('sopacak.instansi')); ?>

                </p>
            </div>
        </div>

    </div>

    <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::scripts(); ?>

</body>

</html>
<?php /**PATH C:\laragon\www\SopProject\resources\views/layouts/guest.blade.php ENDPATH**/ ?>