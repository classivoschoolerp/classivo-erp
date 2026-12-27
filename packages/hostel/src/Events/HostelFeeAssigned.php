<?php

namespace Classivo\Hostel\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired after a student is allocated a bed at a non-zero fee. The hostel module never
 * touches fees: a fees or accounting listener turns this into an invoice line. Plain
 * scalars only, so the listener needs nothing from this package.
 */
class HostelFeeAssigned
{
    use Dispatchable;

    public function __construct(
        public int $allocationId,
        public int $studentId,
        public int $hostelId,
        public int $roomId,
        public float $amount,
        public ?string $fromDate,
        public int $schoolId,
        public ?int $branchId,
    ) {}
}
