<?php

namespace App\Livewire\Admin;

use App\Models\Sop;
use App\Models\SopRevision;
use App\Models\Team;
use App\Models\User;
use App\Support\TemporaryPassword;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Kelola Akun')]
class ManageUsers extends Component
{
    use WithPagination;

    // Filters
    public string $search = '';

    public string $filterRole = ''; // '' | 'admin' | 'pimpinan' | 'tim'

    public string $filterTeam = ''; // '' | team_id

    public string $filterStatus = ''; // '' | 'aktif' | 'nonaktif'

    // Create modal
    public bool $showCreateModal = false;

    public string $createName = '';

    public string $createEmail = '';

    public string $createRole = 'tim';

    /** @var array<int, int|string> */
    public array $createTeamIds = [];

    // Edit modal
    public bool $showEditModal = false;

    public ?int $editingUserId = null;

    public string $editName = '';

    public string $editEmail = '';

    public string $editRole = 'tim';

    /** @var array<int, int|string> */
    public array $editTeamIds = [];

    // Reset password modal
    public bool $showResetPasswordModal = false;

    public ?int $resetTargetId = null;

    public string $resetTargetName = '';

    public string $resetTargetEmail = '';

    // Toggle active modal
    public bool $showToggleActiveModal = false;

    public ?int $toggleTargetId = null;

    public string $toggleTargetName = '';

    public bool $toggleTargetAktif = true;

    // Delete inactive account modal
    public bool $showDeleteModal = false;

    public ?int $deleteTargetId = null;

    public string $deleteTargetName = '';

    public string $deleteTargetEmail = '';

    // One-time password result modal
    public bool $showPasswordResultModal = false;

    public string $generatedPassword = '';

    public string $generatedPasswordUserName = '';

    public string $generatedPasswordUserEmail = '';

    public string $generatedPasswordTitle = '';

    public function mount(): void
    {
        Gate::authorize('admin');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterRole(): void
    {
        $this->resetPage();
    }

    public function updatedFilterTeam(): void
    {
        $this->resetPage();
    }

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        Gate::authorize('admin');
        $this->search = '';
        $this->filterRole = '';
        $this->filterTeam = '';
        $this->filterStatus = '';
        $this->resetPage();
    }

    public function updatedCreateRole(string $value): void
    {
        if ($value !== 'tim') {
            $this->createTeamIds = [];
        }
    }

    public function updatedEditRole(string $value): void
    {
        if ($value !== 'tim') {
            $this->editTeamIds = [];
        }
    }

    public function openCreateModal(): void
    {
        Gate::authorize('admin');
        $this->reset(['createName', 'createEmail', 'createTeamIds']);
        $this->createRole = 'tim';
        $this->resetErrorBag();
        $this->showCreateModal = true;
    }

