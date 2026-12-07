<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SopActivity extends Model
{
    use HasFactory;

    protected $fillable = [
        'sop_id',
        'urutan',
        'uraian',
        'executor_id',
        'shape',
        'next_activity_id',
        'yes_activity_id',
        'no_activity_id',
        'yes_side',
        'no_side',
        'input',
        'waktu',
        'output',
        'keterangan',
    ];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'executor_id' => 'integer',
            'next_activity_id' => 'integer',
            'yes_activity_id' => 'integer',
            'no_activity_id' => 'integer',
        ];
    }

    /**
     * The SOP this activity belongs to.
     */
    public function sop(): BelongsTo
    {
        return $this->belongsTo(Sop::class);
    }

    /**
     * The executor (pelaksana) assigned to this activity.
     */
    public function executor(): BelongsTo
    {
        return $this->belongsTo(SopExecutor::class, 'executor_id');
    }

    /**
     * The next activity in the flow (default path).
     */
    public function nextActivity(): BelongsTo
    {
        return $this->belongsTo(SopActivity::class, 'next_activity_id');
    }

    /**
     * The "Yes" branch target for decision shapes.
     */
    public function yesActivity(): BelongsTo
    {
        return $this->belongsTo(SopActivity::class, 'yes_activity_id');
    }

    /**
     * The "No" branch target for decision shapes.
     */
    public function noActivity(): BelongsTo
    {
        return $this->belongsTo(SopActivity::class, 'no_activity_id');
    }

    /**
     * Check if this activity is a decision shape.
     */
    public function isDecision(): bool
    {
        return $this->shape === 'decision';
    }

    /**
     * Check if this activity is a start shape.
     */
    public function isStart(): bool
    {
        return $this->shape === 'start';
    }

    /**
     * Check if this activity is an end shape.
     */
    public function isEnd(): bool
    {
        return $this->shape === 'end';
    }

    /**
     * Check if this activity is a process shape.
     */
    public function isProcess(): bool
    {
        return $this->shape === 'process';
    }

    /**
     * Check if this activity is a start or end shape.
     */
    public function isStartEnd(): bool
    {
        return in_array($this->shape, ['start', 'end', 'start_end'], true);
    }
}
