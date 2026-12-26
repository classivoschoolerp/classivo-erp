<?php

namespace Classivo\FrontOffice\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Invitee: one guest on an {@see InviteeEvent} list, with category, contact details,
 * accompanying-guest count, an RSVP status + headcount, a unique public token and a
 * check-in timestamp. Tenant + branch scoped, soft-deleting.
 */
class Invitee extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const CATEGORIES = ['chief_guest', 'dignitary', 'parent', 'alumni', 'staff', 'vendor', 'other'];

    public const RSVP_STATUSES = ['pending', 'yes', 'no', 'maybe'];

    public const RSVP_COLORS = ['pending' => 'gray', 'yes' => 'success', 'no' => 'danger', 'maybe' => 'warning'];

    public const SOURCES = ['manual', 'guardian', 'alumni', 'staff'];

    protected $fillable = [
        'school_id', 'branch_id', 'invitee_event_id', 'name', 'category', 'phone', 'email',
        'guest_count', 'invited_via', 'invited_at', 'rsvp_status', 'rsvp_headcount', 'rsvp_at',
        'token', 'checked_in_at', 'source', 'linked_id', 'note',
    ];

    protected function casts(): array
    {
        return [
            'guest_count' => 'integer',
            'rsvp_headcount' => 'integer',
            'invited_at' => 'datetime',
            'rsvp_at' => 'datetime',
            'checked_in_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Invitee $invitee): void {
            if (blank($invitee->token)) {
                $invitee->token = static::nextToken();
            }
            if (blank($invitee->rsvp_status)) {
                $invitee->rsvp_status = 'pending';
            }
        });
    }

    /** A URL-safe, globally unique RSVP token. */
    public static function nextToken(): string
    {
        do {
            $token = Str::lower(Str::random(28));
        } while (static::withTrashed()->withoutGlobalScopes()->where('token', $token)->exists());

        return $token;
    }

    public function inviteeEvent(): BelongsTo
    {
        return $this->belongsTo(InviteeEvent::class);
    }

    /** Head count when attending: the RSVP headcount, else the invitee plus accompanying guests. */
    public function confirmedHeadcount(): int
    {
        return $this->rsvp_headcount ?? (1 + (int) $this->guest_count);
    }

    public function isCheckedIn(): bool
    {
        return ! blank($this->checked_in_at);
    }

    public function recordRsvp(string $status, ?int $headcount = null): self
    {
        $status = in_array($status, self::RSVP_STATUSES, true) ? $status : 'pending';

        $this->rsvp_status = $status;
        $this->rsvp_headcount = $status === 'yes' ? ($headcount ?? (1 + (int) $this->guest_count)) : null;
        $this->rsvp_at = now();
        $this->save();

        return $this;
    }

    public function checkIn(): self
    {
        if (blank($this->checked_in_at)) {
            $this->checked_in_at = now();
            $this->save();
        }

        return $this;
    }

    /** Public RSVP page for this invitee. */
    public function rsvpUrl(): string
    {
        return route('classivo-front-office.invitation', $this->token);
    }
}
