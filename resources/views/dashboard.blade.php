<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <div class="w-1 h-6 bg-accent rounded-full"></div>
            <h2 class="font-semibold text-xl text-body leading-tight">
                {{ __('Dashboard') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-[1400px] mx-auto">
            <div class="bg-surface overflow-hidden shadow-sm rounded-xl border border-line">
                <div class="p-6 text-body">
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 rounded-xl bg-accent-muted text-accent-text flex items-center justify-center shrink-0">
                            <x-icon name="document-text" class="w-6 h-6" />
                        </div>
                        <div>
                            <h3 class="font-bold text-lg text-body">Selamat datang di {{ config('sopacak.nama') }}</h3>
                            <p class="text-sm text-muted mt-1">
                                Anda telah masuk. Mulai kelola Standar Operasional Prosedur (SOP) Anda sekarang.
                            </p>
                        </div>
                    </div>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="{{ route('sop.index') }}" wire:navigate class="btn-primary">
                            <x-icon name="document-text" class="w-4 h-4" />
                            <span>Buka Daftar SOP</span>
                        </a>
                        <a href="{{ route('sop.create', ['kategori' => 'reguler']) }}" wire:navigate class="btn-secondary">
                            <x-icon name="plus" class="w-4 h-4" />
                            <span>Buat SOP Baru</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
