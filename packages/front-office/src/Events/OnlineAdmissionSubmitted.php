<?php

namespace Classivo\FrontOffice\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired after the public form creates an application. When `fee` is above zero the
 * application is waiting for its application fee: collect it offline (or through your
 * own payment integration) and call OnlineAdmissionService::markPaid(). Plain scalars
 * only, so a listener in another module needs nothing from this package.
 */
class OnlineAdmissionSubmitted
{
    use Dispatchable;

    public function __construct(
        public int $applicationId,
        public string $applicationNo,
        public float $fee,
        public int $schoolId,
        public ?int $branchId,
    ) {}
}
