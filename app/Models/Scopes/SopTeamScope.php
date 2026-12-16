<?php

namespace App\Models\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class SopTeamScope implements Scope
{
    /**
     * Apply team visibility constraints for authenticated users.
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
     * Apply visibility constraints for a specific user instance.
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

        $teamIds = $user->teamIds();
        $allowFinalOtherTeams = (bool) config('sopacak.tim_lihat_final_tim_lain', false);

        if ($allowFinalOtherTeams) {
            $builder->where(function (Builder $query) use ($teamIds) {
                $query->whereIn($query->qualifyColumn('owner_team_id'), $teamIds)
                    ->orWhere(function (Builder $sub) {
                        $sub->where($sub->qualifyColumn('status'), 'final')
                            ->whereNull($sub->qualifyColumn('deleted_at'));
                    });
            });

            return;
        }

        $builder->whereIn($builder->qualifyColumn('owner_team_id'), $teamIds);
    }
}
