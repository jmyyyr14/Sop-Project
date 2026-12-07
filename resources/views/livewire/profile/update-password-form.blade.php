<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new class extends Component
{
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', 'min:12', 'different:current_password', 'confirmed'],
            ], [
                'password.min' => 'Kata sandi baru minimal 12 karakter.',
                'password.different' => 'Kata sandi baru tidak boleh sama dengan kata sandi lama.',
                'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
            'harus_ganti_password' => false,
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
    }
}; ?>

<section>
    <header>
        <h2 class="text-lg font-bold text-body">
            Ubah Kata Sandi
        </h2>

        <p class="mt-1 text-sm text-muted">
            Pastikan akun Anda menggunakan kata sandi yang kuat dan aman untuk menjaga keamanan akses {{ config('sopacak.nama') }}.
        </p>
    </header>

    <form wire:submit="updatePassword" class="mt-6 space-y-6">
        <div>
            <label for="update_password_current_password" class="block text-sm font-semibold text-body">
                Kata Sandi Saat Ini <span class="text-danger-text">*</span>
            </label>
            <x-text-input wire:model="current_password" id="update_password_current_password" name="current_password" type="password" class="mt-1 block w-full py-2.5" autocomplete="current-password" placeholder="Ketik kata sandi Anda saat ini" />
            <x-input-error :messages="$errors->get('current_password')" class="mt-2" />
        </div>

        <div>
            <label for="update_password_password" class="block text-sm font-semibold text-body">
                Kata Sandi Baru <span class="text-danger-text">*</span>
            </label>
            <x-text-input wire:model="password" id="update_password_password" name="password" type="password" class="mt-1 block w-full py-2.5" autocomplete="new-password" placeholder="Minimal 12 karakter dan berbeda dari kata sandi lama" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <label for="update_password_password_confirmation" class="block text-sm font-semibold text-body">
                Konfirmasi Kata Sandi Baru <span class="text-danger-text">*</span>
            </label>
            <x-text-input wire:model="password_confirmation" id="update_password_password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full py-2.5" autocomplete="new-password" placeholder="Ketik ulang kata sandi baru" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center gap-4">
            <button type="submit"
                    class="btn-primary min-h-[44px] px-6 text-sm">
                <span>Simpan Kata Sandi</span>
            </button>

            <x-action-message class="text-sm font-medium text-success-text flex items-center gap-1.5" on="password-updated">
                <x-icon name="check-circle" class="w-4 h-4 text-success-text" />
                <span>Kata sandi berhasil diperbarui.</span>
            </x-action-message>
        </div>
    </form>
</section>
