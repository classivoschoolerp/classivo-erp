<?php

namespace Classivo\Communication\Models;

use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A one-to-one internal message between two users with a read receipt. */
class Message extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = ['school_id', 'from_user_id', 'to_user_id', 'subject', 'body', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(config('classivo.user_model'), 'from_user_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(config('classivo.user_model'), 'to_user_id');
    }

    public function scopeInbox(Builder $query, int $userId): Builder
    {
        return $query->where('to_user_id', $userId);
    }

    public function scopeSent(Builder $query, int $userId): Builder
    {
        return $query->where('from_user_id', $userId);
    }

    /** Every message the user is a party to, in either direction. */
    public function scopeInvolving(Builder $query, int $userId): Builder
    {
        return $query->where(fn (Builder $q) => $q->where('from_user_id', $userId)->orWhere('to_user_id', $userId));
    }

    /** One conversation: messages exchanged BETWEEN two users, in either direction. */
    public function scopeBetween(Builder $query, int $userId, int $otherUserId): Builder
    {
        return $query->where(function (Builder $q) use ($userId, $otherUserId): void {
            $q->where(fn (Builder $out) => $out->where('from_user_id', $userId)->where('to_user_id', $otherUserId))
                ->orWhere(fn (Builder $in) => $in->where('from_user_id', $otherUserId)->where('to_user_id', $userId));
        });
    }

    public function markRead(): void
    {
        if ($this->read_at === null) {
            $this->forceFill(['read_at' => now()])->save();
        }
    }
}
