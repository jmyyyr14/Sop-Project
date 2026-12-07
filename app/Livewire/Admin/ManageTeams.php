<?php

namespace App\Livewire\Admin;

use App\Models\Team;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Kelola Tim')]
class ManageTeams extends Component
{
    // Form Tambah Tim
    public bool $showCreateModal = false;

    public string $nama = '';

    public ?string $kode = '';

    public string $jenis = 'teknis'; // teknis | non_teknis

    // Form Edit Tim
    public bool $showEditModal = false;

    public ?int $editingId = null;

    public string $editingNama = '';

    public ?string $editingKode = '';

    public ?string $originalEditingKode = null;

    public int $editingFinalSopsCount = 0;

    public string $editingJenis = 'teknis';

    public bool $editingAktif = true;

    // Modal Konfirmasi Hapus
    public bool $showDeleteModal = false;

    public ?int $deletingId = null;

    public string $deletingName = '';

    public string $filterJenis = 'semua';

    public function mount(): void
    {
        $this->authorize('viewAny', Team::class);
    }

    public function openCreateModal(): void
    {
        $this->reset(['nama', 'kode', 'jenis']);
        $this->jenis = 'teknis';
        $this->resetErrorBag();
        $this->showCreateModal = true;
    }

    public function createTeam(): void
    {
        $this->kode = trim((string) $this->kode);
        if ($this->kode === '') {
            $this->kode = null;
        }

        $this->validate([
            'nama' => 'required|string|max:255|unique:teams,nama',
            'kode' => ['nullable', 'string', 'min:1', 'max:10', 'regex:/^[A-Za-z0-9]+$/'],
            'jenis' => 'required|in:teknis,non_teknis',
        ], [
            'nama.required' => 'Nama tim wajib diisi.',
            'nama.unique' => 'Nama tim sudah terdaftar.',
            'kode.max' => 'Kode tim maksimal 10 karakter.',
            'kode.regex' => 'Kode tim hanya boleh berisi huruf atau angka (1-10 karakter).',
            'jenis.required' => 'Jenis tim wajib dipilih.',
            'jenis.in' => 'Jenis tim tidak valid.',
        ]);

        $maxUrutan = Team::max('urutan') ?? 0;

        Team::create([
            'nama' => trim($this->nama),
            'kode' => $this->kode,
            'jenis' => $this->jenis,
            'urutan' => $maxUrutan + 1,
            'aktif' => true,
        ]);

        $this->showCreateModal = false;
        $this->reset(['nama', 'kode', 'jenis']);

        session()->flash('status', 'Tim baru berhasil ditambahkan.');
    }

    public function openEditModal(int $id): void
    {
        $team = Team::withCount(['sops as final_sops_count' => fn ($q) => $q->where('status', 'final')])->findOrFail($id);
        $this->editingId = $team->id;
        $this->editingNama = $team->nama;
        $this->editingKode = (string) ($team->kode ?? '');
        $this->originalEditingKode = $team->kode;
        $this->editingFinalSopsCount = (int) ($team->final_sops_count ?? 0);
        $this->editingJenis = $team->jenis;
        $this->editingAktif = (bool) $team->aktif;

        $this->resetErrorBag();
        $this->showEditModal = true;
    }

    public function updateTeam(): void
    {
        if (! $this->editingId) {
            return;
        }

        $this->editingKode = trim((string) $this->editingKode);
        if ($this->editingKode === '') {
            $this->editingKode = null;
        }

        $this->validate([
            'editingNama' => 'required|string|max:255|unique:teams,nama,'.$this->editingId,
            'editingKode' => ['nullable', 'string', 'min:1', 'max:10', 'regex:/^[A-Za-z0-9]+$/'],
            'editingJenis' => 'required|in:teknis,non_teknis',
            'editingAktif' => 'boolean',
        ], [
            'editingNama.required' => 'Nama tim wajib diisi.',
            'editingNama.unique' => 'Nama tim sudah terdaftar.',
            'editingKode.max' => 'Kode tim maksimal 10 karakter.',
            'editingKode.regex' => 'Kode tim hanya boleh berisi huruf atau angka (1-10 karakter).',
            'editingJenis.required' => 'Jenis tim wajib dipilih.',
            'editingJenis.in' => 'Jenis tim tidak valid.',
        ]);

        $team = Team::findOrFail($this->editingId);
        $team->update([
            'nama' => trim($this->editingNama),
            'kode' => $this->editingKode,
            'jenis' => $this->editingJenis,
            'aktif' => $this->editingAktif,
        ]);

        $this->showEditModal = false;
        $this->reset(['editingId', 'editingNama', 'editingKode', 'originalEditingKode', 'editingFinalSopsCount', 'editingJenis', 'editingAktif']);

        session()->flash('status', 'Data tim berhasil diperbarui.');
    }

    public function toggleAktif(int $id): void
    {
        $team = Team::findOrFail($id);
        $team->update([
            'aktif' => ! $team->aktif,
        ]);

        $statusStr = $team->aktif ? 'diaktifkan' : 'dinonaktifkan';
        session()->flash('status', "Tim '{$team->nama}' berhasil {$statusStr}.");
    }

    public function moveUp(int $id): void
    {
        $team = Team::findOrFail($id);
        $previousTeam = Team::where('urutan', '<', $team->urutan)
            ->orderBy('urutan', 'desc')
            ->first();

        if ($previousTeam) {
            DB::transaction(function () use ($team, $previousTeam) {
                $tempUrutan = $team->urutan;
                $team->update(['urutan' => $previousTeam->urutan]);
                $previousTeam->update(['urutan' => $tempUrutan]);
            });
        }
    }

    public function moveDown(int $id): void
    {
        $team = Team::findOrFail($id);
        $nextTeam = Team::where('urutan', '>', $team->urutan)
            ->orderBy('urutan', 'asc')
            ->first();

        if ($nextTeam) {
            DB::transaction(function () use ($team, $nextTeam) {
                $tempUrutan = $team->urutan;
                $team->update(['urutan' => $nextTeam->urutan]);
                $nextTeam->update(['urutan' => $tempUrutan]);
            });
        }
    }

    public function openDeleteModal(int $id): void
    {
        $team = Team::withCount('sops')->findOrFail($id);

        if ($team->sops_count > 0) {
            session()->flash('error', "Tim '{$team->nama}' memiliki {$team->sops_count} dokumen SOP terkait dan tidak dapat dihapus. Anda hanya dapat menonaktifkannya.");

            return;
        }

        $this->deletingId = $team->id;
        $this->deletingName = $team->nama;
        $this->showDeleteModal = true;
    }

    public function confirmDelete(): void
    {
        if (! $this->deletingId) {
            return;
        }

        $team = Team::withCount('sops')->findOrFail($this->deletingId);

        if ($team->sops_count > 0) {
            $this->showDeleteModal = false;
            session()->flash('error', "Tim '{$team->nama}' memiliki SOP terkait dan tidak dapat dihapus.");

            return;
        }

        $nama = $team->nama;
        $team->delete();

        $this->showDeleteModal = false;
        $this->deletingId = null;
        $this->deletingName = '';

        session()->flash('status', "Tim '{$nama}' berhasil dihapus.");
    }

    public function render()
    {
        $teams = Team::withCount('sops')
            ->when($this->filterJenis !== 'semua', fn ($query) => $query->where('jenis', $this->filterJenis))
            ->ordered()
            ->get();

        return view('livewire.admin.teams', [
            'teams' => $teams,
        ]);
    }
}
