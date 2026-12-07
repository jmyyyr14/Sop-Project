<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-body leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (auth()->user()?->harus_ganti_password || session('force_password_change'))
                <div role="alert" class="p-4 rounded-xl bg-warning-bg border border-[var(--warning-border)] text-warning-text flex items-center gap-3 shadow-xs">
                    <x-icon name="exclamation-triangle" class="w-5 h-5 text-warning-text shrink-0" />
                    <p class="text-sm font-semibold">
                        {{ session('force_password_change') ?: 'Demi keamanan, silakan buat kata sandi baru Anda' }}
                    </p>
                </div>
            @endif

            <div class="p-4 sm:p-8 bg-surface border border-line shadow sm:rounded-lg">
                <div class="max-w-xl">
                    <livewire:profile.update-profile-information-form />
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-surface border border-line shadow sm:rounded-lg">
                <div class="max-w-xl">
                    <livewire:profile.update-password-form />
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-surface border border-line shadow sm:rounded-lg">
                <div class="max-w-xl">
                    <livewire:profile.delete-user-form />
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
