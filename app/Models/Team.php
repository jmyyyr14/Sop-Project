<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama',
        'kode',
        'jenis',
        'urutan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    /**
     * SOPs associated with this team (reguler).
     */
    public function sops(): HasMany
    {
        return $this->hasMany(Sop::class);
    }

    /**
     * SOPs owned by this team (reguler and inovasi).
     */
    public function ownedSops(): HasMany
    {
        return $this->hasMany(Sop::class, 'owner_team_id');
    }

    /**
     * User accounts assigned to this team.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Scope for active teams.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Scope ordered by urutan asc, then id asc.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('urutan', 'asc')->orderBy('id', 'asc');
    }

    /**
     * Check if team is teknis.
     */
    public function isTeknis(): bool
    {
        return $this->jenis === 'teknis';
    }

    /**
     * Check if team is non_teknis.
     */
    public function isNonTeknis(): bool
    {
        return $this->jenis === 'non_teknis';
    }
}
