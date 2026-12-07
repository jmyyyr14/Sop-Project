<?php

namespace App\Models\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class SopRevisionTeamScope implements Scope
{
    /**
     * Restrict SOP revisions to SOPs visible to the current authenticated user.
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (app()->runningInConsole() && ! Auth::hasUser()) {
            return;
        }

        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        self::applyForUser($builder, $user);
    }

    /**
     * Apply revision visibility constraints for a specific user instance.
     */
    public static function applyForUser(Builder $builder, User $user): void
    {
        if ($user->isAdmin() || $user->isPimpinan()) {
            return;
        }

        if ($user->isUnassignedTim()) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->whereHas('sop', function (Builder $sopQuery) use ($user) {
            SopTeamScope::applyForUser($sopQuery, $user);
        });
    }
}
