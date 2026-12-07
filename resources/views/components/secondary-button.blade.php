<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center px-4 py-2 bg-surface border border-line-strong rounded-md font-semibold text-xs text-body uppercase tracking-widest shadow-sm hover:bg-surface-2 focus:outline-none focus:ring-2 focus:ring-accent-text focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
