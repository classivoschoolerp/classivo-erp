<?php

namespace Classivo\FrontOffice\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired when reception notifies the person a visitor came to see. A communication or
 * push module listens and delivers the message; this package sends nothing itself.
 */
class VisitorWaiting
{
    use Dispatchable;

    public function __construct(
        public int $visitorId,
        public string $visitorName,
        public int $persons,
        public ?string $tokenNo,
        public ?string $inTime,
        public string $hostType,
        public int $hostId,
        public ?string $note,
        public int $schoolId,
        public ?int $branchId,
    ) {}
}
