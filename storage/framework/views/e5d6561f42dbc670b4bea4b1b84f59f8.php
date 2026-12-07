<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'id' => null,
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
    'id' => null,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $switcherId = $id ?? 'theme_switcher_' . uniqid();
?>

<div
    x-data="{
        open: false,
        id: '<?php echo e($switcherId); ?>',
        pref: 'light',
        resolved: 'light',
        top: 0,
        left: 0,
        cleanupListeners: null,

        init() {
            this.syncFromDom();

            window.addEventListener('sopacak-theme-updated', (e) => {
                if (e.detail) {
                    this.pref = e.detail.pref || 'light';
                    this.resolved = e.detail.resolved || 'light';
                } else {
                    this.syncFromDom();
                }
            });

            window.addEventListener('dropdown-opened', (e) => {
                if (e.detail !== this.id && this.open) {
                    this.close(false);
                }
            });
        },

        syncFromDom() {
            try {
                this.pref = localStorage.getItem('sopacak-theme') || document.documentElement.getAttribute('data-theme-pref') || 'light';
            } catch (_) {
                this.pref = document.documentElement.getAttribute('data-theme-pref') || 'light';
            }
            if (!['light', 'dark', 'system'].includes(this.pref)) {
                this.pref = 'light';
            }
            this.resolved = document.documentElement.getAttribute('data-theme') || (this.pref === 'dark' ? 'dark' : 'light');
        },

        get label() {
            if (this.pref === 'dark') return 'Gelap';
            if (this.pref === 'system') return 'Ikuti perangkat';
            return 'Terang';
        },

        get tooltipText() {
            return 'Tampilan: ' + this.label;
        },

        selectTheme(newPref) {
            this.pref = newPref;
            if (typeof window.sopacakSetTheme === 'function') {
                window.sopacakSetTheme(newPref);
            } else {
                try {
                    localStorage.setItem('sopacak-theme', newPref);
                } catch (_) {}
                let res = newPref;
                if (newPref === 'system') {
                    res = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
                }
                document.documentElement.setAttribute('data-theme', res);
                document.documentElement.setAttribute('data-theme-pref', newPref);
                document.documentElement.style.colorScheme = res;
                this.resolved = res;
            }
            this.close(true);
        },

        toggle() {
            if (this.open) {
                this.close(true);
            } else {
                this.openMenu();
            }
        },

        openMenu() {
            window.dispatchEvent(new CustomEvent('dropdown-opened', { detail: this.id }));
            this.open = true;
            this.updatePosition();

            this.$nextTick(() => {
                this.updatePosition();
                const items = this.getFocusableItems();
                const activeIdx = ['light', 'dark', 'system'].indexOf(this.pref);
                if (items[activeIdx]) {
                    items[activeIdx].focus();
                } else if (items.length > 0) {
                    items[0].focus();
                }
            });

            const handleScroll = (e) => {
                if (this.open && this.$refs.menu && !this.$refs.menu.contains(e.target)) {
                    this.close(false);
                }
            };

            const handleResize = () => {
                if (this.open) {
                    this.close(false);
                }
            };

            window.addEventListener('scroll', handleScroll, { capture: true, passive: true });
            window.addEventListener('resize', handleResize, { passive: true });

            this.cleanupListeners = () => {
                window.removeEventListener('scroll', handleScroll, { capture: true });
                window.removeEventListener('resize', handleResize);
            };
        },

        close(returnFocus = true) {
            if (!this.open) return;
            this.open = false;
            if (this.cleanupListeners) {
                this.cleanupListeners();
                this.cleanupListeners = null;
            }
            if (returnFocus) {
                this.$nextTick(() => {
                    if (this.$refs.trigger) {
                        this.$refs.trigger.focus();
                    }
                });
            }
        },

        updatePosition() {
            if (!this.$refs.trigger) return;
            const rect = this.$refs.trigger.getBoundingClientRect();
            const menu = this.$refs.menu;
            const menuHeight = menu && menu.offsetHeight > 0 ? menu.offsetHeight : 148;
            const menuWidth = menu && menu.offsetWidth > 0 ? menu.offsetWidth : 192;

            const spaceBelow = window.innerHeight - rect.bottom;
            const spaceAbove = rect.top;

            let topPos;
            if (spaceBelow >= (menuHeight + 8)) {
                topPos = rect.bottom + 6;
            } else if (spaceAbove >= (menuHeight + 8) || spaceAbove > spaceBelow) {
                topPos = rect.top - menuHeight - 6;
            } else {
                topPos = rect.bottom + 6;
            }

            topPos = Math.max(8, Math.min(topPos, window.innerHeight - menuHeight - 8));

            let leftPos = rect.right - menuWidth;
            if (leftPos < 8) leftPos = 8;
            if (leftPos + menuWidth > window.innerWidth - 8) {
                leftPos = window.innerWidth - menuWidth - 8;
            }
            leftPos = Math.max(8, leftPos);

            this.top = Math.round(topPos);
            this.left = Math.round(leftPos);
        },

        getFocusableItems() {
            if (!this.$refs.menu) return [];
            return Array.from(this.$refs.menu.querySelectorAll('button:not([disabled])'));
        },

        handleKeyDown(e) {
            if (!this.open) return;
            const items = this.getFocusableItems();
            if (items.length === 0) return;
            const currentIndex = items.indexOf(document.activeElement);

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                const nextIndex = currentIndex < items.length - 1 ? currentIndex + 1 : 0;
                items[nextIndex].focus();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                const prevIndex = currentIndex > 0 ? currentIndex - 1 : items.length - 1;
                items[prevIndex].focus();
            } else if (e.key === 'Home') {
                e.preventDefault();
                items[0].focus();
            } else if (e.key === 'End') {
                e.preventDefault();
                items[items.length - 1].focus();
            } else if (e.key === 'Escape') {
                e.preventDefault();
                this.close(true);
            }
        }
    }"
    <?php echo e($attributes->merge(['id' => $switcherId, 'class' => 'relative inline-block text-left shrink-0'])); ?>

    @keydown.escape.window="if (open) close(true)"
