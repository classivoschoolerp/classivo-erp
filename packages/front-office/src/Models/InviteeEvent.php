<?php

namespace Classivo\FrontOffice\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * InviteeEvent: the guest-list container for a school event (title, date, venue, RSVP
 * deadline). Owns the {@see Invitee} guest list. Tenant + branch scoped, soft-deleting.
 */
class InviteeEvent extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const STATUSES = ['draft', 'published', 'closed'];

    public const STATUS_COLORS = ['draft' => 'gray', 'published' => 'success', 'closed' => 'warning'];

    protected $fillable = [
        'school_id', 'branch_id', 'event_id', 'title', 'description', 'event_at', 'venue',
        'rsvp_deadline', 'status',
    ];

    protected function casts(): array
    {
        return ['event_at' => 'datetime', 'rsvp_deadline' => 'datetime'];
    }

    public function invitees(): HasMany
    {
        return $this->hasMany(Invitee::class);
    }

    /**
     * RSVP and headcount roll-up for catering and seating. Each invitee counts once; the
     * expected headcount adds the confirmed headcount of everyone attending.
     *
     * @return array<string, int>
     */
    public function rsvpSummary(): array
    {
        $invitees = $this->relationLoaded('invitees') ? $this->invitees : $this->invitees()->get();

        $summary = [
            'total' => $invitees->count(), 'yes' => 0, 'no' => 0, 'maybe' => 0,
            'pending' => 0, 'checked_in' => 0, 'expected_headcount' => 0,
        ];

        foreach ($invitees as $invitee) {
            $status = $invitee->rsvp_status ?: 'pending';
            $summary[$status] = ($summary[$status] ?? 0) + 1;

            if ($invitee->checked_in_at) {
                $summary['checked_in']++;
            }

            if ($status === 'yes') {
                $summary['expected_headcount'] += $invitee->confirmedHeadcount();
            }
        }

        return $summary;
    }

    /** Published, before the RSVP deadline (if any) and before the event itself. */
    public function acceptsRsvp(): bool
    {
        return $this->status === 'published'
            && (! $this->rsvp_deadline || $this->rsvp_deadline->isFuture())
            && (! $this->event_at || $this->event_at->isFuture());
    }
}
