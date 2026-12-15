<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component {
    public LoginForm $form;

    public function login(): void
    {
        $this->form->email = strtolower(trim($this->form->email));
        $this->validate();
        $this->form->authenticate();
        Session::regenerate();
        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if (session('error'))
        <div role="alert" class="mb-4 p-3.5 rounded-xl bg-danger-bg border border-danger-border text-danger-text text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif

    <form wire:submit="login" class="space-y-6" novalidate>

        {{-- Email --}}
        <div>
            <label for="email" class="block text-sm font-semibold text-body mb-2">
                Alamat Email
            </label>
            <input wire:model="form.email" id="email" type="email" name="email" class="form-input w-full"
                placeholder="Masukkan alamat email disini" required autofocus autocomplete="username">
            <x-input-error :messages="$errors->get('form.email')" class="mt-1.5" />
        </div>

        {{-- Password --}}
        <div x-data="{ showPassword: false }">
            <label for="password" class="block text-sm font-semibold text-body mb-2">
                Kata Sandi
            </label>
            <div class="relative">
                <input wire:model="form.password" id="password" :type="showPassword ? 'text' : 'password'" name="password"
                    class="form-input w-full pr-11"
                    placeholder="••••••••" required autocomplete="current-password">
                <button type="button"
                    @click="showPassword = !showPassword"
                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-muted hover:text-body transition-colors cursor-pointer">
                    <svg x-show="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <svg x-show="showPassword" style="display: none;" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('form.password')" class="mt-1.5" />
        </div>

        {{-- Submit --}}
        <button type="submit" id="btn-login" class="btn-primary w-full justify-center py-3 text-base font-semibold">
            Masuk ke {{ config('sopacak.nama') }}
        </button>

        <p class="text-center text-xs text-muted">
            Lupa kata sandi? Hubungi admin.
        </p>
    </form>
</div>
