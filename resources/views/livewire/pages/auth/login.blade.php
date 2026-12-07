<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component {
    public LoginForm $form;

    public function login(): void
    {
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
        <div>
            <label for="password" class="block text-sm font-semibold text-body mb-2">
                Kata Sandi
            </label>
            <input wire:model="form.password" id="password" type="password" name="password" class="form-input w-full"
                placeholder="••••••••" required autocomplete="current-password">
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
