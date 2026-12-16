<div class="max-w-6xl mx-auto space-y-6 pb-12">

    {{-- Header & Tombol Tambah --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-line">
        <div>
            <h1 class="text-2xl font-bold text-body tracking-tight">Kelola Akun</h1>
            <p class="mt-1 text-sm text-muted">
                Kelola akun Administrator, Pimpinan, dan Pegawai tim kerja beserta status aktif dan reset kata sandi.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <button
                type="button"
                wire:click="openCreateModal"
                class="btn-primary min-h-[44px] cursor-pointer"
            >
                <x-icon name="plus" class="w-4 h-4" />
                <span>Tambah Akun</span>
            </button>
        </div>
    </div>

    {{-- Tabs Pengaturan --}}
    <div class="flex flex-wrap items-center gap-2 border-b border-line text-sm font-semibold">
        <a href="{{ route('settings') }}" wire:navigate class="px-4 py-2.5 border-b-2 border-transparent text-muted hover:text-body hover:border-line-strong transition-colors">
            Pengaturan Umum
        </a>
        <a href="{{ route('admin.teams') }}" wire:navigate class="px-4 py-2.5 border-b-2 border-transparent text-muted hover:text-body hover:border-line-strong transition-colors">
            Daftar Tim Kerja
        </a>
        <a href="{{ route('admin.users') }}" wire:navigate class="px-4 py-2.5 border-b-2 border-accent-text text-accent-text transition-colors">
            Kelola Akun
        </a>
    </div>

    {{-- Flash Notifications --}}
    @if (session('status'))
        <div class="p-4 rounded-xl bg-success-bg border border-success-border text-success-text text-sm flex items-center justify-between" role="alert">
            <div class="flex items-center gap-2.5">
                <x-icon name="check-circle" class="w-5 h-5 text-success-text shrink-0" />
                <span>{{ session('status') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" aria-label="Tutup notifikasi" class="text-success-text hover:opacity-80 cursor-pointer">
                <x-icon name="x-mark" class="w-4 h-4" />
            </button>
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 rounded-xl bg-danger-bg border border-danger-border text-danger-text text-sm flex items-center justify-between" role="alert">
            <div class="flex items-center gap-2.5">
                <x-icon name="exclamation-circle" class="w-5 h-5 text-danger-text shrink-0" />
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" aria-label="Tutup notifikasi" class="text-danger-text hover:opacity-80 cursor-pointer">
                <x-icon name="x-mark" class="w-4 h-4" />
            </button>
        </div>
    @endif

    {{-- Pencarian & Filter --}}
    <div class="card p-4 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="lg:col-span-2 relative">
                <label for="users-search" class="sr-only">Cari nama atau email</label>
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-muted pointer-events-none">
                    <x-icon name="magnifying-glass" class="w-4 h-4" />
                </span>
                <input
                    id="users-search"
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama atau email..."
                    class="w-full min-h-[44px] text-sm rounded-lg border-line-strong bg-surface pl-9 pr-3 py-2 text-body placeholder-muted focus:border-accent-text focus:ring-2 focus:ring-accent-text/20"
                >
            </div>

            <div>
                <label for="users-filter-role" class="sr-only">Filter peran</label>
                <select
                    id="users-filter-role"
                    wire:model.live="filterRole"
                    class="w-full min-h-[44px] text-sm rounded-lg border-line-strong bg-surface px-3 py-2 text-body focus:border-accent-text focus:ring-2 focus:ring-accent-text/20"
                >
                    <option value="">Semua Peran</option>
                    <option value="admin">Admin</option>
                    <option value="pimpinan">Pimpinan</option>
                    <option value="tim">Pegawai</option>
                </select>
            </div>

            <div>
                <label for="users-filter-team" class="sr-only">Filter tim</label>
                <select
                    id="users-filter-team"
                    wire:model.live="filterTeam"
                    class="w-full min-h-[44px] text-sm rounded-lg border-line-strong bg-surface px-3 py-2 text-body focus:border-accent-text focus:ring-2 focus:ring-accent-text/20"
                >
                    <option value="">Semua Tim</option>
                    @foreach ($teams as $team)
                        <option value="{{ $team->id }}">{{ $team->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="users-filter-status" class="sr-only">Filter status</label>
                <select
                    id="users-filter-status"
                    wire:model.live="filterStatus"
                    class="w-full min-h-[44px] text-sm rounded-lg border-line-strong bg-surface px-3 py-2 text-body focus:border-accent-text focus:ring-2 focus:ring-accent-text/20"
                >
                    <option value="">Semua Status</option>
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
            </div>
        </div>

        @if ($search !== '' || $filterRole !== '' || $filterTeam !== '' || $filterStatus !== '')
            <div class="flex items-center justify-end pt-1">
                <button type="button" wire:click="resetFilters" class="text-xs font-semibold text-accent-text hover:underline cursor-pointer">
                    Reset Filter
                </button>
            </div>
        @endif
    </div>

    {{-- Tabel Akun --}}
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm min-w-[820px]">
                <thead>
                    <tr class="bg-surface-2 border-b border-line text-xs font-semibold text-muted uppercase tracking-wider">
                        <th class="py-3.5 px-4">Nama &amp; Email</th>
                        <th class="py-3.5 px-4 w-32">Peran</th>
                        <th class="py-3.5 px-4">Tim</th>
                        <th class="py-3.5 px-4 w-44">Status</th>
                        <th class="py-3.5 px-4 w-44">Terakhir Masuk</th>
                        <th class="py-3.5 px-4 w-60 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($users as $user)
                        @php
                            $roleKey = $user->normalizedRole();
                            $roleBadgeClass = match ($roleKey) {
                                'admin' => 'bg-purple-bg text-purple-text border-purple-border',
                                'pimpinan' => 'bg-accent-muted text-accent-text border-accent',
                                default => 'bg-surface-2 text-body border-line',
                            };
                            $isSelf = $user->id === auth()->id();
                            $isLastActiveAdmin = $user->isAdmin() && $user->aktif && $activeAdminCount <= 1;
                            $cannotDeactivate = $user->aktif && ($isSelf || $isLastActiveAdmin);
                        @endphp
                        <tr class="hover:bg-surface-2 transition-colors {{ !$user->aktif ? 'bg-surface-2/50 opacity-75' : '' }}">
                            <td class="py-3.5 px-4 align-middle">
                                <div class="font-semibold text-body flex items-center gap-2">
                                    <span>{{ $user->name }}</span>
                                    @if ($isSelf)
                                        <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-accent-muted text-accent-text border border-accent">Anda</span>
                                    @endif
                                </div>
                                <div class="text-xs text-muted mt-0.5">{{ $user->email }}</div>
                            </td>

                            <td class="py-3.5 px-4 align-middle">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $roleBadgeClass }}">
                                    {{ $user->roleLabel() }}
                                </span>
                            </td>

                            <td class="py-3.5 px-4 align-middle text-body">
                                @if ($roleKey === 'tim')
                                    @php
                                        $assignedTeams = $user->teams->isNotEmpty()
                                            ? $user->teams
                                            : ($user->team ? collect([$user->team]) : collect());
                                    @endphp
                                    @if ($assignedTeams->isNotEmpty())
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($assignedTeams as $assignedTeam)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-surface-2 text-body border border-line">
                                                    {{ $assignedTeam->nama }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-xs font-medium text-warning-text">Belum dihubungkan</span>
                                    @endif
                                @else
                                    <span class="text-xs text-muted">&mdash;</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 align-middle">
                                <div class="flex flex-col items-start gap-1">
                                    @if ($user->aktif)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-success-bg text-success-text border border-success-border">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-danger-bg text-danger-text border border-danger-border">
                                            Nonaktif
                                        </span>
                                    @endif

                                    @if ($user->harus_ganti_password)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-warning-bg text-warning-text border border-warning-border">
                                            Wajib ganti sandi
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="py-3.5 px-4 align-middle text-xs text-muted">
                                @if ($user->terakhir_masuk)
                                    <span title="{{ $user->terakhir_masuk->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB">
                                        {{ $user->terakhir_masuk->locale('id')->diffForHumans() }}
                                    </span>
                                @else
                                    <span>Belum pernah</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 align-middle text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <button
                                        type="button"
                                        wire:click="openEditModal({{ $user->id }})"
                                        class="btn-secondary min-h-[36px] px-3 py-1.5 text-xs font-semibold cursor-pointer"
                                    >
                                        Ubah
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="openResetPasswordModal({{ $user->id }})"
                                        class="btn-secondary min-h-[36px] px-3 py-1.5 text-xs font-semibold cursor-pointer"
                                    >
                                        Reset Sandi
                                    </button>
                                    @if (!$cannotDeactivate)
                                        <button
                                            type="button"
                                            wire:click="openToggleActiveModal({{ $user->id }})"
                                            class="min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-semibold border transition-all duration-150 cursor-pointer focus-visible:outline-none focus-visible:ring-2 {{ $user->aktif ? 'bg-danger-bg text-danger-text border-danger-border hover:bg-rose-600 hover:text-white hover:border-rose-600 hover:shadow-xs active:bg-rose-700 focus-visible:ring-rose-500/40' : 'bg-success-bg text-success-text border-success-border hover:bg-emerald-600 hover:text-white hover:border-emerald-600 hover:shadow-xs active:bg-emerald-700 focus-visible:ring-emerald-500/40' }}"
                                        >
                                            {{ $user->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    @endif

                                    @if (!$user->aktif && !$isSelf)
                                        @php
                                            $hasSopHistory = ($user->sops_count ?? 0) > 0 || ($user->sop_revisions_count ?? 0) > 0;
                                        @endphp
                                        @if (!$hasSopHistory)
                                            <button
                                                type="button"
                                                wire:click="openDeleteModal({{ $user->id }})"
                                                class="min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-semibold border bg-danger-bg text-danger-text border-danger-border hover:bg-rose-600 hover:text-white hover:border-rose-600 transition-all duration-150 cursor-pointer"
                                            >
                                                Hapus
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                disabled
                                                title="Akun memiliki arsip/riwayat SOP dan tidak dapat dihapus permanen"
                                                class="min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-semibold border bg-surface-2 text-muted border-line opacity-50 cursor-not-allowed"
                                            >
                                                Hapus
                                            </button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 px-4 text-center text-muted text-sm">
                                Tidak ada akun yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="p-4 border-t border-line">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    {{-- Modal: Tambah Akun --}}
    @if ($showCreateModal)
        <div role="dialog" aria-modal="true" aria-labelledby="modal-create-user-title"
            @keydown.escape.window="$wire.set('showCreateModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div class="bg-surface text-body rounded-2xl p-6 max-w-md w-full shadow-2xl border border-line space-y-4">
                <div class="flex items-center justify-between border-b border-line pb-3">
                    <h2 id="modal-create-user-title" class="text-lg font-bold text-body">Tambah Akun Baru</h2>
                    <button type="button" wire:click="$set('showCreateModal', false)" aria-label="Tutup modal" class="text-muted hover:text-body cursor-pointer">
                        <x-icon name="x-mark" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit.prevent="createUser" class="space-y-4">
                    <div>
                        <label for="create-user-name" class="block text-sm font-medium text-body mb-1">Nama Lengkap</label>
                        <input id="create-user-name" type="text" wire:model="createName" class="form-input min-h-[44px]" required>
                        @error('createName') <p class="text-xs text-danger-text mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="create-user-email" class="block text-sm font-medium text-body mb-1">Email</label>
                        <input id="create-user-email" type="email" wire:model="createEmail" class="form-input min-h-[44px]" required>
                        @error('createEmail') <p class="text-xs text-danger-text mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="create-user-role" class="block text-sm font-medium text-body mb-1">Peran</label>
                        <select id="create-user-role" wire:model.live="createRole" class="form-input min-h-[44px]">
                            <option value="tim">Pegawai</option>
                            <option value="pimpinan">Pimpinan</option>
                            <option value="admin">Admin</option>
                        </select>
                        @error('createRole') <p class="text-xs text-danger-text mt-1">{{ $message }}</p> @enderror
                    </div>

                    @if ($createRole === 'tim')
                        <div class="space-y-1.5">
                            <span class="block text-sm font-medium text-body">Tim Kerja</span>
                            <div class="max-h-48 overflow-y-auto rounded-xl border border-line bg-surface-2 p-2.5 space-y-1.5">
                                @foreach ($teams as $team)
                                    <label class="flex items-center gap-2.5 px-2 py-1.5 rounded-lg hover:bg-surface cursor-pointer text-sm text-body">
                                        <input type="checkbox" wire:model="createTeamIds" value="{{ $team->id }}"
                                            class="rounded border-line-strong text-accent focus:ring-accent">
                                        <span>{{ $team->nama }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <p class="text-xs text-muted">Pilih satu atau lebih tim kerja.</p>
                            @error('createTeamIds') <p class="text-xs text-danger-text mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <p class="text-xs text-muted">
                        Kata sandi acak 14 karakter akan dibuat otomatis dan ditampilkan sekali setelah akun disimpan.
                    </p>

                    <div class="flex items-center justify-end gap-3 pt-2 border-t border-line">
                        <button type="button" wire:click="$set('showCreateModal', false)" class="btn-secondary min-h-[44px] px-4 py-2 text-sm cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled" class="btn-primary min-h-[44px] px-5 py-2 text-sm cursor-pointer">
                            Simpan Akun
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal: Ubah Akun --}}
    @if ($showEditModal)
        <div role="dialog" aria-modal="true" aria-labelledby="modal-edit-user-title"
            @keydown.escape.window="$wire.set('showEditModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div class="bg-surface text-body rounded-2xl p-6 max-w-md w-full shadow-2xl border border-line space-y-4">
                <div class="flex items-center justify-between border-b border-line pb-3">
                    <h2 id="modal-edit-user-title" class="text-lg font-bold text-body">Ubah Akun</h2>
                    <button type="button" wire:click="$set('showEditModal', false)" aria-label="Tutup modal" class="text-muted hover:text-body cursor-pointer">
                        <x-icon name="x-mark" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit.prevent="updateUser" class="space-y-4">
                    <div>
                        <label for="edit-user-name" class="block text-sm font-medium text-body mb-1">Nama Lengkap</label>
                        <input id="edit-user-name" type="text" wire:model="editName" class="form-input min-h-[44px]" required>
                        @error('editName') <p class="text-xs text-danger-text mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="edit-user-email" class="block text-sm font-medium text-body mb-1">Email</label>
                        <input id="edit-user-email" type="email" wire:model="editEmail" class="form-input min-h-[44px]" required>
                        @error('editEmail') <p class="text-xs text-danger-text mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="edit-user-role" class="block text-sm font-medium text-body mb-1">Peran</label>
                        <select id="edit-user-role" wire:model.live="editRole" class="form-input min-h-[44px]">
                            <option value="tim">Pegawai</option>
                            <option value="pimpinan">Pimpinan</option>
                            <option value="admin">Admin</option>
                        </select>
                        @error('editRole') <p class="text-xs text-danger-text mt-1">{{ $message }}</p> @enderror
                    </div>

                    @if ($editRole === 'tim')
                        <div class="space-y-1.5">
                            <span class="block text-sm font-medium text-body">Tim Kerja</span>
                            <div class="max-h-48 overflow-y-auto rounded-xl border border-line bg-surface-2 p-2.5 space-y-1.5">
                                @foreach ($teams as $team)
                                    <label class="flex items-center gap-2.5 px-2 py-1.5 rounded-lg hover:bg-surface cursor-pointer text-sm text-body">
                                        <input type="checkbox" wire:model="editTeamIds" value="{{ $team->id }}"
                                            class="rounded border-line-strong text-accent focus:ring-accent">
                                        <span>{{ $team->nama }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <p class="text-xs text-muted">Pilih satu atau lebih tim kerja.</p>
                            @error('editTeamIds') <p class="text-xs text-danger-text mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div class="flex items-center justify-end gap-3 pt-2 border-t border-line">
                        <button type="button" wire:click="$set('showEditModal', false)" class="btn-secondary min-h-[44px] px-4 py-2 text-sm cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled" class="btn-primary min-h-[44px] px-5 py-2 text-sm cursor-pointer">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal: Konfirmasi Reset Kata Sandi --}}
    @if ($showResetPasswordModal)
        <div role="dialog" aria-modal="true" aria-labelledby="modal-reset-password-title"
            @keydown.escape.window="$wire.set('showResetPasswordModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div class="bg-surface text-body rounded-2xl p-6 max-w-md w-full shadow-2xl border border-line space-y-4">
                <div class="flex items-center gap-3 text-warning-text">
                    <div class="w-10 h-10 rounded-full bg-warning-bg flex items-center justify-center shrink-0">
                        <x-icon name="exclamation-triangle" class="w-5 h-5 text-warning-text" />
                    </div>
                    <div>
                        <h3 id="modal-reset-password-title" class="text-base font-bold text-body">Reset Kata Sandi</h3>
                        <p class="text-xs text-muted">{{ $resetTargetEmail }}</p>
                    </div>
                </div>

                <p class="text-sm text-body leading-relaxed">
                    Buat kata sandi acak baru untuk <strong>{{ $resetTargetName }}</strong>? Pengguna wajib mengganti kata sandinya setelah masuk berikutnya.
                </p>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-line">
                    <button type="button" wire:click="$set('showResetPasswordModal', false)" class="btn-secondary min-h-[44px] px-4 py-2 text-sm cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="confirmResetPassword" wire:loading.attr="disabled" class="btn-primary min-h-[44px] px-5 py-2 text-sm cursor-pointer">
                        Ya, Reset Sandi
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: Konfirmasi Aktifkan / Nonaktifkan Akun --}}
    @if ($showToggleActiveModal)
        <div role="dialog" aria-modal="true" aria-labelledby="modal-toggle-active-title"
            @keydown.escape.window="$wire.set('showToggleActiveModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div class="bg-surface text-body rounded-2xl p-6 max-w-md w-full shadow-2xl border border-line space-y-4">
                <div class="flex items-center gap-3 {{ $toggleTargetAktif ? 'text-danger-text' : 'text-success-text' }}">
                    <div class="w-10 h-10 rounded-full {{ $toggleTargetAktif ? 'bg-danger-bg' : 'bg-success-bg' }} flex items-center justify-center shrink-0">
                        <x-icon name="{{ $toggleTargetAktif ? 'exclamation-circle' : 'check-circle' }}" class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 id="modal-toggle-active-title" class="text-base font-bold text-body">
                            {{ $toggleTargetAktif ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                        </h3>
                    </div>
                </div>

                <p class="text-sm text-body leading-relaxed">
                    @if ($toggleTargetAktif)
                        Nonaktifkan akun <strong>{{ $toggleTargetName }}</strong>? Pengguna ini tidak akan bisa masuk ke sistem sampai diaktifkan kembali.
                    @else
                        Aktifkan kembali akun <strong>{{ $toggleTargetName }}</strong> agar dapat masuk ke sistem?
                    @endif
                </p>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-line">
                    <button type="button" wire:click="$set('showToggleActiveModal', false)" class="btn-secondary min-h-[44px] px-4 py-2 text-sm cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="confirmToggleActive" wire:loading.attr="disabled"
                        class="min-h-[44px] px-5 py-2 text-sm cursor-pointer {{ $toggleTargetAktif ? 'btn-danger' : 'btn-primary' }}">
                        {{ $toggleTargetAktif ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan' }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: Konfirmasi Hapus Akun Permanen --}}
    @if ($showDeleteModal)
        <div role="dialog" aria-modal="true" aria-labelledby="modal-delete-user-title"
            @keydown.escape.window="$wire.set('showDeleteModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div class="bg-surface text-body rounded-2xl p-6 max-w-md w-full shadow-2xl border border-line space-y-4">
                <div class="flex items-center gap-3 text-danger-text">
                    <div class="w-10 h-10 rounded-full bg-danger-bg flex items-center justify-center shrink-0">
                        <x-icon name="trash" class="w-5 h-5 text-danger-text" />
                    </div>
                    <div>
                        <h3 id="modal-delete-user-title" class="text-base font-bold text-body">Hapus Akun Permanen</h3>
                        <p class="text-xs text-muted">{{ $deleteTargetEmail }}</p>
                    </div>
                </div>

                <p class="text-sm text-body leading-relaxed">
                    Hapus permanen akun <strong>{{ $deleteTargetName }}</strong>? Tindakan ini tidak dapat dibatalkan.
                </p>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-line">
                    <button type="button" wire:click="$set('showDeleteModal', false)" class="btn-secondary min-h-[44px] px-4 py-2 text-sm cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="confirmDeleteUser" wire:loading.attr="disabled" class="btn-danger min-h-[44px] px-5 py-2 text-sm cursor-pointer">
                        Ya, Hapus Permanen
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: Hasil Kata Sandi Sementara (Sekali Tampil) --}}
    @if ($showPasswordResultModal)
        <div role="dialog" aria-modal="true" aria-labelledby="modal-password-result-title"
            x-data="{
                copied: false,
                copyFailed: false,
                async copyPassword() {
                    const input = this.$refs.tempPasswordInput;
                    if (!input) return;
                    const value = input.value;
                    this.copyFailed = false;
                    try {
                        if (navigator.clipboard && window.isSecureContext) {
                            await navigator.clipboard.writeText(value);
                            this.copied = true;
                        } else {
                            input.focus();
                            input.select();
                            input.setSelectionRange(0, value.length);
                            const ok = document.execCommand('copy');
                            if (!ok) throw new Error('execCommand failed');
                            this.copied = true;
                        }
                        setTimeout(() => { this.copied = false; }, 2000);
                    } catch (e) {
                        input.focus();
                        input.select();
                        this.copied = false;
                        this.copyFailed = true;
                    }
                }
            }"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div class="bg-surface text-body rounded-2xl p-6 max-w-md w-full shadow-2xl border border-line space-y-4">
                <div class="flex items-center gap-3 text-success-text">
                    <div class="w-10 h-10 rounded-full bg-success-bg flex items-center justify-center shrink-0">
                        <x-icon name="check-circle" class="w-5 h-5 text-success-text" />
                    </div>
                    <div>
                        <h3 id="modal-password-result-title" class="text-base font-bold text-body">{{ $generatedPasswordTitle }}</h3>
                        <p class="text-xs text-muted">{{ $generatedPasswordUserName }} ({{ $generatedPasswordUserEmail }})</p>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-warning-bg border border-warning-border text-warning-text text-xs leading-relaxed">
                    Simpan atau salin kata sandi sementara ini sekarang. Demi keamanan, kata sandi hanya ditampilkan <strong>satu kali</strong>.
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center gap-2">
                        <input
                            x-ref="tempPasswordInput"
                            type="text"
                            readonly
                            value="{{ $generatedPassword }}"
                            aria-label="Kata sandi sementara"
                            class="form-input font-mono text-sm min-h-[44px] select-all"
                        >
                        <button
                            type="button"
                            @click="copyPassword()"
                            class="btn-secondary min-h-[44px] px-4 py-2 text-xs font-semibold shrink-0 cursor-pointer"
                        >
                            <span x-show="!copied">Salin</span>
                            <span x-show="copied" style="display: none;">Tersalin</span>
                        </button>
                    </div>
                    <p x-show="copyFailed" style="display: none;" class="text-xs text-warning-text">
                        Browser memblokir salin otomatis. Silakan salin langsung dari kotak di atas (Ctrl+C).
                    </p>
                </div>

                <div class="flex items-center justify-end pt-2 border-t border-line">
                    <button type="button" wire:click="closePasswordResultModal" class="btn-primary min-h-[44px] px-5 py-2 text-sm cursor-pointer">
                        Selesai
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
