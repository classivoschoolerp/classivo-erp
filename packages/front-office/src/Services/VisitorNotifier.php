<?php

namespace Classivo\FrontOffice\Services;

use Classivo\FrontOffice\Events\VisitorWaiting;
use Classivo\FrontOffice\Models\Visitor;
use Illuminate\Database\Eloquent\Model;

/**
 * Tells the person a visitor came to see that somebody is waiting at reception.
 *
 * Delivery is not done here: a {@see VisitorWaiting} event is dispatched and whichever
 * communication module is installed sends it. {@see waiting()} returns null when the visit
 * names nobody reachable (a walk-in, or a record since deleted) so the caller can tell
 * the receptionist instead of reporting a notification that never happened.
 */
class VisitorNotifier
{
    /** The staff or student record to page, or null when the visit names nobody. */
    public function recipientFor(Visitor $visitor): ?Model
    {
        return $visitor->meetingWithRecord();
    }

    public function waiting(Visitor $visitor, ?string $note = null): ?Model
    {
        $recipient = $this->recipientFor($visitor);

        if ($recipient === null) {
            return null;
        }

        VisitorWaiting::dispatch(
            $visitor->id,
            $visitor->name,
            (int) $visitor->num_persons,
            $visitor->token_no,
            $visitor->in_time ? substr((string) $visitor->in_time, 0, 5) : null,
            $visitor->meeting_with_type,
            (int) $recipient->getKey(),
            $note !== null && $note !== '' ? $note : null,
            (int) $visitor->school_id,
            $visitor->branch_id ? (int) $visitor->branch_id : null,
        );

        return $recipient;
    }
}
