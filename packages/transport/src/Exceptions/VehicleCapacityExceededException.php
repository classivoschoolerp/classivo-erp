<?php

namespace Classivo\Transport\Exceptions;

use Classivo\Transport\Services\TransportAssignmentService;
use RuntimeException;

/**
 * Thrown by {@see TransportAssignmentService} when a student is assigned to a
 * vehicle that has no free seat (seating capacity is enforced at assignment time).
 */
class VehicleCapacityExceededException extends RuntimeException
{
    //
}