>
    <button
        x-ref="trigger"
        type="button"
        @click="toggle()"
        @keydown.down.prevent="openMenu()"
        @keydown.up.prevent="openMenu()"
        :title="tooltipText"
        :aria-label="tooltipText"
        :aria-expanded="open.toString()"
        aria-haspopup="menu"
        class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] px-2.5 py-1.5 rounded-lg bg-surface text-body hover:bg-surface-2 border border-line transition-colors duration-150 cursor-pointer focus:outline-none focus:ring-2 focus:ring-accent-text"
    >
        <span x-show="pref === 'light'" class="inline-flex items-center justify-center">
            <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'sun','class' => 'w-5 h-5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'sun','class' => 'w-5 h-5']); ?>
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
        </span>
        <span x-show="pref === 'dark'" x-cloak class="inline-flex items-center justify-center">
            <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'moon','class' => 'w-5 h-5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'moon','class' => 'w-5 h-5']); ?>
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
        </span>
        <span x-show="pref === 'system'" x-cloak class="inline-flex items-center justify-center">
            <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'device-desktop','class' => 'w-5 h-5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'device-desktop','class' => 'w-5 h-5']); ?>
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
        </span>
    </button>

    <template x-teleport="body">
        <div
            x-ref="menu"
            x-show="open"
            x-transition:enter="transition ease-out duration-100"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            @click.outside="close(false)"
            @keydown="handleKeyDown($event)"
            :style="`position: fixed; top: ${top}px; left: ${left}px; display: ${open ? 'block' : 'none'};`"
            class="z-[60] w-48 bg-surface text-body rounded-xl shadow-xl border border-line py-1.5 origin-top-right text-left focus:outline-none"
            role="menu"
            aria-label="Pilih mode tampilan"
            tabindex="-1"
        >
            
            <button
                type="button"
                role="menuitemradio"
                :aria-checked="(pref === 'light').toString()"
                @click="selectTheme('light')"
                class="flex items-center justify-between gap-2.5 w-full min-h-[44px] px-3.5 py-2 text-sm font-medium transition-colors duration-100 cursor-pointer focus:outline-none focus:bg-surface-2"
                :class="pref === 'light' ? 'text-accent-text bg-surface-2/70 font-semibold' : 'text-body hover:bg-surface-2'"
            >
                <span class="inline-flex items-center gap-2.5">
                    <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'sun','class' => 'w-4 h-4 shrink-0']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'sun','class' => 'w-4 h-4 shrink-0']); ?>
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
                    <span>Terang</span>
                </span>
                <span x-show="pref === 'light'" class="text-accent-text shrink-0">
                    <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'check','class' => 'w-4 h-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'check','class' => 'w-4 h-4']); ?>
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
                </span>
            </button>

            
            <button
                type="button"
                role="menuitemradio"
                :aria-checked="(pref === 'dark').toString()"
                @click="selectTheme('dark')"
                class="flex items-center justify-between gap-2.5 w-full min-h-[44px] px-3.5 py-2 text-sm font-medium transition-colors duration-100 cursor-pointer focus:outline-none focus:bg-surface-2"
                :class="pref === 'dark' ? 'text-accent-text bg-surface-2/70 font-semibold' : 'text-body hover:bg-surface-2'"
            >
                <span class="inline-flex items-center gap-2.5">
                    <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'moon','class' => 'w-4 h-4 shrink-0']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'moon','class' => 'w-4 h-4 shrink-0']); ?>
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
                    <span>Gelap</span>
                </span>
                <span x-show="pref === 'dark'" x-cloak class="text-accent-text shrink-0">
                    <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'check','class' => 'w-4 h-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'check','class' => 'w-4 h-4']); ?>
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
                </span>
            </button>

            
            <button
                type="button"
                role="menuitemradio"
                :aria-checked="(pref === 'system').toString()"
                @click="selectTheme('system')"
                class="flex items-center justify-between gap-2.5 w-full min-h-[44px] px-3.5 py-2 text-sm font-medium transition-colors duration-100 cursor-pointer focus:outline-none focus:bg-surface-2"
                :class="pref === 'system' ? 'text-accent-text bg-surface-2/70 font-semibold' : 'text-body hover:bg-surface-2'"
            >
                <span class="inline-flex items-center gap-2.5">
                    <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'device-desktop','class' => 'w-4 h-4 shrink-0']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'device-desktop','class' => 'w-4 h-4 shrink-0']); ?>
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
                    <span>Ikuti perangkat</span>
                </span>
                <span x-show="pref === 'system'" x-cloak class="text-accent-text shrink-0">
                    <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'check','class' => 'w-4 h-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'check','class' => 'w-4 h-4']); ?>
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
                </span>
            </button>
        </div>
    </template>
</div>
<?php /**PATH C:\laragon\www\SopProject\resources\views/components/theme-switcher.blade.php ENDPATH**/ ?>