    public function createUser(): void
    {
        Gate::authorize('admin');

        $this->createName = trim($this->createName);
        $this->createEmail = strtolower(trim($this->createEmail));
        $this->createTeamIds = $this->createRole === 'tim'
            ? array_values(array_unique(array_filter(array_map('intval', $this->createTeamIds), fn (int $id) => $id > 0)))
            : [];

        $validated = $this->validate([
            'createName' => ['required', 'string', 'max:255'],
            'createEmail' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'createRole' => ['required', Rule::in(['admin', 'pimpinan', 'tim'])],
            'createTeamIds' => $this->createRole === 'tim'
                ? ['required', 'array', 'min:1']
                : ['nullable', 'array'],
            'createTeamIds.*' => ['integer', Rule::exists('teams', 'id')],
        ], [
            'createName.required' => 'Nama wajib diisi.',
            'createEmail.required' => 'Email wajib diisi.',
            'createEmail.email' => 'Format email tidak valid.',
            'createEmail.unique' => 'Email sudah terdaftar.',
            'createRole.required' => 'Peran wajib dipilih.',
            'createRole.in' => 'Peran tidak valid.',
            'createTeamIds.required' => 'Minimal 1 tim kerja wajib dipilih untuk akun Pegawai.',
            'createTeamIds.min' => 'Minimal 1 tim kerja wajib dipilih untuk akun Pegawai.',
            'createTeamIds.*.exists' => 'Tim kerja tidak ditemukan.',
        ]);

        $plainPassword = TemporaryPassword::generate(14);
        $teamIds = $validated['createRole'] === 'tim' ? $validated['createTeamIds'] : [];

        $user = User::create([
            'name' => $validated['createName'],
            'email' => $validated['createEmail'],
            'password' => Hash::make($plainPassword),
            'role' => $validated['createRole'],
            'team_id' => $teamIds[0] ?? null,
            'aktif' => true,
            'harus_ganti_password' => true,
            'email_verified_at' => now(),
        ]);

        $user->syncTeams($teamIds);

        $this->showCreateModal = false;
        $this->reset(['createName', 'createEmail', 'createTeamIds']);
        $this->createRole = 'tim';

        $this->generatedPassword = $plainPassword;
        $this->generatedPasswordUserName = $user->name;
        $this->generatedPasswordUserEmail = $user->email;
        $this->generatedPasswordTitle = 'Akun Baru Berhasil Dibuat';
        $this->showPasswordResultModal = true;

        session()->flash('status', "Akun {$user->name} berhasil dibuat.");
    }

    public function openEditModal(int $userId): void
    {
        Gate::authorize('admin');

        $user = User::with('teams:id')->findOrFail($userId);
        $this->editingUserId = $user->id;
        $this->editName = $user->name;
        $this->editEmail = $user->email;
        $this->editRole = $user->normalizedRole();
        $this->editTeamIds = $this->editRole === 'tim' ? $user->teamIds() : [];

        $this->resetErrorBag();
        $this->showEditModal = true;
    }

