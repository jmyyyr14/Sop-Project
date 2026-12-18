<?php

namespace App\Policies;

use App\Models\Sop;
use App\Models\User;

class SopPolicy
{
    /**
     * Determine whether the user can view any SOPs.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isPimpinan() || $user->isTim();
    }

    /**
     * Determine whether the user can view the SOP.
     */
    public function view(User $user, Sop $sop): bool
    {
        if ($user->isAdmin() || $user->isPimpinan()) {
            return true;
        }

        if (! $user->hasAssignedTeam()) {
            return false;
        }

        if ($user->belongsToTeam($sop->owner_team_id)) {
            return true;
        }

        return (bool) config('sopacak.tim_lihat_final_tim_lain', false)
            && $sop->isFinal()
            && ! $sop->trashed();
    }

    /**
     * Determine whether the user can create SOPs.
     */
    public function create(User $user): bool
    {
        if ($user->isAdmin() || $user->isPimpinan()) {
            return true;
        }

        return $user->hasAssignedTeam();
    }

    /**
     * Determine whether the user can update the SOP.
     */
    public function update(User $user, Sop $sop): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isPimpinan()) {
            return (int) $sop->user_id === (int) $user->id;
        }

        if (! $user->hasAssignedTeam()) {
            return false;
        }

        return $user->belongsToTeam($sop->owner_team_id);
    }

    /**
     * Determine whether the user can duplicate the SOP.
     * Hanya admin atau pegawai satu tim (dilarang untuk SOP tim lain dan pimpinan).
     */
    public function duplicate(User $user, Sop $sop): bool
    {
        return $this->update($user, $sop);
    }

    /**
     * Determine whether the user can start a revision of the SOP.
     */
    public function startRevision(User $user, Sop $sop): bool
    {
        return $this->update($user, $sop);
    }

    /**
     * Determine whether the user can soft-delete the SOP.
     */
    public function delete(User $user, Sop $sop): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isPimpinan()) {
            return (int) $sop->user_id === (int) $user->id && $sop->isDraft();
        }

        if (! $user->hasAssignedTeam()) {
            return false;
        }

        return $user->belongsToTeam($sop->owner_team_id) && $sop->isDraft();
    }

    /**
     * Determine whether the user can access the Trash page.
     */
    public function viewTrash(User $user): bool
    {
        return $user->isAdmin() || $user->isPimpinan() || $user->hasAssignedTeam();
    }

    /**
     * Determine whether the user can restore a soft-deleted SOP.
     */
    public function restore(User $user, Sop $sop): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isPimpinan()) {
            return (int) $sop->user_id === (int) $user->id;
        }

        if (! $user->hasAssignedTeam()) {
            return false;
        }

        return $user->belongsToTeam($sop->owner_team_id);
    }

    /**
     * Determine whether the user can permanently delete the SOP.
     */
    public function forceDelete(User $user, Sop $sop): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can open the print view of the SOP.
     */
    public function print(User $user, Sop $sop): bool
    {
        return $this->view($user, $sop);
    }

    /**
     * Determine whether the user can download the PDF of the SOP.
     */
    public function pdf(User $user, Sop $sop): bool
    {
        return $this->view($user, $sop);
    }

    /**
     * Determine whether the user can view the revision history of the SOP.
     */
    public function history(User $user, Sop $sop): bool
    {
        return $this->view($user, $sop);
    }

    /**
     * Determine whether the user can view/print/PDF a specific old version of the SOP.
     */
    public function viewVersion(User $user, Sop $sop): bool
    {
        return $this->view($user, $sop);
    }

    /**
     * Determine whether the user can restore an old version of the SOP.
     */
    public function restoreVersion(User $user, Sop $sop): bool
    {
        return $this->update($user, $sop);
    }
}
