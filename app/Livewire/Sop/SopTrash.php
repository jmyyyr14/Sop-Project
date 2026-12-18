<?php

namespace App\Livewire\Sop;

use App\Models\Sop;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Kotak Sampah SOP')]
class SopTrash extends Component
{
    use AuthorizesRequests, WithPagination;

    private function isAdminUser(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->isAdmin();
    }

    public function mount()
    {
        $this->authorize('viewTrash', Sop::class);
    }

    public ?int $permanentlyDeletingSopId = null;

    public bool $confirmDeleteAll = false;

    public function openDeleteAllConfirmation(): void
    {
        if (! $this->isAdminUser()) {
            abort(403);
        }
        $this->confirmDeleteAll = true;
    }

    public function deleteAllPermanently(): void
    {
        if (! $this->isAdminUser()) {
            abort(403);
        }

        $trashedSops = Sop::onlyTrashed()->get();
        $count = $trashedSops->count();

        foreach ($trashedSops as $sop) {
            $sop->forceDelete();
        }

        $this->confirmDeleteAll = false;
        session()->flash('success', "{$count} SOP dihapus permanen dari kotak sampah.");
    }

    public function restore(int $sopId): void
    {
        $user = Auth::user();
        $query = Sop::withoutGlobalScopes()->onlyTrashed();
        if ($user instanceof User && $user->isTim()) {
            if (! $user->hasAssignedTeam()) {
                abort(404);
            }
            $query->whereIn('owner_team_id', $user->teamIds());
        } elseif ($user instanceof User && $user->isPimpinan()) {
            $query->where('user_id', $user->id);
        }

        $sop = $query->findOrFail($sopId);
        $this->authorize('restore', $sop);
        $sop->restore();

        session()->flash('success', "SOP '{$sop->nama_sop}' berhasil dipulihkan.");
    }

    public function confirmPermanentDelete(int $sopId): void
    {
        if (! $this->isAdminUser()) {
            abort(403);
        }

        Sop::withoutGlobalScopes()->onlyTrashed()->findOrFail($sopId);
        $this->permanentlyDeletingSopId = $sopId;
    }

    public function permanentlyDelete(): void
    {
        if (! $this->isAdminUser()) {
            abort(403);
        }

        if ($this->permanentlyDeletingSopId === null) {
            return;
        }

        $sop = Sop::withoutGlobalScopes()->onlyTrashed()->findOrFail($this->permanentlyDeletingSopId);
        $sopName = $sop->nama_sop;
        $sop->forceDelete();

        $this->permanentlyDeletingSopId = null;
        session()->flash('success', "SOP '{$sopName}' dihapus permanen.");
    }

    public function render()
    {
        $user = Auth::user();
        $query = Sop::withoutGlobalScopes()->onlyTrashed()->with('user');

        if ($user instanceof User && $user->isTim()) {
            if ($user->hasAssignedTeam()) {
                $query->whereIn('owner_team_id', $user->teamIds());
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($user instanceof User && $user->isPimpinan()) {
            $query->where('user_id', $user->id);
        }

        $trashedSops = $query->latest('deleted_at')->paginate(15);

        return view('livewire.sop.trash', [
            'trashedSops' => $trashedSops,
        ]);
    }
}
