<?php
$routePageTitles = [
    'dashboard'        => 'Dashboard',
    'sop.index'        => 'Daftar SOP',
    'sop.create'       => 'Buat SOP Baru',
    'sop.show'         => 'Detail SOP',
    'sop.edit'         => 'Edit SOP',
    'sop.show.history' => 'Riwayat SOP',
    'sop.history'      => 'Riwayat',
    'sop.riwayat'      => 'Riwayat',
    'rekap'            => 'Rekap SOP',
    'help'             => 'Bantuan & Panduan',
    'settings'         => 'Pengaturan Sistem',
    'admin.teams'      => 'Kelola Tim Kerja',
    'profile'          => 'Profil Saya',
];
$pageTitle = $title ?? $routePageTitles[request()->route()?->getName() ?? ''] ?? config('sopacak.nama');
?>
<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo e($pageTitle); ?> | <?php echo e(config('sopacak.nama')); ?></title>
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
                    resolved = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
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
<body class="font-sans antialiased bg-page text-body">


<div
    x-data="{
        desktopOpen: localStorage.getItem('sidebarOpen') !== 'false',
        mobileOpen: false,
        isMobile: window.innerWidth < 1024,
        toggle() {
            if (this.isMobile) {
                this.mobileOpen = !this.mobileOpen;
            } else {
                this.desktopOpen = !this.desktopOpen;
                localStorage.setItem('sidebarOpen', this.desktopOpen);
            }
        }
    }"
    x-init="
        const onResize = () => {
            isMobile = window.innerWidth < 1024;
            if (!isMobile) mobileOpen = false;
        };
        window.addEventListener('resize', onResize);
        $watch('$el', () => {
            return () => window.removeEventListener('resize', onResize);
        });
    "
    class="flex h-screen overflow-hidden"
