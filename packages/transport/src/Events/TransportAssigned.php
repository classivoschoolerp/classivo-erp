<?php

namespace Classivo\Transport\Events;

use Classivo\Transport\Models\StudentTransport;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Dispatched after a student has been assigned to transport (route + pickup
 * stoppage + vehicle at an agreed monthly fare).
 *
 * This is the hook for transport fees: the fees package (or any other
 * consumer) listens for it and bills the student, so Transport has no
 * dependency on Fees. Only the student id, route id and fare are needed to
 * bill; the full assignment row is attached for convenience.
 *
 * A re-assignment retires the previous active row first; its id is exposed as
 * $retiredAssignmentIds so a listener can stop billing the old route.
 */
class TransportAssigned
{
    use Dispatchable, SerializesModels;

    /**
     * @param  list<int>  $retiredAssignmentIds  ids of the student_transports rows deactivated by this assignment
     */
    public function __construct(
        public readonly StudentTransport $assignment,
        public readonly array $retiredAssignmentIds = [],
    ) {}

    public function studentId(): int
    {
        return (int) $this->assignment->student_id;
    }

    public function monthlyFare(): float
    {
        return (float) $this->assignment->fare;
    }
}
