<?php

namespace Classivo\FrontOffice\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired when staff mark an application fee as paid (OnlineAdmissionService::markPaid).
 * A finance or accounting module can listen to book the receipt.
 */
class OnlineAdmissionFeePaid
{
    use Dispatchable;

    public function __construct(
        public int $applicationId,
        public string $applicationNo,
        public float $amount,
        public ?string $reference,
        public int $schoolId,
        public ?int $branchId,
    ) {}
}
