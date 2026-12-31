<?php

namespace Classivo\Communication\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A composed message held for a future dispatch time (`communication:dispatch-scheduled`). */
class ScheduledMessage extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const STATUSES = ['pending', 'processing', 'sent', 'failed', 'cancelled'];

    protected $fillable = [
        'school_id', 'branch_id', 'channel', 'audience', 'template_type', 'template_id', 'subject', 'body',
        'scheduled_at', 'status', 'sent_at', 'dispatched_count', 'created_by',
    ];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['status' => 'pending', 'dispatched_count' => 0];

    protected function casts(): array
    {
        return [
            'audience' => 'array',
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
            'dispatched_count' => 'integer',
        ];
    }

    public function scopeDue(Builder $query): Builder
    {
        return $query->where('status', 'pending')->where('scheduled_at', '<=', now());
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(config('classivo.user_model'), 'created_by');
    }
}
