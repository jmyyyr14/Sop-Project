<?php

namespace App\Models;

use App\Models\Scopes\SopRevisionTeamScope;
use App\Models\Scopes\SopTeamScope;
use App\Services\SopRekapService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SopRevision extends Model
{
    // No updated_at needed (append-only log)
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::addGlobalScope(new SopRevisionTeamScope);

        static::created(function () {
            SopRekapService::clearCache();
        });

        static::deleted(function () {
            SopRekapService::clearCache();
        });
    }

    /**
     * Explicit scope to restrict revisions visible to a specific user.
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user instanceof User) {
            return $query;
        }

        SopRevisionTeamScope::applyForUser($query, $user);

        return $query;
    }

    /**
     * Explicit scope to restrict revisions strictly to SOPs owned by the user's own team.
     */
    public function scopeOwnTeam(Builder $query, ?User $user): Builder
    {
        if (! $user instanceof User || $user->isAdmin() || $user->isPimpinan()) {
            return $query;
        }

        if ($user->isUnassignedTim()) {
            return $query->whereRaw('1 = 0');
        }

        $teamIds = $user->teamIds();

        return $query->whereHas('sop', function (Builder $sopQuery) use ($teamIds) {
            $sopQuery->withoutGlobalScope(SopTeamScope::class)
                ->whereIn($sopQuery->qualifyColumn('owner_team_id'), $teamIds);
        });
    }

    protected $fillable = [
        'sop_id',
        'user_id',
        'version',
        'action',
        'catatan',
        'snapshot',
    ];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'action' => 'string',
            'snapshot' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * The SOP this revision belongs to.
     */
    public function sop(): BelongsTo
    {
        return $this->belongsTo(Sop::class);
    }

    /**
     * The user who made this revision.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Indonesian verb for this action in timeline sentences.
     */
    public function actionVerb(): string
    {
        return match ($this->action) {
            'finalized' => 'memfinalkan',
            'revised' => 'merevisi',
            'restored' => 'memulihkan',
            'duplicated' => 'menduplikasi',
            default => 'membuat',
        };
    }

    /**
     * Human-readable label for this action.
     */
    public function actionLabel(): string
    {
        return match ($this->action) {
            'finalized' => 'Difinalkan',
            'revised' => 'Direvisi',
            'restored' => 'Dipulihkan',
            'duplicated' => 'Diduplikasi',
            default => 'Dibuat',
        };
    }

    /**
     * Color classes for badge.
     */
    public function actionBadgeClasses(): string
    {
        return match ($this->action) {
            'finalized' => 'bg-success-bg text-success-text border-success-border',
            'revised' => 'bg-accent-muted text-accent-text border-accent',
            'restored' => 'bg-purple-bg text-purple-text border-purple-border',
            'duplicated' => 'bg-warning-bg text-warning-text border-warning-border',
            default => 'bg-surface-2 text-body border-line',
        };
    }
}
