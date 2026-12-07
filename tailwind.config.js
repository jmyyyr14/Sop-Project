import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: ['selector', '[data-theme="dark"]'],

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/Livewire/**/*.php',
        './app/Http/Livewire/**/*.php',
    ],

    safelist: [
        // Alpine dynamic sidebar classes
        'translate-x-0', '-translate-x-full',
        'opacity-0', 'opacity-100',
        'max-w-0', 'max-w-[160px]', 'max-w-[180px]', 'max-w-[200px]',
        'scale-95', 'scale-100',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            fontSize: {
                '2xs': ['0.6875rem', { lineHeight: '1rem' }],
            },
            colors: {
                page:            'var(--page)',
                surface:         'var(--surface)',
                'surface-2':     'var(--surface-2)',
                line:            'var(--border)',
                'line-strong':   'var(--border-strong)',
                body:            'var(--text)',
                muted:           'var(--text-2)',
                accent:          'var(--accent)',
                'on-accent':     'var(--on-accent)',
                'accent-text':   'var(--accent-text)',
                'accent-muted':  'var(--accent-muted)',
                'accent-soft':   'var(--accent-soft)',
                orange:          'var(--orange)',
                'orange-soft':   'var(--orange-soft)',
                'success-bg':    'var(--success-bg)',
                'success-text':  'var(--success-text)',
                'success-border':'var(--success-border)',
                'warning-bg':    'var(--warning-bg)',
                'warning-text':  'var(--warning-text)',
                'warning-border':'var(--warning-border)',
                'danger-bg':     'var(--danger-bg)',
                'danger-text':   'var(--danger-text)',
                'danger-border': 'var(--danger-border)',
                'purple-bg':     'var(--purple-bg)',
                'purple-text':   'var(--purple-text)',
                'purple-border': 'var(--purple-border)',
                'team-badge-bg': 'var(--team-badge-bg)',
                'team-badge-text':'var(--team-badge-text)',
                'team-badge-border':'var(--team-badge-border)',
                bps: {
                    primary:         '#0B5FA5',
                    'primary-dark':  '#084a82',
                    'primary-darker':'#063669',
                    orange:          '#F7941D',
                    green:           '#6DB33F',
                },
            },
            boxShadow: {
                card: '0 1px 4px 0 rgba(0,0,0,0.07)',
            },
        },
    },

    plugins: [forms],
};
