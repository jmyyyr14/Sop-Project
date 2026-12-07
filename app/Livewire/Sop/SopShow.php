<?php

namespace App\Livewire\Sop;

use App\Models\Sop;
use App\Services\SopRevisionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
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

    public function render()
    {
        return view('livewire.sop.show', [
            'sop' => $this->sop,
            'displaySop' => $this->displaySop,
            'isOldVersion' => $this->isOldVersion,
            'version' => $this->version,
            'executors' => $this->displaySop ? $this->displaySop->executors : collect(),
            'activities' => $this->displaySop ? $this->displaySop->activities : collect(),
        ]);
    }
}
