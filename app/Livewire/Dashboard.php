<?php

namespace App\Livewire;

use App\Models\Scopes\SopTeamScope;
use App\Models\Sop;
use App\Models\SopRevision;
use App\Models\Team;
use App\Models\User;
use App\Services\SopRekapService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    #[Url(as: 'rentang')]
    public string $rentang = '5'; // '5' | 'semua'

    public function render()
    {
        /** @var User|null $user */
        $user = Auth::user();
        $isTimView = $user instanceof User && $user->isTim();

        // ── 0. Rekap SOP per Tahun ───────────────────────────────────────
        $rekapJumlahTahun = ($this->rentang === 'semua') ? 0 : 5;
        $rekapPerTahun = SopRekapService::perTahun($rekapJumlahTahun, $user);

        // ── 1. Query Agregat Tunggal untuk Statistik SOP (ownTeam) ───────
        $counts = Sop::withoutGlobalScope(SopTeamScope::class)
            ->ownTeam($user)
            ->select('kategori', 'status', 'team_id', DB::raw('count(*) as count'))
            ->groupBy('kategori', 'status', 'team_id')
            ->get();

        $totalSop = (int) $counts->sum('count');
        $totalFinal = (int) $counts->where('status', 'final')->sum('count');
        $totalDraft = (int) $counts->where('status', 'draft')->sum('count');
        $totalInovasi = (int) $counts->where('kategori', 'inovasi')->sum('count');
        $inovasiFinal = (int) $counts->where('kategori', 'inovasi')->where('status', 'final')->sum('count');
        $inovasiDraft = (int) $counts->where('kategori', 'inovasi')->where('status', 'draft')->sum('count');

        $totalReguler = (int) $counts->where('kategori', 'reguler')->sum('count');
        $regulerFinal = (int) $counts->where('kategori', 'reguler')->where('status', 'final')->sum('count');
        $regulerDraft = (int) $counts->where('kategori', 'reguler')->where('status', 'draft')->sum('count');

        $regulerPercent = $totalReguler > 0 ? (int) round(($regulerFinal / $totalReguler) * 100) : 0;
        $inovasiPercent = $totalInovasi > 0 ? (int) round(($inovasiFinal / $totalInovasi) * 100) : 0;

        // ── 2. Tim Aktif Beserta Rekap SOP ──────────────────────────────
        $activeTeams = $isTimView
            ? (! empty($user->teamIds()) ? Team::whereIn('id', $user->teamIds())->ordered()->get() : collect())
            : Team::active()->ordered()->get();
        $activeTeamsCount = $activeTeams->count();

        $teamsWithCounts = $activeTeams->map(function ($team) use ($counts) {
            $teamCounts = $counts->where('kategori', 'reguler')->where('team_id', $team->id);
            $total = (int) $teamCounts->sum('count');
            $final = (int) $teamCounts->where('status', 'final')->sum('count');
            $draft = (int) $teamCounts->where('status', 'draft')->sum('count');
            $percent = $total > 0 ? (int) round(($final / $total) * 100) : 0;

            return [
                'id' => $team->id,
                'nama' => $team->nama,
                'jenis' => $team->jenis,
                'total' => $total,
                'final' => $final,
                'draft' => $draft,
                'percent' => $percent,
            ];
        });

        // Rekap SOP reguler tanpa tim (hanya untuk admin/pimpinan)
        if ($isTimView) {
            $unassignedTotal = 0;
            $unassignedFinal = 0;
            $unassignedDraft = 0;
            $unassignedPercent = 0;
        } else {
            $unassignedCounts = $counts->where('kategori', 'reguler')->whereNull('team_id');
            $unassignedTotal = (int) $unassignedCounts->sum('count');
            $unassignedFinal = (int) $unassignedCounts->where('status', 'final')->sum('count');
            $unassignedDraft = (int) $unassignedCounts->where('status', 'draft')->sum('count');
            $unassignedPercent = $unassignedTotal > 0 ? (int) round(($unassignedFinal / $unassignedTotal) * 100) : 0;
        }

        // ── 3. Panel "Perlu Dilanjutkan" (draft seluruh tim, max 3) ──────
        if ($user instanceof User && $user->isPimpinan()) {
            $myDraftsTotalCount = 0;
            $myDrafts = collect();
        } else {
            $myDraftsQuery = Sop::withoutGlobalScope(SopTeamScope::class)
                ->ownTeam($user)
                ->with(['team', 'user'])
                ->where('status', 'draft')
                ->latest('updated_at')
                ->latest('id');

            if (! $isTimView) {
                $myDraftsQuery->where('user_id', $user?->getAuthIdentifier());
            }

            $myDraftsTotalCount = (clone $myDraftsQuery)->count();
            $myDrafts = $myDraftsQuery->take(3)->get();
        }

        // ── 4. Panel "Aktivitas Terbaru" (5 revisi terakhir, ownTeam) ────
        $recentActivity = SopRevision::withoutGlobalScopes()
            ->ownTeam($user)
            ->with(['user', 'sop.team'])
            ->whereHas('sop', fn ($q) => $q->withoutGlobalScope(SopTeamScope::class))
            ->latest('id')
            ->take(5)
            ->get();

        // Sapaan Waktu Asia/Jakarta & Nama Depan Pegawai
        $hour = (int) Carbon::now('Asia/Jakarta')->format('H');
        $sapaanWaktu = match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat pagi',
            $hour >= 11 && $hour < 15 => 'Selamat siang',
            $hour >= 15 && $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        $fullName = $user?->name ?? 'Pengguna';
        $firstName = explode(' ', trim($fullName))[0] ?: $fullName;
        $canViewOtherTeams = $isTimView && $user->hasAssignedTeam() && (bool) config('sopacak.tim_lihat_final_tim_lain', true);

        // Tanggal Bahasa Indonesia
        $tanggalLengkap = Carbon::now('Asia/Jakarta')->locale('id')->isoFormat('dddd, D MMMM Y');

        return view('livewire.dashboard', [
            'isTimView' => $isTimView,
            'canViewOtherTeams' => $canViewOtherTeams,
            'rekapPerTahun' => $rekapPerTahun,
            'rentang' => $this->rentang,
            'totalSop' => $totalSop,
            'totalFinal' => $totalFinal,
            'totalDraft' => $totalDraft,
            'totalInovasi' => $totalInovasi,
            'inovasiFinal' => $inovasiFinal,
            'inovasiDraft' => $inovasiDraft,
            'inovasiPercent' => $inovasiPercent,
            'totalReguler' => $totalReguler,
            'regulerFinal' => $regulerFinal,
            'regulerDraft' => $regulerDraft,
            'regulerPercent' => $regulerPercent,
            'activeTeamsCount' => $activeTeamsCount,
            'teamsWithCounts' => $teamsWithCounts,
            'unassignedTotal' => $unassignedTotal,
            'unassignedFinal' => $unassignedFinal,
            'unassignedDraft' => $unassignedDraft,
            'unassignedPercent' => $unassignedPercent,
            'myDrafts' => $myDrafts,
            'myDraftsTotalCount' => $myDraftsTotalCount,
            'recentActivity' => $recentActivity,
            'tanggalLengkap' => $tanggalLengkap,
            'sapaanWaktu' => $sapaanWaktu,
            'firstName' => $firstName,
        ]);
    }
}
