<?php

namespace App\Livewire\Sop;

use App\Models\Scopes\SopTeamScope;
use App\Models\Sop;
use App\Models\Team;
use App\Models\User;
use App\Services\SopRekapService;
use App\Services\SopRevisionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Daftar SOP')]
class SopIndex extends Component
{
    use AuthorizesRequests, WithPagination;

    // ── Parameter URL ──────────────────────────────────────────────────
    #[Url(as: 'kategori', except: 'reguler')]
    public string $kategori = 'reguler'; // 'reguler' | 'inovasi'

    #[Url(as: 'pandangan', except: 'saya')]
    public string $pandangan = 'saya'; // 'saya' | 'lain'

    #[Url(as: 'tim', except: '')]
    public ?string $tim = ''; // '' = Semua Tim, 'none' = Belum ada tim, or numeric team ID

    #[Url(as: 'search', except: '')]
    public string $search = '';

    #[Url(as: 'status', except: '')]
    public string $filterStatus = ''; // '' | 'draft' | 'final'

    #[Url(as: 'milik', except: '')]
    public string $milik = ''; // '' | 'saya'

    #[Url(as: 'tahun', except: '')]
    public string $tahun = ''; // '' | year string e.g. '2026'

    #[Url(as: 'sort', except: 'latest')]
    public string $sortBy = 'latest'; // 'latest' | 'oldest' | 'name_asc' | 'name_desc'

    // Delete modal state
    public bool $showDeleteModal = false;

    public ?int $deletingSopId = null;

    public string $deletingSopName = '';

    public function updatedKategori(): void
    {
        $this->tim = '';
        $this->resetPage();
    }

    public function updatedPandangan(): void
    {
        $this->tim = '';
        $this->resetPage();
    }

