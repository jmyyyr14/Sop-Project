@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'bg-surface text-body border-line-strong focus:border-accent-text focus:ring-accent-text rounded-md shadow-sm']) }}>
