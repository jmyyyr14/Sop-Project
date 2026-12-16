<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Cover;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'team_id', 'aktif', 'harus_ganti_password', 'terakhir_masuk'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'team_id' => 'integer',
            'aktif' => 'boolean',
            'harus_ganti_password' => 'boolean',
            'terakhir_masuk' => 'datetime',
        ];
    }

    /**
     * Normalize role name: treat legacy 'pegawai' as 'tim'.
     */
    public function normalizedRole(): string
    {
        return $this->role === 'pegawai' ? 'tim' : (string) ($this->role ?: 'tim');
    }

    /**
     * Check if the user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->normalizedRole() === 'admin';
    }

    /**
     * Check if the user is a pimpinan (read-only across all teams).
     */
    public function isPimpinan(): bool
    {
        return $this->normalizedRole() === 'pimpinan';
    }

    /**
     * Check if the user is a team account ('tim' or legacy 'pegawai').
     */
    public function isTim(): bool
    {
        return $this->normalizedRole() === 'tim';
    }

    /**
     * Backward-compatible alias for isTim().
     */
    public function isPegawai(): bool
    {
        return $this->isTim();
    }

    /**
     * Check whether a team account has at least one assigned team.
     */
    public function hasAssignedTeam(): bool
    {
        return $this->isTim() && ! empty($this->teamIds());
    }

    /**
     * Check whether a team account has not been allocated to any team yet.
     */
    public function isUnassignedTim(): bool
    {
        return $this->isTim() && empty($this->teamIds());
    }

    /**
     * Return all unique positive team IDs assigned to this user (pivot + primary team_id).
     *
     * @return array<int, int>
     */
    public function teamIds(): array
    {
        $ids = $this->relationLoaded('teams')
            ? $this->teams->pluck('id')->all()
            : $this->teams()->pluck('teams.id')->all();

        if (! empty($this->team_id)) {
            $ids[] = (int) $this->team_id;
        }

        return array_values(array_unique(array_filter(
            array_map('intval', $ids),
            fn (int $id) => $id > 0
        )));
    }

    /**
     * Check whether this user belongs to the given team ID.
     */
    public function belongsToTeam(?int $teamId): bool
    {
        return $teamId !== null && in_array((int) $teamId, $this->teamIds(), true);
    }

    /**
     * Synchronize assigned teams (pivot table + primary team_id column).
     *
     * @param  array<int, int|string>  $teamIds
     */
    public function syncTeams(array $teamIds): void
    {
        $normalized = array_values(array_unique(array_filter(
            array_map('intval', $teamIds),
            fn (int $id) => $id > 0
        )));

        $this->forceFill([
            'team_id' => $normalized[0] ?? null,
        ])->save();

        $this->teams()->sync($normalized);
        $this->unsetRelation('teams');
        $this->unsetRelation('team');
    }

    /**
     * Human-readable role label for UI topbar.
     */
    public function roleLabel(): string
    {
        return match ($this->normalizedRole()) {
            'admin' => 'Admin',
            'pimpinan' => 'Pimpinan',
            default => 'Pegawai',
        };
    }

    /**
     * Clean team name (without "Tim" prefix) for UI display.
     */
    public function teamDisplayName(): string
    {
        $teamIds = $this->teamIds();
        if (empty($teamIds)) {
            return '';
        }

        $teams = $this->relationLoaded('teams') && $this->teams->isNotEmpty()
            ? $this->teams
            : Team::whereIn('id', $teamIds)->ordered()->get(['id', 'nama']);

        $names = $teams
            ->map(fn (Team $t) => Cover::namaTimTampil($t->nama))
            ->filter(fn (string $name) => trim($name) !== '')
            ->values();

        if ($names->isEmpty()) {
            return '';
        }

        if ($names->count() === 1) {
            return (string) $names->first();
        }

        $rest = $names->count() - 1;

        return "{$names->first()} (+{$rest} tim)";
    }

    /**
     * Display name for greeting and topbar.
     */
    public function displayName(): string
    {
        return (string) $this->name;
    }

    /**
     * The primary team this user belongs to (for 'tim' accounts).
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * All teams assigned to this user (multi-team support).
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'team_user')
            ->withTimestamps()
            ->orderBy('urutan');
    }

    /**
     * SOPs created by this user.
     */
    public function sops(): HasMany
    {
        return $this->hasMany(Sop::class);
    }

    /**
     * SOP revisions made by this user.
     */
    public function sopRevisions(): HasMany
    {
        return $this->hasMany(SopRevision::class);
    }
}
