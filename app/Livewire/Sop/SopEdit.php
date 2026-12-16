<?php

namespace App\Livewire\Sop;

use App\Models\Sop;
use App\Services\SopNumberService;
use App\Services\SopRevisionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Edit SOP')]
class SopEdit extends Component
{
    use AuthorizesRequests;

    public Sop $sop;

    public int $loadedLockVersion = 1;

    public bool $showLockConflictModal = false;

    public string $lockConflictEditorName = '';

    public function mount(Sop $sop): void
    {
        $this->authorize('update', $sop);
        $this->sop = $sop;
        $this->loadedLockVersion = (int) ($sop->lock_version ?: 1);
    }

    public function startRevision()
    {
        $this->authorize('startRevision', $this->sop);

        if ($this->sop->isFinal()) {
            $expectedVersion = $this->loadedLockVersion;
            $nextVersion = $expectedVersion + 1;

            $committed = DB::transaction(function () use ($expectedVersion, $nextVersion): bool {
                $affected = DB::table('sops')
                    ->where('id', $this->sop->id)
                    ->where('lock_version', $expectedVersion)
                    ->update([
                        'lock_version' => $nextVersion,
                        'editing_by' => Auth::id(),
                        'editing_session_id' => session()->getId() ?: null,
                        'editing_at' => now(),
                        'updated_at' => now(),
                    ]);

                if ($affected === 0) {
                    return false;
                }

                // 1. Ambil data segar dari DB
                $this->sop->refresh()->load('executors', 'activities');
                $currentSnapshot = SopRevisionService::snapshot($this->sop);

                // 2. Cari baris versi sah terakhir untuk current_version
                $finalRevision = $this->sop->revisions()
                    ->where('version', $this->sop->current_version)
                    ->whereIn('action', ['finalized', 'revised', 'restored'])
                    ->latest('id')
                    ->first();

                if (! $finalRevision) {
                    $this->sop->revisions()->create([
                        'user_id' => Auth::id() ?? $this->sop->user_id,
                        'version' => $this->sop->current_version,
                        'action' => 'finalized',
                        'catatan' => 'SOP difinalkan',
                        'snapshot' => $currentSnapshot,
                    ]);
                } else {
                    $finalRevision->update([
                        'snapshot' => $currentSnapshot,
                    ]);
                }

                // 3. Ubah status ke draft mode revisi
                $this->sop->update([
                    'status' => 'draft',
                    'revising_from_version' => $this->sop->current_version,
                ]);

                SopNumberService::refreshNomorSop($this->sop->refresh());

                return true;
            }, 3);

            if (! $committed) {
                $fresh = Sop::withoutGlobalScopes()
                    ->with(['editingBy:id,name', 'user:id,name'])
                    ->find($this->sop->id);

                $editorName = $fresh?->editingBy?->name;
                if (! $editorName && $fresh) {
                    $editorName = $fresh->revisions()
                        ->with('user:id,name')
                        ->latest('id')
                        ->first()?->user?->name;
                }
                $resolvedName = $editorName ?: ($fresh?->user?->name ?? 'pengguna lain');
                $this->lockConflictEditorName = ($fresh && (int) $fresh->editing_by === (int) Auth::id())
                    ? "perangkat/sesi lain ({$resolvedName})"
                    : $resolvedName;
                $this->showLockConflictModal = true;

                return;
            }

            $this->loadedLockVersion = $nextVersion;
        }

        return $this->redirect(route('sop.edit', $this->sop), navigate: true);
    }

    public function cancel()
    {
        return $this->redirect(route('sop.show', $this->sop), navigate: true);
    }

    public function render()
    {
        return view('livewire.sop.edit');
    }
}
