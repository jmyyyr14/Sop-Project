<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 bg-accent border border-transparent rounded-md font-semibold text-xs text-on-accent uppercase tracking-widest hover:opacity-95 focus:outline-none focus:ring-2 focus:ring-accent-text focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