>

    
    <div
        x-show="mobileOpen && isMobile"
        x-transition:enter="transition-opacity duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="mobileOpen = false"
        class="fixed inset-0 z-30 bg-black/50 lg:hidden"
        style="display:none"
    ></div>

    
    <aside
        id="app-sidebar"
        class="fixed inset-y-0 left-0 z-40 flex flex-col
               bg-gradient-to-b from-[#0B5FA5] to-[#083f70]
               transition-[transform,width] duration-200 ease-in-out
               lg:static lg:z-auto"
        :class="[
            (!isMobile || mobileOpen) ? 'translate-x-0' : '-translate-x-full',
            (!desktopOpen && !isMobile) ? 'overflow-visible' : 'overflow-hidden'
        ]"
        :style="`width: ${isMobile ? '260px' : (desktopOpen ? '260px' : '72px')}`"
    >
        
        <div class="flex items-center h-16 px-4 border-b border-white/10 shrink-0 gap-3 select-none">
            <?php if (isset($component)) { $__componentOriginal8741a05e11b0c77d19ec61b6b35b26b3 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8741a05e11b0c77d19ec61b6b35b26b3 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.brand-logo','data' => ['mini' => true,'onerror' => 'this.style.display=\'none\'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('brand-logo'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['mini' => true,'onerror' => 'this.style.display=\'none\'']); ?>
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
            <div class="overflow-hidden transition-all duration-200"
                 :class="desktopOpen || isMobile ? 'opacity-100 max-w-[200px]' : 'opacity-0 max-w-0'">
                <div class="leading-tight whitespace-nowrap">
                    <?php if (isset($component)) { $__componentOriginal8741a05e11b0c77d19ec61b6b35b26b3 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8741a05e11b0c77d19ec61b6b35b26b3 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.brand-logo','data' => ['size' => 'md','variant' => 'dark','class' => 'sidebar-text']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('brand-logo'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['size' => 'md','variant' => 'dark','class' => 'sidebar-text']); ?>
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
                </div>
                <p class="sidebar-text-muted text-xs font-medium whitespace-nowrap mt-0.5"><?php echo e(config('sopacak.instansi')); ?></p>
                <div class="w-[32px] h-[2px] bg-[#F7941D] rounded-[2px] mt-1" aria-hidden="true"></div>
            </div>
        </div>

        
        <nav aria-label="Navigasi Utama"
             class="flex-1 px-2 py-3 space-y-4"
             :class="(!desktopOpen && !isMobile) ? 'overflow-visible' : 'overflow-y-auto sidebar-scroll'"
             x-effect="document.documentElement.toggleAttribute('data-sidebar-mini', !desktopOpen && !isMobile)">
            <?php
                $userDraftCount = 0;
                $currentUser = auth()->user();
                if ($currentUser instanceof \App\Models\User) {
                    if ($currentUser->isTim()) {
                        if ($currentUser->hasAssignedTeam()) {
                            $userDraftCount = \Illuminate\Support\Facades\Cache::remember(
                                'sidebar_team_draft_count_'.$currentUser->team_id,
                                30,
                                fn () => \App\Models\Sop::where('owner_team_id', $currentUser->team_id)->where('status', 'draft')->count()
                            );
                        }
                    } elseif ($currentUser->isAdmin()) {
                        $userDraftCount = \Illuminate\Support\Facades\Cache::remember(
                            'sidebar_user_draft_count_'.$currentUser->id,
                            30,
                            fn () => \App\Models\Sop::where('user_id', $currentUser->id)->where('status', 'draft')->count()
                        );
                    }
                }

                $mainItems = [
                    ['route' => 'dashboard',   'icon' => 'home',                  'label' => 'Dashboard'],
                    ['route' => 'sop.index',   'icon' => 'document-text',         'label' => 'Daftar SOP'],
                    ['route' => 'sop.history', 'icon' => 'clock',                 'label' => 'Riwayat'],
                    ['route' => 'rekap',       'icon' => 'chart-bar',             'label' => 'Rekap'],
                ];
                $helpItems = [
                    ['route' => 'help',        'icon' => 'question-mark-circle',  'label' => 'Bantuan'],
                ];
                if ($currentUser?->isAdmin()) {
                    $helpItems[] = ['route' => 'admin.teams', 'icon' => 'user-group',  'label' => 'Kelola Tim'];
                    $helpItems[] = ['route' => 'admin.users', 'icon' => 'users',       'label' => 'Kelola Akun'];
                    $helpItems[] = ['route' => 'settings',    'icon' => 'cog-6-tooth', 'label' => 'Pengaturan'];
                }

                $isRiwayat = request()->routeIs('sop.history*', 'sop.riwayat*', 'sop.show.history*');
                $isSop = request()->routeIs('sop.*') && ! $isRiwayat;

                $checkItemActive = function (string $route) use ($isSop, $isRiwayat): bool {
                    return match ($route) {
                        'sop.index' => $isSop,
                        'sop.history' => $isRiwayat,
                        'settings' => request()->routeIs('settings*') && ! request()->routeIs('admin.teams*'),
                        default => request()->routeIs($route.'*'),
                    };
                };
            ?>

            
            <div class="space-y-1 select-none">
                <div class="px-3 py-1 text-[11px] font-semibold sidebar-label uppercase tracking-wider transition-opacity duration-200"
                     :class="desktopOpen || isMobile ? 'opacity-100' : 'opacity-0 h-0 py-0 overflow-hidden'">
                    Utama
                </div>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $mainItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $isActive = $checkItemActive($item['route']);
                        $isDaftarSop = ($item['route'] === 'sop.index');
                    ?>
                    <a href="<?php echo e(route($item['route'])); ?>"
                       wire:navigate
                       data-tooltip="<?php echo e($item['label']); ?>"
                       data-tooltip-when="collapsed"
                       aria-label="<?php echo e($item['label']); ?>"
                       aria-current="<?php echo e($isActive ? 'page' : 'false'); ?>"
                       :class="['sidebar-item', <?php echo e($isActive ? "'is-active'" : "''"); ?>]"
                       class="sidebar-item group relative flex items-center h-11 rounded-[10px] gap-3 px-3
                              font-medium transition-colors duration-150 select-none
                              <?php echo e($isActive ? 'is-active' : ''); ?>"
                    >
                        <div class="relative shrink-0 flex items-center justify-center">
                            <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => $item['icon'],'class' => 'w-5 h-5 shrink-0','ariaHidden' => 'true','focusable' => 'false']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($item['icon']),'class' => 'w-5 h-5 shrink-0','aria-hidden' => 'true','focusable' => 'false']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($isDaftarSop && $userDraftCount > 0): ?>
                                <span
                                    x-show="!desktopOpen && !isMobile"
                                    class="absolute -top-1 -right-1 w-[8px] h-[8px] bg-[#F7941D] rounded-full ring-2 ring-[#0B5FA5]"
                                    aria-hidden="true"
                                ></span>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>

                        <span class="truncate transition-all duration-200"
                              :class="desktopOpen || isMobile ? 'opacity-100 max-w-[180px]' : 'opacity-0 max-w-0 overflow-hidden'">
                            <?php echo e($item['label']); ?>

                        </span>

                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($isDaftarSop && $userDraftCount > 0): ?>
                            <span
                                x-show="desktopOpen || isMobile"
                                class="ml-auto inline-flex items-center justify-center min-w-[20px] h-[20px] px-1.5 text-[11px] font-semibold text-white bg-[#F7941D] rounded-full leading-none shrink-0"
                            >
                                <?php echo e($userDraftCount); ?>

                            </span>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>

            
            <div class="space-y-1 pt-1 select-none">
                <div class="px-3 py-1 text-[11px] font-semibold sidebar-label uppercase tracking-wider transition-opacity duration-200"
                     :class="desktopOpen || isMobile ? 'opacity-100' : 'opacity-0 h-0 py-0 overflow-hidden'">
                    Bantuan
                </div>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $helpItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $isActive = $checkItemActive($item['route']);
                    ?>
                    <a href="<?php echo e(route($item['route'])); ?>"
                       wire:navigate
                       data-tooltip="<?php echo e($item['label']); ?>"
                       data-tooltip-when="collapsed"
                       aria-label="<?php echo e($item['label']); ?>"
                       aria-current="<?php echo e($isActive ? 'page' : 'false'); ?>"
                       :class="['sidebar-item', <?php echo e($isActive ? "'is-active'" : "''"); ?>]"
                       class="sidebar-item group relative flex items-center h-11 rounded-[10px] gap-3 px-3
                              font-medium transition-colors duration-150 select-none
                              <?php echo e($isActive ? 'is-active' : ''); ?>"
                    >
                        <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => $item['icon'],'class' => 'w-5 h-5 shrink-0','ariaHidden' => 'true','focusable' => 'false']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($item['icon']),'class' => 'w-5 h-5 shrink-0','aria-hidden' => 'true','focusable' => 'false']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>

                        <span class="truncate transition-all duration-200"
                              :class="desktopOpen || isMobile ? 'opacity-100 max-w-[180px]' : 'opacity-0 max-w-0 overflow-hidden'">
                            <?php echo e($item['label']); ?>

                        </span>
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        </nav>

        
        <div class="p-3 border-t border-white/10 shrink-0 text-center transition-all duration-200 select-none"
             :class="desktopOpen || isMobile ? 'opacity-100' : 'opacity-0 overflow-hidden py-1'">
            <p class="text-[11px] text-white/80 font-medium tracking-wide whitespace-nowrap">
                <?php echo e(config('sopacak.instansi')); ?>

            </p>
        </div>

    </aside>

    
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">

        
        <header class="h-16 bg-surface border-b border-line shadow-sm
                       flex items-center gap-3 px-4 shrink-0 z-20">

            
            <button type="button"
                    @click="toggle()"
                    :aria-expanded="(isMobile ? mobileOpen : desktopOpen).toString()"
                    aria-controls="app-sidebar"
                    class="p-2 min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-lg text-muted hover:bg-surface-2 hover:text-body
                           transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-text
                           focus-visible:ring-offset-2 shrink-0 cursor-pointer"
                    aria-label="Buka/tutup sidebar">
                <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'bars-3','class' => 'w-5 h-5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'bars-3','class' => 'w-5 h-5']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
            </button>

            
            <div class="flex-1 text-base font-semibold text-body truncate">
                <?php echo e($pageTitle); ?>

            </div>

            
            <div x-data="{
                size: localStorage.getItem('fontSizePreference') || 'normal',
                setSize(newSize) {
                    this.size = newSize;
                    localStorage.setItem('fontSizePreference', newSize);
                    document.documentElement.setAttribute('data-font-size', newSize);
                },
                cycle() {
                    if (this.size === 'normal') this.setSize('large');
                    else if (this.size === 'large') this.setSize('xlarge');
                    else this.setSize('normal');
                }
            }" class="shrink-0">
                <button type="button"
                        @click="cycle()"
                        title="Ubah Ukuran Huruf <?php echo e(config('sopacak.nama')); ?> (A+)"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 min-h-[44px] rounded-lg bg-surface text-body hover:bg-surface-2 transition-colors border border-line text-sm font-semibold cursor-pointer focus:outline-none focus:ring-2 focus:ring-accent-text"
                        aria-label="Ubah ukuran huruf">
                    <span class="text-base font-bold">A</span><span class="text-xs font-bold text-accent-text">+</span>
                    <span class="hidden sm:inline text-xs font-medium text-muted" x-text="size === 'xlarge' ? 'Sangat Besar' : (size === 'large' ? 'Besar' : 'Normal')"></span>
                </button>
            </div>

            
            <?php if (isset($component)) { $__componentOriginal785aa89cb5e4b7a0bdd2387b4230b4ed = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal785aa89cb5e4b7a0bdd2387b4230b4ed = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.theme-switcher','data' => ['id' => 'topbar-theme-switcher']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('theme-switcher'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['id' => 'topbar-theme-switcher']); ?>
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

            
            <div x-data="{ open: false }" class="relative shrink-0">
                <button type="button"
                        @click="open = !open"
                        :aria-expanded="open.toString()"
                        aria-haspopup="true"
                        @keydown.escape.window="open = false"
                        class="flex items-center gap-2.5 rounded-lg px-2.5 py-1.5 min-h-[44px]
                                hover:bg-surface-2 transition-colors duration-150
                                focus:outline-none focus:ring-2 focus:ring-accent-text focus:ring-offset-1 cursor-pointer">
                    <?php
                        $topbarUser = auth()->user();
                        $topbarDisplayName = $topbarUser?->name ?? '';
                        $topbarTeamName = $topbarUser?->teamDisplayName() ?? '';
                        $topbarRoleLabel = $topbarUser?->roleLabel() ?? '';
                        $topbarSubLabel = ($topbarUser?->isTim() && $topbarTeamName !== '')
                            ? "{$topbarTeamName} · {$topbarRoleLabel}"
                            : $topbarRoleLabel;
                    ?>
                    <div class="w-8 h-8 rounded-full bg-accent flex items-center justify-center
                                text-white font-semibold text-sm shrink-0">
                        <?php echo e(strtoupper(substr($topbarDisplayName ?: 'U', 0, 1))); ?>

                    </div>
                    <div class="hidden sm:block text-left leading-tight">
                        <p class="text-sm font-semibold text-body"><?php echo e($topbarDisplayName); ?></p>
                        <p class="text-xs text-muted"><?php echo e($topbarSubLabel); ?></p>
                    </div>
                    <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'chevron-down','class' => 'w-4 h-4 hidden sm:block text-muted']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'chevron-down','class' => 'w-4 h-4 hidden sm:block text-muted']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
                </button>

                
                <div x-show="open"
                     x-transition:enter="transition ease-out duration-100"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-75"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     @click.outside="open = false"
                     class="absolute right-0 top-full mt-2 w-52 bg-surface rounded-xl
                            shadow-lg border border-line overflow-hidden z-50 divide-y divide-line"
                     style="display:none">
                    <div class="px-4 py-3 bg-surface-2">
                        <p class="text-sm font-semibold text-body"><?php echo e($topbarDisplayName); ?></p>
                        <p class="text-xs text-muted mt-0.5"><?php echo e($topbarSubLabel); ?></p>
                    </div>
                    <div class="py-1">
                        <a href="<?php echo e(route('profile')); ?>"
                           class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm font-medium
                                  text-body hover:bg-surface-2 transition-colors duration-150">
                            <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'pencil-square','class' => 'w-4 h-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'pencil-square','class' => 'w-4 h-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
                            Profil & Kata Sandi
                        </a>
                        <a href="<?php echo e(route('help')); ?>"
                           class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm font-medium
                                  text-body hover:bg-surface-2 transition-colors duration-150">
                            <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'question-mark-circle','class' => 'w-4 h-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'question-mark-circle','class' => 'w-4 h-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
                            Bantuan Penggunaan
                        </a>
                    </div>
                    <div class="py-1">
                        <form method="POST" action="<?php echo e(route('logout')); ?>">
                            <?php echo csrf_field(); ?>
                            <button type="submit"
                                    class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm font-medium
                                           text-danger-text hover:bg-danger-bg transition-colors duration-150">
                                <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'arrow-right-on-rectangle','class' => 'w-4 h-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'arrow-right-on-rectangle','class' => 'w-4 h-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
                                Keluar dari <?php echo e(config('sopacak.nama')); ?>

                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        
        <main id="main-content" class="flex-1 overflow-y-auto">
            <div class="p-4 sm:p-6 max-w-[1400px] mx-auto">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->user()?->isUnassignedTim()): ?>
                    <div role="alert" class="mb-5 p-4 rounded-xl bg-warning-bg border border-[var(--warning-border)] text-warning-text flex items-center gap-3 shadow-xs">
                        <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'exclamation-triangle','class' => 'w-5 h-5 text-warning-text shrink-0']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'exclamation-triangle','class' => 'w-5 h-5 text-warning-text shrink-0']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
                        <p class="text-sm font-semibold">Akun Anda belum dihubungkan ke tim kerja. Hubungi admin.</p>
                    </div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php echo e($slot); ?>

            </div>
        </main>
    </div>

