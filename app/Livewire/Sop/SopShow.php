<?php

namespace App\Livewire\Sop;

use App\Models\Sop;
use App\Services\SopNumberService;
use App\Services\SopRevisionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Detail SOP')]
class SopShow extends Component
{
    use AuthorizesRequests;

    public Sop $sop;

    public ?int $version = null;

    public bool $isOldVersion = false;

    public ?Sop $displaySop = null;

    // Koreksi nomor SOP Final (khusus Admin)
    public bool $showCorrectNumberModal = false;

    public int|string|null $correctNomorUrut = null;

    public int|string|null $correctNomorTahun = null;

    public function mount(Sop $sop, ?int $version = null)
    {
        $this->authorize($version !== null ? 'viewVersion' : 'view', $sop);
        $this->sop = $sop;
        $this->version = $version;

        if ($this->version !== null && $this->version !== $this->sop->current_version) {
            $revision = $sop->revisions()
                ->where('version', $this->version)
                ->whereIn('action', ['finalized', 'revised', 'restored'])
                ->whereNotNull('snapshot')
                ->latest('id')
                ->first();

            $this->isOldVersion = true;
            if ($revision && ! empty($revision->snapshot)) {
                $this->displaySop = SopRevisionService::hydrateFromSnapshot($revision->snapshot, $sop);
            } else {
                $this->displaySop = null;
            }
        } else {
            $this->isOldVersion = false;
            $this->displaySop = $sop;
        }
    }

    public function openCorrectNumberModal(): void
    {
        Gate::authorize('admin');

        if ($this->isOldVersion || ! $this->sop->isFinal()) {
            return;
        }

        $this->correctNomorUrut = $this->sop->nomor_urut ? (int) $this->sop->nomor_urut : null;
        $this->correctNomorTahun = SopNumberService::resolveYear($this->sop);
        $this->resetErrorBag();
        $this->showCorrectNumberModal = true;
    }

    public function saveCorrectNumber(): void
    {
        Gate::authorize('admin');

        if ($this->isOldVersion || ! $this->sop->isFinal()) {
            return;
        }

        $maxYear = (int) now('Asia/Jakarta')->format('Y') + 1;

        $validated = $this->validate([
            'correctNomorUrut' => ['required', 'integer', 'min:1', 'max:999'],
            'correctNomorTahun' => ['required', 'integer', 'min:2000', "max:{$maxYear}"],
        ], [
            'correctNomorUrut.required' => 'Nomor urut wajib diisi.',
            'correctNomorUrut.integer' => 'Nomor urut harus berupa bilangan bulat.',
            'correctNomorUrut.min' => 'Nomor urut minimal 1.',
            'correctNomorUrut.max' => 'Nomor urut maksimal 999.',
            'correctNomorTahun.required' => 'Tahun nomor SOP wajib diisi.',
            'correctNomorTahun.integer' => 'Tahun nomor SOP harus berupa bilangan bulat.',
            'correctNomorTahun.min' => 'Tahun nomor SOP minimal 2000.',
            'correctNomorTahun.max' => "Tahun nomor SOP maksimal {$maxYear}.",
        ]);

        $tahun = (int) $validated['correctNomorTahun'];
        $urut = (int) $validated['correctNomorUrut'];
        $kode = SopNumberService::resolveCodeForSop($this->sop, false);

        $conflict = SopNumberService::assignManual($this->sop, $urut, $tahun, $kode);

        if ($conflict) {
            $urutStr = str_pad((string) $urut, 2, '0', STR_PAD_LEFT);
            $conflictName = trim((string) ($conflict->nama_sop ?: 'SOP lain'));
            $trashNote = $conflict->trashed() ? ' (di Kotak Sampah)' : '';
            $this->addError(
                'correctNomorUrut',
                "Nomor urut {$urutStr} ({$kode}/{$tahun}) sudah dipakai oleh \"{$conflictName}\"{$trashNote}."
            );

            return;
        }

        $this->sop->refresh();
        $this->displaySop = $this->sop;

        $latestRev = $this->sop->revisions()
            ->where('version', $this->sop->current_version ?: 1)
            ->whereIn('action', ['finalized', 'revised', 'restored'])
            ->latest('id')
            ->first();

        if ($latestRev && is_array($latestRev->snapshot) && isset($latestRev->snapshot['sop']) && is_array($latestRev->snapshot['sop'])) {
            $snapshot = $latestRev->snapshot;
            $snapshot['sop']['nomor_sop'] = $this->sop->nomor_sop;
            $snapshot['sop']['nomor_urut'] = $this->sop->nomor_urut;
            $snapshot['sop']['nomor_tahun'] = $this->sop->nomor_tahun;
            $snapshot['sop']['nomor_kode'] = $this->sop->nomor_kode;
            $latestRev->update(['snapshot' => $snapshot]);
        }

        $this->showCorrectNumberModal = false;
        session()->flash('success', "Nomor SOP berhasil dikoreksi menjadi {$this->sop->nomor_sop}.");
    }

    public function render()
    {
        $correctUsedNumbersInfo = null;
        if ($this->showCorrectNumberModal) {
            $tahun = is_numeric($this->correctNomorTahun)
                ? (int) $this->correctNomorTahun
                : SopNumberService::resolveYear($this->sop);
            $kode = SopNumberService::resolveCodeForSop($this->sop, false);
            $summary = SopNumberService::usedNumbersSummary($tahun, $kode, $this->sop->id);
            $correctUsedNumbersInfo = [
                'tahun' => $tahun,
                'kode' => $kode,
                'used' => $summary['used'],
                'next_auto' => $summary['next_auto'],
            ];
        }

        return view('livewire.sop.show', [
            'sop' => $this->sop,
            'displaySop' => $this->displaySop,
            'isOldVersion' => $this->isOldVersion,
            'version' => $this->version,
            'executors' => $this->displaySop ? $this->displaySop->executors : collect(),
            'activities' => $this->displaySop ? $this->displaySop->activities : collect(),
            'correctUsedNumbersInfo' => $correctUsedNumbersInfo,
        ]);
    }
}
