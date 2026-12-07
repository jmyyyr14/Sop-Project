<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SopExecutor extends Model
{
    use HasFactory;

    protected $fillable = [
        'sop_id',
        'nama',
        'urutan',
    ];

    /**
     * The SOP this executor belongs to.
     */
    public function sop(): BelongsTo
    {
        return $this->belongsTo(Sop::class);
    }

    /**
     * Activities assigned to this executor.
     */
    public function activities(): HasMany
    {
        return $this->hasMany(SopActivity::class, 'executor_id');
    }
}