</div>

<?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::scripts(); ?>

<script>
    document.addEventListener('livewire:init', () => {
        Livewire.hook('request', ({ fail }) => {
            fail(({ status, preventDefault }) => {
                if (status === 419) {
                    preventDefault();
                    alert('Sesi Anda berakhir, silakan masuk kembali. Draf yang sudah tersimpan otomatis tidak hilang.');
                    window.location.href = "<?php echo e(route('login')); ?>";
                }
            });
        });
    });
</script>
<div x-data="globalTooltip()" x-cloak
     @mouseover.window="show($event)" @mouseout.window="hide($event)"
     @focusin.window="show($event)" @focusout.window="hide()"
     @keydown.escape.window="hide()" @scroll.window.passive="hide()" @resize.window="hide()">
    <div x-show="visible" x-transition.opacity.duration.120ms
         :style="`left:${x}px; top:${y}px`"
         class="fixed z-[9999] pointer-events-none -translate-y-1/2 px-2.5 py-1.5 rounded-lg bg-surface text-body border border-line text-xs font-semibold shadow-lg whitespace-nowrap"
         role="tooltip">
        <span x-text="text"></span>
        <span class="absolute right-full top-1/2 -translate-y-1/2 border-4 border-transparent border-r-[var(--surface)]"></span>
    </div>
</div>
</body>
</html>
<?php /**PATH C:\laragon\www\SopProject\resources\views/layouts/app.blade.php ENDPATH**/ ?>