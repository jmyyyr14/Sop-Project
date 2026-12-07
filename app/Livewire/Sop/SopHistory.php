<?php

namespace App\Livewire\Sop;

use App\Models\Scopes\SopTeamScope;
use App\Models\Sop;
use App\Models\SopRevision;
use App\Models\User;
use App\Services\SopNumberService;
use App\Services\SopRevisionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Riwayat SOP')]
class SopHistory extends Component
{
    use AuthorizesRequests, WithPagination;

    // Saat diakses via /sop/{sop}/history
    public ?Sop $sop = null;

    // Filter untuk riwayat lintas SOP (/riwayat atau /history)
    #[Url(as: 'aksi', except: '')]
    public string $filterAction = '';

    #[Url(as: 'sop', except: '')]
    public string $filterSopId = '';

    #[Url(as: 'cari', except: '')]
    public string $search = '';

    #[Url(as: 'per_halaman', except: 20)]
    public int $perPage = 20;

    #[Url(as: 'dari', except: '')]
    public string $from = '';

    #[Url(as: 'balik', except: '')]
    public string $back = '';

    // State modal pulihkan versi
    public bool $showRestoreModal = false;

    public ?int $selectedRevisionId = null;

    public ?int $selectedVersion = null;

    public string $catatanRestore = '';

    public ?int $activeRevisionId = null;

    public function mount(?Sop $sop = null)
    {
        if ($sop && $sop->exists) {
            $this->authorize('history', $sop);
        }

        $this->sop = $sop;
        $this->from = in_array($this->from, ['riwayat', 'dashboard', 'daftar', 'detail'], true) ? $this->from : '';
        $this->back = $this->isValidInternalBackUrl($this->back) ? $this->back : '';
    }

    private function isValidInternalBackUrl(string $url): bool
    {
        return str_starts_with($url, '/') && ! str_starts_with($url, '//') && ! preg_match('/^[a-z][a-z0-9+.-]*:/i', $url);
    }

    public function updatedFilterAction(): void
    {
        $this->resetPage();
    }

    public function updatedFilterSopId(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['filterAction', 'filterSopId', 'search']);
        $this->resetPage();
    }

    /**
     * Buka modal konfirmasi pemulihan versi
     */
    public function openRestoreModal(int $revisionId, int $version)
    {
        if (! $this->sop) {
            return;
        }

        $this->authorize('restoreVersion', $this->sop);

        if ($this->sop->isRevising()) {
            return;
        }

        $this->selectedRevisionId = $revisionId;
        $this->selectedVersion = $version;
        $this->catatanRestore = "Dipulihkan kembali ke data versi v{$version}";
        $this->showRestoreModal = true;
    }

    /**
     * Konfirmasi pemulihan versi lama menjadi versi baru
     */
    public function confirmRestore()
    {
        if ($this->sop) {
            $this->authorize('restoreVersion', $this->sop);
        }

        $this->validate([
            'catatanRestore' => 'required|string|min:5',
        ], [
            'catatanRestore.required' => 'Catatan pemulihan wajib diisi.',
            'catatanRestore.min' => 'Catatan pemulihan minimal 5 karakter.',
        ]);

        if (! $this->sop || ! $this->selectedRevisionId) {
            return;
        }

        if ($this->sop->isRevising()) {
            $this->addError('catatanRestore', 'Tidak dapat memulihkan saat SOP sedang dalam mode revisi.');

            return;
        }

        $revision = SopRevision::where('sop_id', $this->sop->id)
            ->where('id', $this->selectedRevisionId)
            ->firstOrFail();

        // 1. Pulihkan data SOP dari snapshot
        SopRevisionService::restoreToSop($this->sop, $revision->snapshot);

        // 2. Naikkan versi, status = final
        $nextVersion = ($this->sop->current_version ?: 1) + 1;
        $this->sop->update([
            'status' => 'final',
            'current_version' => $nextVersion,
            'revising_from_version' => null,
        ]);

        SopNumberService::refreshNomorSop($this->sop->refresh(), $nextVersion);

        // 3. Catat riwayat action restored
        SopRevisionService::record($this->sop->refresh(), 'restored', $this->catatanRestore, Auth::user());

        $this->showRestoreModal = false;
        session()->flash('success', "SOP berhasil dipulihkan dari v{$this->selectedVersion} menjadi versi aktif v{$nextVersion}.");

        return $this->redirect(route('sop.show', $this->sop), navigate: true);
    }

    public function render()
    {
        if ($this->sop) {
            // Riwayat SOP spesifik (terbaru di atas)
            $revisions = $this->sop->revisions()
                ->with('user')
                ->latest('id')
                ->get();

            // Hanya satu baris versi aktif: versi = current_version, action in (finalized, revised, restored), snapshot valid
            $activeRevision = $this->sop->revisions()
                ->where('version', $this->sop->current_version)
                ->whereIn('action', ['finalized', 'revised', 'restored'])
                ->whereNotNull('snapshot')
                ->latest('id')
                ->first();

            $this->activeRevisionId = $activeRevision?->id;

            return view('livewire.sop.history', [
                'sop' => $this->sop,
                'revisions' => $revisions,
                'activeRevisionId' => $this->activeRevisionId,
                'allSops' => null,
            ]);
        }

        // Riwayat lintas SOP (untuk pegawai hanya ownTeam)
        $user = Auth::user();
        $allSops = Sop::withoutGlobalScope(SopTeamScope::class)
            ->ownTeam($user)
            ->select('id', 'nama_sop', 'nomor_sop')
            ->orderBy('nama_sop')
            ->get();

        $revisions = SopRevision::withoutGlobalScopes()
            ->ownTeam($user)
            ->with(['user:id,name', 'sop' => fn($q) => $q->withoutGlobalScope(SopTeamScope::class)->select('id', 'nama_sop', 'nomor_sop')])
            ->when($this->filterAction, fn($q) => $q->where('action', $this->filterAction))
            ->when($this->filterSopId, fn($q) => $q->where('sop_id', $this->filterSopId))
            ->when($this->search, fn($q) => $q->whereHas('sop', fn($sop) => $sop->withoutGlobalScope(SopTeamScope::class)->where('nama_sop', 'like', "%{$this->search}%")->orWhere('nomor_sop', 'like', "%{$this->search}%")))
            ->latest('created_at')
            ->paginate($this->perPage);

        return view('livewire.sop.history', [
            'sop' => null,
            'revisions' => $revisions,
            'allSops' => $allSops,
        ]);
    }
}
