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
 * Academic-calendar entry. Holidays are events with type = holiday (one table).
 * `audience` is the same {roles, class_section_ids} envelope notices use.
 */
class Event extends Model
{
    use BelongsToBranch, BelongsToSession, BelongsToTenant, HasAudienceTargeting, SoftDeletes;

    public const TYPES = ['event', 'holiday', 'exam', 'meeting'];

    protected $fillable = [
        'school_id', 'branch_id', 'session_id', 'title', 'description', 'start_date', 'end_date',
        'type', 'audience', 'color', 'venue', 'all_day', 'is_public', 'created_by',
    ];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['type' => 'event', 'all_day' => true, 'is_public' => false];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'audience' => 'array',
            'all_day' => 'boolean',
            'is_public' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Event $event): void {
            if (empty($event->created_by) && auth()->check()) {
                $event->created_by = auth()->id();
            }
        });
    }

    /** @return array<string, string> */
    public static function typeOptions(): array
    {
        $out = [];
        foreach (self::TYPES as $t) {
            $out[$t] = __('classivo-communication::communication.event_types.'.$t);
        }

        return $out;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(config('classivo.user_model'), 'created_by');
    }

    public function isHoliday(): bool
    {
        return $this->type === 'holiday';
    }

    /** Events touching a [from, to] window (inclusive). */
    public function scopeInRange(Builder $query, string $from, string $to): Builder
    {
        return $query->where(function (Builder $q) use ($from, $to): void {
            $q->whereBetween('start_date', [$from, $to])
                ->orWhereBetween('end_date', [$from, $to])
                ->orWhere(fn (Builder $span) => $span->where('start_date', '<=', $from)->where('end_date', '>=', $to));
        });
    }

    public function scopeHolidays(Builder $query): Builder
    {
        return $query->where('type', 'holiday');
    }
}