    public function updateUser(): void
    {
        Gate::authorize('admin');

        if (! $this->editingUserId) {
            return;
        }

        $target = User::findOrFail($this->editingUserId);

        $this->editName = trim($this->editName);
        $this->editEmail = strtolower(trim($this->editEmail));
        $this->editTeamIds = $this->editRole === 'tim'
            ? array_values(array_unique(array_filter(array_map('intval', $this->editTeamIds), fn (int $id) => $id > 0)))
            : [];

        $validated = $this->validate([
            'editName' => ['required', 'string', 'max:255'],
            'editEmail' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target->id)],
            'editRole' => ['required', Rule::in(['admin', 'pimpinan', 'tim'])],
            'editTeamIds' => $this->editRole === 'tim'
                ? ['required', 'array', 'min:1']
                : ['nullable', 'array'],
            'editTeamIds.*' => ['integer', Rule::exists('teams', 'id')],
        ], [
            'editName.required' => 'Nama wajib diisi.',
            'editEmail.required' => 'Email wajib diisi.',
            'editEmail.email' => 'Format email tidak valid.',
            'editEmail.unique' => 'Email sudah digunakan akun lain.',
            'editRole.required' => 'Peran wajib dipilih.',
            'editRole.in' => 'Peran tidak valid.',
            'editTeamIds.required' => 'Minimal 1 tim kerja wajib dipilih untuk akun Pegawai.',
            'editTeamIds.min' => 'Minimal 1 tim kerja wajib dipilih untuk akun Pegawai.',
            'editTeamIds.*.exists' => 'Tim kerja tidak ditemukan.',
        ]);

        // Guardrail: minimal harus ada 1 admin aktif yang tersisa
        if ($target->isAdmin() && $target->aktif && $validated['editRole'] !== 'admin') {
            $hasOtherActiveAdmin = User::where('role', 'admin')
                ->where('aktif', true)
                ->where('id', '!=', $target->id)
                ->exists();

            if (! $hasOtherActiveAdmin) {
                $message = $target->id === Auth::id()
                    ? 'Anda tidak dapat menurunkan peran akun Anda sendiri karena tidak ada admin aktif lain.'
                    : 'Tidak dapat menurunkan peran satu-satunya admin aktif yang tersisa.';

                $this->addError('editRole', $message);
                session()->flash('error', $message);

                return;
            }
        }

        $teamIds = $validated['editRole'] === 'tim' ? $validated['editTeamIds'] : [];

        $target->update([
            'name' => $validated['editName'],
            'email' => $validated['editEmail'],
            'role' => $validated['editRole'],
            'team_id' => $teamIds[0] ?? null,
        ]);

        $target->syncTeams($teamIds);

        $this->showEditModal = false;
        $this->reset(['editingUserId', 'editName', 'editEmail', 'editTeamIds']);
        $this->editRole = 'tim';

        session()->flash('status', "Data akun {$target->name} berhasil diperbarui.");
    }

    public function openResetPasswordModal(int $userId): void
    {
        Gate::authorize('admin');

        $user = User::findOrFail($userId);
        $this->resetTargetId = $user->id;
        $this->resetTargetName = $user->name;
        $this->resetTargetEmail = $user->email;
        $this->showResetPasswordModal = true;
    }

    public function confirmResetPassword(): void
    {
        Gate::authorize('admin');

        if (! $this->resetTargetId) {
            return;
        }

        $target = User::findOrFail($this->resetTargetId);
        $plainPassword = TemporaryPassword::generate(14);

        $target->forceFill([
            'password' => Hash::make($plainPassword),
            'harus_ganti_password' => true,
            'remember_token' => Str::random(60),
        ])->save();

        $this->showResetPasswordModal = false;
        $this->reset(['resetTargetId', 'resetTargetName', 'resetTargetEmail']);

        $this->generatedPassword = $plainPassword;
        $this->generatedPasswordUserName = $target->name;
        $this->generatedPasswordUserEmail = $target->email;
        $this->generatedPasswordTitle = 'Kata Sandi Berhasil Direset';
        $this->showPasswordResultModal = true;

        session()->flash('status', "Kata sandi {$target->name} berhasil direset.");
    }

    public function openToggleActiveModal(int $userId): void
    {
        Gate::authorize('admin');

        $user = User::findOrFail($userId);
        $this->toggleTargetId = $user->id;
        $this->toggleTargetName = $user->name;
        $this->toggleTargetAktif = (bool) $user->aktif;
        $this->showToggleActiveModal = true;
    }

    public function confirmToggleActive(): void
    {
        Gate::authorize('admin');

        if (! $this->toggleTargetId) {
            return;
        }

        $target = User::findOrFail($this->toggleTargetId);

        if ($target->aktif) {
            if ($target->id === Auth::id()) {
                $this->showToggleActiveModal = false;
                $this->reset(['toggleTargetId', 'toggleTargetName', 'toggleTargetAktif']);
                session()->flash('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');

                return;
            }

            if ($target->isAdmin()) {
                $hasOtherActiveAdmin = User::where('role', 'admin')
                    ->where('aktif', true)
                    ->where('id', '!=', $target->id)
                    ->exists();

                if (! $hasOtherActiveAdmin) {
                    $this->showToggleActiveModal = false;
                    $this->reset(['toggleTargetId', 'toggleTargetName', 'toggleTargetAktif']);
                    session()->flash('error', 'Tidak dapat menonaktifkan satu-satunya admin aktif yang tersisa.');

                    return;
                }
            }
        }

        $newStatus = ! $target->aktif;
        $target->forceFill(['aktif' => $newStatus])->save();

        $this->showToggleActiveModal = false;
        $this->reset(['toggleTargetId', 'toggleTargetName', 'toggleTargetAktif']);

        session()->flash(
            'status',
            $newStatus
                ? "Akun {$target->name} berhasil diaktifkan kembali."
                : "Akun {$target->name} berhasil dinonaktifkan."
        );
    }

    public function openDeleteModal(int $userId): void
    {
        Gate::authorize('admin');

        $user = User::findOrFail($userId);
        $this->deleteTargetId = $user->id;
        $this->deleteTargetName = $user->name;
        $this->deleteTargetEmail = $user->email;
        $this->showDeleteModal = true;
    }

    public function confirmDeleteUser(): void
    {
        Gate::authorize('admin');

        if (! $this->deleteTargetId) {
            return;
        }

        $target = User::findOrFail($this->deleteTargetId);

        if ($target->id === Auth::id()) {
            $this->showDeleteModal = false;
            $this->reset(['deleteTargetId', 'deleteTargetName', 'deleteTargetEmail']);
            session()->flash('error', 'Anda tidak dapat menghapus akun Anda sendiri.');

            return;
        }

        if ($target->aktif) {
            $this->showDeleteModal = false;
            $this->reset(['deleteTargetId', 'deleteTargetName', 'deleteTargetEmail']);
            session()->flash('error', 'Nonaktifkan akun terlebih dahulu sebelum menghapus.');

            return;
        }

        $hasSops = Sop::withoutGlobalScopes()->withTrashed()->where('user_id', $target->id)->exists();
        $hasRevisions = SopRevision::withoutGlobalScopes()->where('user_id', $target->id)->exists();

        if ($hasSops || $hasRevisions) {
            $this->showDeleteModal = false;
            $this->reset(['deleteTargetId', 'deleteTargetName', 'deleteTargetEmail']);
            session()->flash(
                'error',
                'Akun ini sudah memiliki dokumen atau riwayat SOP sehingga tidak dapat dihapus permanen. Biarkan dalam status Nonaktif agar arsip SOP tetap terjaga.'
            );

            return;
        }

        $deletedName = $target->name;
        $target->teams()->detach();
        $target->delete();

        $this->showDeleteModal = false;
        $this->reset(['deleteTargetId', 'deleteTargetName', 'deleteTargetEmail']);

        session()->flash('status', "Akun {$deletedName} berhasil dihapus permanen.");
    }

    public function closePasswordResultModal(): void
    {
        Gate::authorize('admin');
        $this->showPasswordResultModal = false;
        $this->reset([
            'generatedPassword',
            'generatedPasswordUserName',
            'generatedPasswordUserEmail',
            'generatedPasswordTitle',
        ]);
    }

    public function render()
    {
        Gate::authorize('admin');

        $query = User::query()
            ->with(['team:id,nama', 'teams:id,nama'])
            ->withCount([
                'sops' => fn ($q) => $q->withoutGlobalScopes()->withTrashed(),
                'sopRevisions' => fn ($q) => $q->withoutGlobalScopes(),
            ])
            ->when($this->search !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($this->filterRole !== '', function ($q) {
                if ($this->filterRole === 'tim') {
                    $q->whereIn('role', ['tim', 'pegawai']);
                } else {
                    $q->where('role', $this->filterRole);
                }
            })
            ->when($this->filterTeam !== '', function ($q) {
                $tid = (int) $this->filterTeam;
                $q->where(function ($sub) use ($tid) {
                    $sub->where('team_id', $tid)
                        ->orWhereHas('teams', fn ($tq) => $tq->where('teams.id', $tid));
                });
            })
            ->when($this->filterStatus !== '', function ($q) {
                if ($this->filterStatus === 'aktif') {
                    $q->where('aktif', true);
                } elseif ($this->filterStatus === 'nonaktif') {
                    $q->where('aktif', false);
                }
            })
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 WHEN role = 'pimpinan' THEN 1 ELSE 2 END")
            ->orderBy('name');

        return view('livewire.admin.users', [
            'users' => $query->paginate(15),
            'teams' => Team::active()->ordered()->get(['id', 'nama']),
            'activeAdminCount' => User::where('role', 'admin')->where('aktif', true)->count(),
        ]);
    }
}
