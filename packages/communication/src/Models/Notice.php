<?php

namespace Classivo\Communication\Models;

use Classivo\Communication\Concerns\HasAudienceTargeting;
use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToSession;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A rich-text notice targeted at an audience ({roles:[], class_section_ids:[]})
 * with a publish window and a priority. scopePublished() answers "is it live?"
 * and scopeVisibleToAudience() answers "is it addressed to me?"; readers need both.
 */
class Notice extends Model
{
    use BelongsToBranch, BelongsToSession, BelongsToTenant, HasAudienceTargeting, SoftDeletes;

    public const PRIORITIES = ['normal', 'important', 'urgent'];

    protected $fillable = [
        'school_id', 'branch_id', 'session_id', 'title', 'body', 'audience', 'priority',
        'publish_at', 'expires_at', 'is_published', 'announced_at', 'created_by',
    ];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['priority' => 'normal', 'is_published' => false];

    protected function casts(): array
    {
        return [
            'audience' => 'array',
            'publish_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_published' => 'boolean',
            'announced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Notice $notice): void {
            if (empty($notice->created_by) && auth()->check()) {
                $notice->created_by = auth()->id();
            }
        });
    }

    /** @return array<string, string> priority => label */
    public static function priorityOptions(): array
    {
        $out = [];
        foreach (self::PRIORITIES as $p) {
            $out[$p] = __('classivo-communication::communication.priority.'.$p);
        }

        return $out;
    }

    /** True when the notice is live right now: published, past publish_at, not expired. */
    public function isLiveNow(): bool
    {
        if (! $this->is_published) {
            return false;
        }

        $now = now();

        if ($this->publish_at !== null && $this->publish_at->isAfter($now)) {
            return false;
        }

        return ! ($this->expires_at !== null && $this->expires_at->isBefore($now));
    }

    public function scopePublished(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_published', true)
            ->where(fn (Builder $q) => $q->whereNull('publish_at')->orWhere('publish_at', '<=', $now))
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now));
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(config('classivo.user_model'), 'created_by');
    }
}
