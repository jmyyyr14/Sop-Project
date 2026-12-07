<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Cover;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
     * Check whether a team account has an assigned team_id.
     */
    public function hasAssignedTeam(): bool
    {
        return $this->isTim() && ! empty($this->team_id);
    }

    /**
     * Check whether a team account has not been allocated to any team yet.
     */
    public function isUnassignedTim(): bool
    {
        return $this->isTim() && empty($this->team_id);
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
        if (! $this->team_id) {
            return '';
        }

        $team = $this->relationLoaded('team') ? $this->team : $this->team()->first();
        if (! $team || trim((string) $team->nama) === '') {
            return '';
        }

        return Cover::namaTimTampil($team->nama);
    }

    /**
     * Display name for greeting and topbar.
     */
    public function displayName(): string
    {
        return (string) $this->name;
    }

    /**
     * The team this user belongs to (for 'tim' accounts).
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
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
