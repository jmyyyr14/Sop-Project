//
// Theme Management (Light / Dark / System) & Livewire Navigation Persistence
(function () {
    const STORAGE_KEY = 'sopacak-theme';

    function resolvePreference(pref) {
        if (pref === 'dark' || pref === 'light' || pref === 'system') {
            return pref;
        }
        return 'light';
    }

    function applyTheme(customPref) {
        try {
            let pref = customPref;
            if (!pref) {
                try {
                    pref = localStorage.getItem(STORAGE_KEY) || 'light';
                } catch (_) {
                    pref = 'light';
                }
            }
            pref = resolvePreference(pref);

            let resolved = pref;
            if (pref === 'system') {
                const isDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                resolved = isDark ? 'dark' : 'light';
            }

            const root = document.documentElement;
            root.setAttribute('data-theme', resolved);
            root.setAttribute('data-theme-pref', pref);
            root.style.colorScheme = resolved;

            window.dispatchEvent(new CustomEvent('sopacak-theme-updated', {
                detail: { pref, resolved }
            }));
        } catch (_) {
            // Abaikan error bila DOM/storage belum siap
        }
    }

    window.sopacakApplyTheme = applyTheme;
    window.sopacakSetTheme = function (newPref) {
        const pref = resolvePreference(newPref);
        try {
            localStorage.setItem(STORAGE_KEY, pref);
        } catch (_) {
            // Abaikan jika localStorage diblokir
        }
        applyTheme(pref);
    };

    // Pasang ulang tema & ukuran font setelah navigasi Livewire (wire:navigate)
    document.addEventListener('livewire:navigated', () => {
        applyTheme();
        try {
            const savedSize = localStorage.getItem('fontSizePreference') || 'normal';
            document.documentElement.setAttribute('data-font-size', savedSize);
        } catch (_) {}
    });

    // Sinkronisasi tema dan ukuran font lintas tab browser
    window.addEventListener('storage', (e) => {
        if (e.key === STORAGE_KEY) {
            applyTheme(e.newValue || 'light');
        } else if (e.key === 'fontSizePreference') {
            try {
                document.documentElement.setAttribute('data-font-size', e.newValue || 'normal');
            } catch (_) {}
        }
    });

    // Dengarkan perubahan tema sistem operasi saat pilihan 'system'
    try {
        const mql = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)');
        if (mql) {
            const onSystemChange = () => {
                let currentPref = 'light';
                try {
                    currentPref = localStorage.getItem(STORAGE_KEY) || document.documentElement.getAttribute('data-theme-pref') || 'light';
                } catch (_) {
                    currentPref = document.documentElement.getAttribute('data-theme-pref') || 'light';
                }
                if (currentPref === 'system') {
                    applyTheme('system');
                }
            };
            if (typeof mql.addEventListener === 'function') {
                mql.addEventListener('change', onSystemChange);
            } else if (typeof mql.addListener === 'function') {
                mql.addListener(onSystemChange);
            }
        }
    } catch (_) {}
})();

// Global Tooltip component
document.addEventListener('alpine:init', () => {
    Alpine.data('globalTooltip', () => ({
        visible: false, text: '', x: 0, y: 0,
        show(e){
            const el = e.target.closest?.('[data-tooltip]');
            if(!el){ this.visible=false; return; }
            if(el.dataset.tooltipWhen === 'collapsed' && !document.documentElement.hasAttribute('data-sidebar-mini') ) { this.visible=false; return; }
            const r = el.getBoundingClientRect();
            this.text = el.dataset.tooltip;
            this.x = r.right + 12;
            this.y = r.top + r.height/2;
            this.visible = true;
        },
        hide(e){
            if(e && e.relatedTarget && e.relatedTarget.closest?.('[data-tooltip]')) return;
            this.visible=false;
        }
    }));
});
