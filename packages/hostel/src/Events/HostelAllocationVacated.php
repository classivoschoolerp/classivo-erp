<?php

namespace Classivo\Hostel\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired when an allocation ends (the student is vacated, or moved to another bed).
 * A fees listener can stop the recurring hostel charge from `toDate`.
 */
class HostelAllocationVacated
{
    use Dispatchable;

    public function __construct(
        public int $allocationId,
        public int $studentId,
        public int $hostelId,
        public int $roomId,
        public string $toDate,
        public int $schoolId,
        public ?int $branchId,
    ) {}
}