    public function updatedTim(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatedMilik(): void
    {
        $this->resetPage();
    }

    public function updatedSortBy(): void
    {
        $this->resetPage();
    }

    public function updatedTahun(): void
    {
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        $this->search = '';
        $this->filterStatus = '';
        $this->milik = '';
        $this->sortBy = 'latest';
        $this->tahun = '';
        $this->resetPage();
    }

    public function resetSearch(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    public function resetStatus(): void
    {
        $this->filterStatus = '';
        $this->resetPage();
    }

    public function resetTahun(): void
    {
        $this->tahun = '';
        $this->resetPage();
    }

    public function resetSort(): void
    {
        $this->sortBy = 'latest';
        $this->resetPage();
    }

    public function duplicate(int $sopId)
    {
        $sop = Sop::findOrFail($sopId);
        $this->authorize('duplicate', $sop);
        $newSop = SopRevisionService::duplicate($sop, Auth::user());

        session()->flash('success', "SOP '{$sop->nama_sop}' berhasil diduplikasi.");

        return $this->redirect(route('sop.edit', $newSop), navigate: true);
    }

    public function openDeleteModal(int $sopId)
    {
        $sop = Sop::findOrFail($sopId);
        $this->authorize('delete', $sop);

        $this->deletingSopId = $sopId;
        $this->deletingSopName = $sop->nama_sop ?: 'SOP';
        $this->showDeleteModal = true;
    }

    public function confirmDelete()
    {
        if (! $this->deletingSopId) {
            return;
        }

        $sop = Sop::findOrFail($this->deletingSopId);
        $this->authorize('delete', $sop);

        $nama = $sop->nama_sop;
        $sop->delete();

        $this->showDeleteModal = false;
        $this->deletingSopId = null;
        $this->deletingSopName = '';

        session()->flash('success', "SOP '{$nama}' berhasil dihapus.");
    }

    public function render()
    {
        /** @var User|null $user */
        $user = Auth::user();
        $isTimUser = $user instanceof User && $user->isTim();
        $allowFinalOther = (bool) config('sopacak.tim_lihat_final_tim_lain', true);
        $canSwitchPandangan = $isTimUser && $user->hasAssignedTeam() && $allowFinalOther;

        if (! $canSwitchPandangan || $this->pandangan !== 'lain') {
            $this->pandangan = 'saya';
        }

        $isTimOwnView = $isTimUser && $this->pandangan === 'saya';
        $isTimOtherView = $canSwitchPandangan && $this->pandangan === 'lain';
        $userTeamIds = $isTimUser ? $user->teamIds() : [];
        $hasMultipleOwnTeams = count($userTeamIds) > 1;

        // Pada pandangan "Tim Saya": jika 1 tim paksa ?tim ke timnya, jika 2+ tim izinkan '' (semua tim miliknya) atau salah satu tim miliknya
        if ($isTimOwnView) {
            if (count($userTeamIds) === 1) {
                $this->tim = (string) $userTeamIds[0];
            } elseif (empty($userTeamIds)) {
                $this->tim = '';
            } elseif ($this->tim !== '' && ! in_array((int) $this->tim, $userTeamIds, true)) {
                $this->tim = '';
            }
        } elseif ($isTimOtherView && ($this->tim === 'none' || ($this->tim !== '' && in_array((int) $this->tim, $userTeamIds, true)))) {
            $this->tim = '';
        }

        $makeBaseQuery = function () use ($user, $isTimOwnView, $isTimOtherView, $userTeamIds) {
            if ($isTimOwnView) {
                return Sop::withoutGlobalScope(SopTeamScope::class)->ownTeam($user);
            }

            if ($isTimOtherView) {
                return Sop::withoutGlobalScope(SopTeamScope::class)
                    ->where('status', 'final')
                    ->where(function ($q) use ($userTeamIds) {
                        $q->whereNull('owner_team_id')
                            ->orWhereNotIn('owner_team_id', $userTeamIds);
                    });
            }

            return Sop::query();
        };

        $ownTeamTotalCount = 0;
        $otherTeamsFinalCount = 0;

        if ($canSwitchPandangan) {
            $ownTeamTotalCount = Sop::withoutGlobalScope(SopTeamScope::class)
                ->ownTeam($user)
                ->count();

            $otherTeamsFinalCount = Sop::withoutGlobalScope(SopTeamScope::class)
                ->where('status', 'final')
                ->where(function ($q) use ($userTeamIds) {
                    $q->whereNull('owner_team_id')
                        ->orWhereNotIn('owner_team_id', $userTeamIds);
                })
                ->count();
        }

        // ── 1. Total Counts per Kategori ─────────────────────────────────
        $totalRegulerCount = $makeBaseQuery()->where('kategori', 'reguler')->count();
        $totalInovasiCount = $makeBaseQuery()->where('kategori', 'inovasi')->count();

        // ── 2. Data Tim & Hitungan SOP Reguler ──────────────────────────
        if ($isTimOwnView) {
            $activeTeams = ! empty($userTeamIds) ? Team::whereIn('id', $userTeamIds)->ordered()->get() : collect();
        } elseif ($isTimOtherView) {
            $activeTeams = Team::active()->ordered()->whereNotIn('id', $userTeamIds)->get();
        } else {
            $activeTeams = Team::active()->ordered()->get();
        }

        $teamSopCounts = $makeBaseQuery()
            ->where('kategori', 'reguler')
            ->whereNotNull('team_id')
            ->select('team_id', DB::raw('count(*) as count'))
            ->groupBy('team_id')
            ->pluck('count', 'team_id');

        $unassignedRegulerCount = ($isTimOwnView || $isTimOtherView)
            ? 0
            : $makeBaseQuery()
                ->where('kategori', 'reguler')
                ->whereNull('team_id')
                ->count();

        // ── 3. Query SOP Berdasarkan Tab Kategori & Filter ──────────────
        if ($this->kategori === 'inovasi') {
            $query = $makeBaseQuery()
                ->with(['user', 'ownerTeam'])
                ->where('kategori', 'inovasi')
                ->when($this->search, function ($q) {
                    $q->where(function ($sub) {
                        $sub->where('nama_sop', 'like', "%{$this->search}%")
                            ->orWhere('nomor_sop', 'like', "%{$this->search}%")
                            ->orWhere('bagian_tim_kerja', 'like', "%{$this->search}%");
                    });
                })
                ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
                ->when($this->milik === 'saya', fn ($q) => $q->where('user_id', Auth::id()))
                ->when($this->tahun !== '', fn ($q) => $q->tahun((int) $this->tahun));

            $this->applySorting($query);
            $sops = $query->paginate(15);
            $selectedTeam = null;
        } else {
            $query = $makeBaseQuery()
                ->with(['user', 'team'])
                ->where('kategori', 'reguler')
                ->when($this->search, function ($q) {
                    $q->where(function ($sub) {
                        $sub->where('nama_sop', 'like', "%{$this->search}%")
                            ->orWhere('nomor_sop', 'like', "%{$this->search}%")
                            ->orWhere('bagian_tim_kerja', 'like', "%{$this->search}%");
                    });
                })
                ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
                ->when($this->milik === 'saya', fn ($q) => $q->where('user_id', Auth::id()))
                ->when($this->tahun !== '', fn ($q) => $q->tahun((int) $this->tahun));

            if ($this->tim === 'none' && ! $isTimOwnView && ! $isTimOtherView) {
                $query->whereNull('team_id');
                $selectedTeam = (object) [
                    'id' => 'none',
                    'nama' => 'Belum Ada Tim',
                    'jenis' => 'non_teknis',
                ];
            } elseif ($this->tim && $this->tim !== '') {
                $teamIdInt = (int) $this->tim;
                $query->where('team_id', $teamIdInt);
                $selectedTeam = Team::find($teamIdInt);
            } else {
                $selectedTeam = null; // Semua Tim / Semua Tim Lain
            }

            $this->applySorting($query);
            $sops = $query->paginate(15);
        }

        return view('livewire.sop.index', [
            'totalRegulerCount' => $totalRegulerCount,
            'totalInovasiCount' => $totalInovasiCount,
            'activeTeams' => $activeTeams,
            'teamSopCounts' => $teamSopCounts,
            'unassignedRegulerCount' => $unassignedRegulerCount,
            'selectedTeam' => $selectedTeam,
            'sops' => $sops,
            'availableYears' => SopRekapService::daftarTahunTersedia($user),
            'isTimRestrictedView' => $isTimOwnView && ! $hasMultipleOwnTeams,
            'isTimOtherView' => $isTimOtherView,
            'canSwitchPandangan' => $canSwitchPandangan,
            'ownTeamTotalCount' => $ownTeamTotalCount,
            'otherTeamsFinalCount' => $otherTeamsFinalCount,
        ]);
    }

    protected function applySorting($query): void
    {
        switch ($this->sortBy) {
            case 'oldest':
                $query->oldest('id');
                break;
            case 'name_asc':
                $query->orderBy('nama_sop', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('nama_sop', 'desc');
                break;
            case 'latest':
            default:
                $query->latest('id');
                break;
        }
    }
}
