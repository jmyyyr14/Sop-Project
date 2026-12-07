<div class="card p-6">
    <div class="flex items-center gap-4 mb-6">
        <div class="w-12 h-12 rounded-xl bg-accent-muted flex items-center justify-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7 text-accent-text" viewBox="0 0 24 24" fill="currentColor">
                <path fill-rule="evenodd" d="M12 3.75a.75.75 0 01.75.75v6.75h6.75a.75.75 0 010 1.5h-6.75v6.75a.75.75 0 01-1.5 0v-6.75H4.5a.75.75 0 010-1.5h6.75V4.5a.75.75 0 01.75-.75z" clip-rule="evenodd"/>
            </svg>
        </div>
        <div>
            <h2 class="text-xl font-bold text-body">Buat SOP Baru</h2>
            <p class="text-muted text-sm">Wizard 4 langkah — Cover · Pelaksana · Aktivitas · Preview</p>
        </div>
    </div>

    <div class="py-10 text-center border-2 border-dashed border-line rounded-xl">
        <p class="text-muted font-medium text-base">
            Wizard pembuatan SOP sedang dimuat.
        </p>
        <a href="{{ route('dashboard') }}" wire:navigate class="btn-secondary mt-5 inline-flex">
            &larr; Kembali ke Dashboard
        </a>
    </div>
</div>
