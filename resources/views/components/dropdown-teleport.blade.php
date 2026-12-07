@props([
    'id' => null,
    'width' => 'w-44',
])

@php
    $dropdownId = $id ?? 'dropdown_' . uniqid();
@endphp

<div
    x-data="{
        open: false,
        id: '{{ $dropdownId }}',
        top: 0,
        left: 0,
        cleanupListeners: null,

        init() {
            // Tutup jika dropdown lain terbuka
            window.addEventListener('dropdown-opened', (e) => {
                if (e.detail !== this.id && this.open) {
                    this.close(false);
                }
            });
        },

        toggle() {
            if (this.open) {
                this.close(true);
            } else {
                this.openMenu();
            }
        },

        openMenu() {
            // Pastikan hanya satu menu terbuka
            window.dispatchEvent(new CustomEvent('dropdown-opened', { detail: this.id }));
            this.open = true;
            this.updatePosition();

            this.$nextTick(() => {
                this.updatePosition();
                const items = this.getFocusableItems();
                if (items.length > 0) {
                    items[0].focus();
                }
            });

            // Tutup saat scroll kontainer/halaman atau ukuran jendela berubah
            const handleScroll = (e) => {
                if (this.open) {
                    if (this.$refs.menu && !this.$refs.menu.contains(e.target)) {
                        this.close(false);
                    }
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
            const menuHeight = menu && menu.offsetHeight > 0 ? menu.offsetHeight : 180;
            const menuWidth = menu && menu.offsetWidth > 0 ? menu.offsetWidth : 176;

            const spaceBelow = window.innerHeight - rect.bottom;
            const spaceAbove = rect.top;

            // Buka ke bawah bila ruang di bawah cukup (minimal tinggi menu + 8px), jika tidak buka ke atas (flip)
            let topPos;
            if (spaceBelow >= (menuHeight + 8)) {
                topPos = rect.bottom + 4;
            } else if (spaceAbove >= (menuHeight + 8) || spaceAbove > spaceBelow) {
                topPos = rect.top - menuHeight - 4;
            } else {
                topPos = rect.bottom + 4;
            }

            // Batasi agar tetap di dalam layar
            topPos = Math.max(8, Math.min(topPos, window.innerHeight - menuHeight - 8));

            // Rata kanan dengan tombol; jika melewati tepi layar, geser agar tetap terlihat penuh
            let leftPos = rect.right - menuWidth;
            if (leftPos < 8) {
                leftPos = 8;
            }
            if (leftPos + menuWidth > window.innerWidth - 8) {
                leftPos = window.innerWidth - menuWidth - 8;
            }
            leftPos = Math.max(8, leftPos);

            this.top = Math.round(topPos);
            this.left = Math.round(leftPos);
        },

        getFocusableItems() {
            if (!this.$refs.menu) return [];
            return Array.from(this.$refs.menu.querySelectorAll('a, button:not([disabled])'));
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
    class="relative inline-block text-left"
    @keydown.escape.window="if (open) close(true)"
>
    {{-- Tombol Pemicu --}}
    @if (isset($trigger))
        <div x-ref="trigger" @click="toggle()" @keydown.down.prevent="openMenu()">
            {{ $trigger }}
        </div>
    @else
        <button
            x-ref="trigger"
            type="button"
            @click="toggle()"
            @keydown.down.prevent="openMenu()"
            class="icon-btn"
            title="Aksi Lainnya"
            :aria-expanded="open.toString()"
            aria-haspopup="true"
        >
            <x-icon name="ellipsis-vertical" class="w-4 h-4" />
        </button>
    @endif

    {{-- Menu Teleport ke body dengan fixed positioning --}}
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
            @click="close(false)"
            :style="`position: fixed; top: ${top}px; left: ${left}px; z-index: 9999; display: ${open ? 'block' : 'none'};`"
            class="{{ $width }} bg-surface text-body rounded-xl shadow-xl border border-line py-1 origin-top-right text-left focus:outline-none"
            role="menu"
            tabindex="-1"
        >
            {{ $slot }}
        </div>
    </template>
</div>
