<?php

namespace App\Models;

use App\Models\Scopes\SopTeamScope;
use App\Services\SopRekapService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class Sop extends Model
{
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::addGlobalScope(new SopTeamScope);

        static::creating(function (Sop $sop) {
            self::syncOwnerTeamId($sop);
        });

        static::updating(function (Sop $sop) {
            if ($sop->isDirty('team_id') || $sop->isDirty('kategori') || $sop->owner_team_id === null) {
                self::syncOwnerTeamId($sop);
            }
        });

        $clearDraftCaches = function (Sop $sop): void {
            if ($sop->user_id) {
                Cache::forget('sidebar_user_draft_count_'.$sop->user_id);
            }
            if ($sop->owner_team_id) {
                Cache::forget('sidebar_team_draft_count_'.$sop->owner_team_id);
            }
            if ($sop->getOriginal('owner_team_id') && $sop->getOriginal('owner_team_id') !== $sop->owner_team_id) {
                Cache::forget('sidebar_team_draft_count_'.$sop->getOriginal('owner_team_id'));
            }
            SopRekapService::clearCache();
        };

        static::saved($clearDraftCaches);
        static::deleted($clearDraftCaches);
        static::restored($clearDraftCaches);
    }

    protected static function syncOwnerTeamId(Sop $sop): void
    {
        $kategori = (string) ($sop->kategori ?: 'reguler');

        if ($kategori === 'inovasi') {
            $sop->team_id = null;
            if ($sop->owner_team_id === null && $sop->user_id) {
                $creator = User::find($sop->user_id);
                if ($creator && $creator->isTim()) {
                    $creatorTeams = $creator->teamIds();
                    if (! empty($creatorTeams)) {
                        $sop->owner_team_id = (int) $creatorTeams[0];
                    }
                }
            }

            return;
        }

        if ($sop->team_id !== null) {
            $sop->owner_team_id = (int) $sop->team_id;
        }
    }

    protected $fillable = [
        'user_id',
        'team_id',
        'owner_team_id',
        'status',
        'kategori',
        'current_version',
        'lock_version',
        'editing_by',
        'editing_session_id',
        'editing_at',
        'revising_from_version',
        'revisi_dasar',
        'bagian_tim_kerja',
        'nomor_sop',
        'nomor_urut',
        'nomor_tahun',
        'nomor_kode',
        'nama_sop',
        'tgl_pembuatan',
        'tgl_revisi',
        'tgl_efektif',
        'pengesah_jabatan',
        'pengesah_nama',
        'pengesah_nip',
        'dasar_hukum',
        'kualifikasi_pelaksana',
        'keterkaitan',
        'peralatan',
        'peringatan',
        'pencatatan_pendataan',
    ];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'team_id' => 'integer',
            'owner_team_id' => 'integer',
            'current_version' => 'integer',
            'lock_version' => 'integer',
            'editing_by' => 'integer',
            'editing_at' => 'datetime',
            'revising_from_version' => 'integer',
            'revisi_dasar' => 'integer',
            'nomor_urut' => 'integer',
            'nomor_tahun' => 'integer',
            'tgl_pembuatan' => 'date',
            'tgl_revisi' => 'date',
            'tgl_efektif' => 'date',
            'dasar_hukum' => 'array',
            'kualifikasi_pelaksana' => 'array',
            'keterkaitan' => 'array',
            'peralatan' => 'array',
            'peringatan' => 'array',
            'pencatatan_pendataan' => 'array',
        ];
    }

    /**
     * The user who created this SOP.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The user currently editing this SOP (soft lock).
     */
    public function editingBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editing_by');
    }

    /**
     * The team that owns this SOP (if reguler).
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * The owning team for access control (both reguler and inovasi).
     */
    public function ownerTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'owner_team_id');
    }

    /**
     * Explicit scope to restrict SOPs visible (read) to a specific user.
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user instanceof User) {
            return $query;
        }

        SopTeamScope::applyForUser($query, $user);

        return $query;
    }

    /**
     * Explicit scope to restrict SOPs strictly to the user's own team (admin/pimpinan unrestricted).
     */
    public function scopeOwnTeam(Builder $query, ?User $user): Builder
    {
        if (! $user instanceof User || $user->isAdmin() || $user->isPimpinan()) {
            return $query;
        }

        if ($user->isUnassignedTim()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn($query->qualifyColumn('owner_team_id'), $user->teamIds());
    }

    /**
     * Check if this SOP is reguler (Teknis & Non Teknis).
     */
    public function isReguler(): bool
    {
        return ($this->kategori ?? 'reguler') === 'reguler';
    }

    /**
     * Check if this SOP is inovasi.
     */
    public function isInovasi(): bool
    {
        return ($this->kategori ?? 'reguler') === 'inovasi';
    }

    /**
     * Pelaksana / executors for this SOP.
     */
    public function executors(): HasMany
    {
        return $this->hasMany(SopExecutor::class)->orderBy('urutan');
    }

    /**
     * Activities for this SOP.
     */
    public function activities(): HasMany
    {
        return $this->hasMany(SopActivity::class)->orderBy('urutan');
    }

    /**
     * Revisions / version history for this SOP.
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(SopRevision::class)->orderByDesc('version');
    }

    /**
     * Check if this SOP is a draft.
     */
    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * Check if this SOP is finalized.
     */
    public function isFinal(): bool
    {
        return $this->status === 'final';
    }

    /**
     * Check if this SOP is currently in revision mode.
     */
    public function isRevising(): bool
    {
        return $this->revising_from_version !== null;
    }

    /**
     * Scope query berdasarkan tahun (tgl_pembuatan, fallback created_at).
     */
    public function scopeTahun($query, $tahun)
    {
        return $query->where(function ($q) use ($tahun) {
            $q->whereYear('tgl_pembuatan', $tahun)
                ->orWhere(function ($sub) use ($tahun) {
                    $sub->whereNull('tgl_pembuatan')
                        ->whereYear('created_at', $tahun);
                });
        });
    }
}
